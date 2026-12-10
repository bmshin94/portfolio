# 포트폴리오 사이트 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** PHP 풀스택 웹개발자의 이직·프리랜스 수주용 포트폴리오 사이트를 Laravel 13으로 만든다.

**Architecture:** DB 없는 Laravel 앱. 프로젝트는 `content/projects/*.md`(YAML 머리말 + 마크다운 본문), 소개·경력은 `content/site.yaml`에서 요청 때마다 읽는다. 화면은 Blade + 손으로 쓴 CSS 한 파일이며 Node 빌드 단계가 없다. 문의 폼은 Laravel Mail로 보내고 기본 메일러는 `log`다.

**Tech Stack:** PHP 8.3+(대상 8.4+), Laravel 13, league/commonmark(FrontMatterExtension) + symfony/yaml, PHPUnit 12, Blade, 순수 CSS.

**Spec:** `docs/superpowers/specs/2026-12-10-portfolio-site-design.md` (시안: `docs/design/2026-12-10-home-mockups.html`의 B)

## Global Constraints

- Laravel 13. `composer.json`의 PHP 요구는 `^8.3`으로 둔다(개발 환경이 8.3.6이고 8.4 패키지가 없다). **PHP 8.4 전용 문법(property hooks, 비대칭 가시성, 괄호 없는 `new` 체이닝 등)은 쓰지 않는다.**
- 윈도우(`php artisan serve`)와 리눅스 양쪽에서 돌아야 한다. 경로는 `base_path()`/`DIRECTORY_SEPARATOR`로 만들고, 파일명 대소문자에 기대지 않는다.
- DB, 로그인, 관리자 화면, 블로그, 다국어, 다크/라이트 전환, Node/Vite 빌드는 없다.
- 프로젝트 추가는 마크다운 파일 하나를 넣는 것으로 끝나야 한다. PHP·Blade·라우트 수정이 필요하면 실패다.
- 화면 문구와 메뉴는 쉬운 한국어. 메뉴는 `프로젝트 / 경력 / 문의` 세 개.
- 색: 배경 `#0d1014`, 카드 `#141920`, 테두리 `#222932`, 본문 `#e6e8eb`, 보조 글자 `#9aa2ad`, 포인트 `#b6f36a`(하나뿐). 고정폭 글꼴은 메뉴·라벨·기술 태그·번호·프롬프트에만 쓴다.
- 글꼴은 시스템 글꼴 스택만 쓴다(외부 글꼴 요청 없음). 본문: `"Pretendard","Apple SD Gothic Neo","Noto Sans KR","Malgun Gothic",system-ui,sans-serif`. 고정폭: `ui-monospace,"SF Mono","JetBrains Mono",Menlo,Consolas,monospace`.
- 예시 콘텐츠는 예시임이 분명해야 하고 실제 회사명을 쓰지 않는다.
- 이 환경에서는 Composer가 GitHub에서 zip을 받지 못해 git clone으로 대체되므로 `composer install`이 몇 분 걸릴 수 있다. 멈춘 것처럼 보여도 기다린다.
- 커밋 메시지 끝에는 세션의 attribution 두 줄을 붙인다. 커밋은 `claude/focused-brahmagupta-qi0x0e` 브랜치에만 한다.

## Review Focus

1. **머리말이 깨졌거나 필수 항목이 빠진 프로젝트 파일** → 그 파일만 건너뛰고 경고 로그를 남기며, 나머지 사이트는 정상 동작한다. (Task 2)
2. **프로젝트가 0개인 상태**(폴더가 비었거나 없음) → 첫 화면과 목록이 500 없이 열리고 "아직 등록된 프로젝트가 없습니다" 안내가 보인다. (Task 2, 3, 4)
3. **이상한 slug 요청**(`/projects/..%2F.env`, 대문자, 비공개 파일의 slug) → 404. 파일 시스템 밖을 읽지 않는다. (Task 2, 4)
4. **목록의 알 수 없는 `type` 값**(`/projects?type=xyz`) → 500이 아니라 전체 목록. (Task 4)
5. **문의 폼의 비정상 입력**: 숨은 칸이 채워진 봇 요청은 성공처럼 응답하되 메일을 보내지 않는다. 이름의 줄바꿈과 5000자를 넘는 내용은 검증에서 걸린다. (Task 6)

---

## File Structure

```
app/Content/ProjectType.php         enum: 회사/외주/개인
app/Content/Project.php             읽기 전용 값 객체
app/Content/ProjectRepository.php   content/projects 읽기
app/Content/Site.php                content/site.yaml 읽기
app/Http/Controllers/HomeController.php
app/Http/Controllers/ProjectController.php
app/Http/Controllers/CareerController.php
app/Http/Controllers/ContactController.php
app/Http/Requests/ContactRequest.php
app/Mail/ContactMessage.php
app/Providers/AppServiceProvider.php   (수정: Repository/Site 바인딩)
config/portfolio.php                콘텐츠 경로, 문의 수신 주소
content/projects/*.md               프로젝트 글 (예시 2개)
content/site.yaml                   이름·소개·기술·연락처·경력
public/css/site.css                 전체 스타일
resources/views/components/layout.blade.php
resources/views/components/project-card.blade.php
resources/views/{home,career,contact}.blade.php
resources/views/projects/{index,show}.blade.php
resources/views/errors/404.blade.php
resources/views/mail/contact.blade.php
routes/web.php
tests/fixtures/content/...          테스트 전용 콘텐츠
tests/Unit/ProjectRepositoryTest.php, tests/Unit/SiteTest.php
tests/Feature/{Home,Projects,Career,Contact}Test.php
README.md
```

---

### Task 1: Laravel 골격 넣기

**Files:**
- Create: Laravel 13 기본 골격 전체(저장소 루트), `config/portfolio.php`
- Modify: `.env.example`, `composer.json`, `routes/web.php`, `phpunit.xml`
- Delete: `package.json`, `vite.config.js`, `resources/css/`, `resources/js/`, `resources/views/welcome.blade.php`, `database/migrations/*`, `database/factories/`, `database/seeders/`, `app/Models/User.php`, `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`, 골격이 넣은 `AGENTS.md`·`CLAUDE.md`·`CHANGELOG.md`
- Test: `tests/Feature/SmokeTest.php`

**Interfaces:**
- Produces: `config('portfolio.projects_path')`(기본 `base_path('content/projects')`), `config('portfolio.site_path')`(기본 `base_path('content/site.yaml')`), `config('portfolio.contact_to')`(`env('CONTACT_TO_ADDRESS', 'owner@example.com')`).

- [ ] **Step 1: 골격 만들기.** 저장소 루트가 비어 있지 않으므로 임시 폴더에 `composer create-project laravel/laravel <tmp> --no-interaction`으로 만든 뒤 `vendor/`, `.git/`, `.env`를 뺀 전부를 저장소 루트로 복사한다. 기존 `docs/`는 그대로 두고 `README.md`는 덮어써도 된다(Task 7에서 새로 쓴다).
- [ ] **Step 2: 쓰지 않는 것 지우기.** 위 Delete 목록을 지운다. `composer.json`의 `scripts`에서 npm/vite를 부르는 항목(`dev`, `setup` 등의 npm 부분)을 뺀다. `composer.json`의 autoload에서 `Database\\Factories\\`, `Database\\Seeders\\`를 뺀다.
- [ ] **Step 3: `.env.example` 고치기.** `APP_NAME=Portfolio`, `APP_LOCALE=ko`, `APP_FALLBACK_LOCALE=ko`, `APP_FAKER_LOCALE=ko_KR`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`, 맨 아래에 `CONTACT_TO_ADDRESS=owner@example.com` 추가. `DB_*` 줄은 주석 처리한다.
- [ ] **Step 4: `config/portfolio.php` 만들기** (Interfaces의 세 키).
- [ ] **Step 5: `composer require symfony/yaml`** 실행 후 `cp .env.example .env && php artisan key:generate`.
- [ ] **Step 6: 실패하는 테스트 쓰기**

```php
// tests/Feature/SmokeTest.php
public function test_health_endpoint_responds(): void
{
    $this->get('/up')->assertOk();
}

public function test_app_uses_no_database_backed_drivers(): void
{
    $this->assertSame('ko', config('app.locale'));
    $this->assertNotSame('database', config('session.driver'));
    $this->assertNotSame('database', config('cache.default'));
}
```

`phpunit.xml`에서 `DB_CONNECTION`, `DB_DATABASE`, `DB_URL` env 줄을 지운다.

- [ ] **Step 7: 실행** `php artisan test` → 2개 통과. `routes/web.php`는 빈 상태(`/` 라우트 없음)여도 된다.
- [ ] **Step 8: 커밋** `chore: scaffold Laravel 13 without database or Node build`

---

### Task 2: 프로젝트 콘텐츠 읽기

**Files:**
- Create: `app/Content/ProjectType.php`, `app/Content/Project.php`, `app/Content/ProjectRepository.php`
- Create: `content/projects/order-settlement-renewal.md`, `content/projects/reservation-service.md` (예시 2개)
- Create: `tests/fixtures/content/projects/{alpha.md,beta.md,draft.md,broken.md,no-title.md,Bad_Name.md}`
- Modify: `app/Providers/AppServiceProvider.php`
- Test: `tests/Unit/ProjectRepositoryTest.php`

**Interfaces:**
- Produces:

```php
enum ProjectType: string {
    case Company = 'company'; case Freelance = 'freelance'; case Personal = 'personal';
    public function label(): string; // 회사 / 외주 / 개인
}

final readonly class Project {
    public function __construct(
        public string $slug, public string $title, public ProjectType $type,
        public string $summary, public string $period, public string $role,
        /** @var list<string> */ public array $stack,
        public string $result, public bool $featured, public int $order,
        public string $bodyHtml,
    ) {}
}

final class ProjectRepository {
    public function __construct(private string $directory) {}
    /** 공개된 것만, order 오름차순(같으면 slug 순) @return Collection<int, Project> */
    public function all(): Collection;
    /** @return Collection<int, Project> */
    public function featured(): Collection;
    /** @return Collection<int, Project> */
    public function ofType(ProjectType $type): Collection;
    public function find(string $slug): ?Project;
}
```

- `AppServiceProvider::register()`에서 `ProjectRepository`를 `config('portfolio.projects_path')`로 싱글턴 바인딩한다.
- 머리말 규칙: 필수 `title`, `type`(`company|freelance|personal`), `summary`. 선택 `period`·`role`·`result`(기본 `''`), `stack`(기본 `[]`), `featured`(기본 `false`), `order`(기본 `100`), `published`(기본 `true`).
- slug는 확장자를 뺀 파일명이며 `^[a-z0-9]+(-[a-z0-9]+)*$`에 맞아야 한다. 맞지 않는 파일명, YAML 오류, 필수 항목 누락, 잘못된 `type`은 그 파일만 건너뛰고 `Log::warning`을 남긴다.
- `find()`는 slug가 위 정규식에 맞지 않으면 파일을 건드리지 않고 `null`을 돌려준다. 비공개 파일도 `null`.
- 파싱은 `League\CommonMark\Environment\Environment` + `CommonMarkCoreExtension` + `FrontMatterExtension` + `MarkdownConverter`로 한다(옵션 `html_input => 'allow'`: 글쓴이가 사이트 주인이다). 결과가 `RenderedContentWithFrontMatter`가 아니면 머리말 없음으로 보고 건너뛴다.

- [ ] **Step 1: 픽스처 만들기.** `alpha.md`(company, featured, order 2, stack `[PHP, MySQL]`, result `정산 오류 0건`, 본문에 `## 문제` 제목), `beta.md`(freelance, order 1, featured 아님), `draft.md`(`published: false`), `broken.md`(닫히지 않은 YAML 따옴표), `no-title.md`(title 없음), `Bad_Name.md`(내용은 정상).
- [ ] **Step 2: 실패하는 테스트 쓰기**

```php
// tests/Unit/ProjectRepositoryTest.php  (Tests\TestCase 상속: Log 파사드 필요)
private function repo(?string $dir = null): ProjectRepository
{
    return new ProjectRepository($dir ?? base_path('tests/fixtures/content/projects'));
}

public function test_all_returns_only_valid_published_projects_in_order(): void
{
    $this->assertSame(['beta', 'alpha'], $this->repo()->all()->pluck('slug')->all());
}

public function test_project_fields_are_parsed(): void
{
    $p = $this->repo()->find('alpha');
    $this->assertSame(ProjectType::Company, $p->type);
    $this->assertSame('회사', $p->type->label());
    $this->assertSame(['PHP', 'MySQL'], $p->stack);
    $this->assertSame('정산 오류 0건', $p->result);
    $this->assertTrue($p->featured);
    $this->assertStringContainsString('<h2>문제</h2>', $p->bodyHtml);
}

public function test_featured_and_of_type_filter(): void
{
    $this->assertSame(['alpha'], $this->repo()->featured()->pluck('slug')->all());
    $this->assertSame(['beta'], $this->repo()->ofType(ProjectType::Freelance)->pluck('slug')->all());
}

public function test_invalid_files_are_skipped_and_logged(): void
{
    Log::spy();
    $this->repo()->all();
    Log::shouldHaveReceived('warning')->times(3); // broken, no-title, Bad_Name
}

public function test_find_rejects_unsafe_unknown_and_unpublished_slugs(): void
{
    foreach (['../.env', '..%2F.env', 'Alpha', 'draft', 'nope', ''] as $slug) {
        $this->assertNull($this->repo()->find($slug), $slug);
    }
}

public function test_missing_directory_yields_empty_collection(): void
{
    $this->assertCount(0, $this->repo(base_path('tests/fixtures/does-not-exist'))->all());
}
```

- [ ] **Step 3: 실행** `php artisan test --filter=ProjectRepositoryTest` → 클래스 없음으로 실패.
- [ ] **Step 4: 세 클래스 구현, 서비스 프로바이더 바인딩.**
- [ ] **Step 5: 실행** 같은 명령 → 6개 통과.
- [ ] **Step 6: 예시 프로젝트 2개 쓰기.** `order-settlement-renewal.md`(company, featured, order 1, 제목 `주문·정산 시스템 개편 (예시)`)와 `reservation-service.md`(freelance, featured, order 2, 제목 `예약 관리 서비스 구축 (예시)`). 본문은 `## 문제`, `## 내가 한 일`, `## 결과` 세 구역이고 각 2~4문장의 쉬운 한국어다. 맨 위에 "이 글은 예시입니다" 한 줄을 둔다. 요약과 성과 문구는 시안 B의 카드 문구를 쓴다.
- [ ] **Step 7: 커밋** `feat: read projects from markdown files`

---

### Task 3: 사이트 정보, 공통 레이아웃, 첫 화면

**Files:**
- Create: `app/Content/Site.php`, `content/site.yaml`, `tests/fixtures/content/site.yaml`
- Create: `resources/views/components/layout.blade.php`, `resources/views/components/project-card.blade.php`, `resources/views/home.blade.php`, `public/css/site.css`
- Create: `app/Http/Controllers/HomeController.php`
- Modify: `routes/web.php`, `app/Providers/AppServiceProvider.php`, `tests/TestCase.php`
- Test: `tests/Unit/SiteTest.php`, `tests/Feature/HomeTest.php`

**Interfaces:**
- Consumes: `ProjectRepository::featured()`, `Project`.
- Produces:

```php
final class Site {
    public function __construct(private string $path) {}
    /** 점 표기 키로 읽는다. 파일이나 키가 없으면 $default */
    public function get(string $key, mixed $default = null): mixed;
}
```

- `site.yaml` 키: `name`, `title`(직함), `headline`(첫 화면 큰 문장), `intro`(한두 문장), `about`(경력 페이지용 문단), `skills`(목록), `email`, `github`(URL), `privacy_notice`, `career`(목록: `company`, `period`, `role`, `summary`, `highlights` 목록, `stack` 목록).
- `AppServiceProvider`: `Site`를 `config('portfolio.site_path')`로 싱글턴 바인딩하고 `View::share('site', ...)`로 모든 뷰에 `$site`를 준다.
- `tests/TestCase.php`의 `setUp()`에서 `config(['portfolio.projects_path' => base_path('tests/fixtures/content/projects'), 'portfolio.site_path' => base_path('tests/fixtures/content/site.yaml')])`를 넣는다. 이후 모든 Feature 테스트는 픽스처 콘텐츠를 본다.
- `<x-layout title="..." description="...">`: `<html lang="ko">`, `<title>{title} | {site.name}</title>`(title이 없으면 `{site.name} · {site.title}`), `meta description`, `og:title`·`og:description`·`og:type`·`og:url`, `/css/site.css` 링크, 본문 건너뛰기 링크, 상단 메뉴(로고 `~/{name}` → `/`, `프로젝트`·`경력`·`문의`), 현재 메뉴에 `aria-current="page"`, 하단(이메일 `mailto:`, GitHub 링크).
- `<x-project-card :project="$p" :index="$n">`: 라벨 `01 / 회사` 형식, 제목, 요약, 성과(`→ {result}`, 비어 있으면 줄 자체를 그리지 않음), 카드 전체가 `/projects/{slug}` 링크.
- 라우트 이름: `home`.

- [ ] **Step 1: 픽스처 `site.yaml` 만들기** (name `테스트이름`, title `웹개발자`, headline `픽스처 헤드라인`, skills `[PHP, Laravel]`, email `test@example.com`, github `https://github.com/example`, career 1개).
- [ ] **Step 2: 실패하는 테스트 쓰기**

```php
// tests/Unit/SiteTest.php
public function test_reads_nested_keys_and_defaults(): void
{
    $site = new Site(base_path('tests/fixtures/content/site.yaml'));
    $this->assertSame('테스트이름', $site->get('name'));
    $this->assertSame(['PHP', 'Laravel'], $site->get('skills'));
    $this->assertSame('x', $site->get('nope.deep', 'x'));
}

public function test_missing_file_returns_defaults(): void
{
    $this->assertSame('d', (new Site(base_path('nope.yaml')))->get('name', 'd'));
}

// tests/Feature/HomeTest.php
public function test_home_shows_intro_both_exits_and_featured_projects(): void
{
    $this->get('/')->assertOk()
        ->assertSee('픽스처 헤드라인')
        ->assertSee('프로젝트 문의하기')->assertSee(route('contact'), false)
        ->assertSee('이력서 보기')->assertSee(route('career'), false)
        ->assertSee('PHP')
        ->assertSee('01 / 회사')          // alpha: featured
        ->assertDontSee('beta 제목');      // featured 아님 (픽스처 beta의 title)
}

public function test_layout_has_korean_menu_and_meta(): void
{
    $this->get('/')
        ->assertSee('<html lang="ko">', false)
        ->assertSeeInOrder(['프로젝트', '경력', '문의'])
        ->assertSee('property="og:title"', false)
        ->assertSee('name="description"', false);
}

public function test_home_renders_with_no_projects(): void
{
    config(['portfolio.projects_path' => base_path('tests/fixtures/does-not-exist')]);
    $this->get('/')->assertOk()->assertSee('아직 등록된 프로젝트가 없습니다');
}
```

`route('contact')`, `route('career')`, `route('projects.index')`가 이 테스트에 필요하므로, 이 태스크에서 세 라우트를 `abort(404)`를 돌려주는 임시 클로저로 이름만 먼저 등록한다(Task 4~6에서 교체).

- [ ] **Step 3: 실행** `php artisan test --filter='SiteTest|HomeTest'` → 실패.
- [ ] **Step 4: `Site`, 바인딩, 레이아웃, 카드, `HomeController`(`__invoke`), `home.blade.php` 구현.** 첫 화면 구성은 시안 B 그대로: `$ whoami` 프롬프트 → `headline`(포인트 색 강조는 YAML에서 `*풀스택*`처럼 별표로 감싼 부분을 `<em>`으로) → `intro` → 버튼 2개(주 버튼 `프로젝트 문의하기`, 보조 `이력서 보기`) → 기술 태그 → 대표 프로젝트 카드 2열 → `모든 프로젝트 보기` 링크.
- [ ] **Step 5: `public/css/site.css` 쓰기.** Global Constraints의 색·글꼴을 CSS 변수로 두고 시안 B의 수치(제목 50px/800, 본문 16.5px, 카드 반경 10px, 좌우 여백 56px, 최대 폭 1080px)를 따른다. 760px 이하에서 카드 1열, 제목 34px, 좌우 여백 22px. 메뉴는 자바스크립트 없이 좁은 폭에서도 세 항목이 한 줄에 들어가게 글자와 간격을 줄인다. `:focus-visible` 윤곽선과 `prefers-reduced-motion` 처리를 넣는다.
- [ ] **Step 6: 실제 `content/site.yaml` 쓰기.** name `홍길동 (예시)`, title `웹개발자`, headline `10년 차 *풀스택* 웹개발자입니다.`, intro는 시안 B 문구, skills `[PHP, Laravel, MySQL, JavaScript, Linux]`, email `me@example.com`, privacy_notice `입력하신 이름과 이메일은 문의에 답변하는 데만 사용합니다.`, career 예시 3개(회사명은 `A사 (예시)` 형식), about 예시 문단.
- [ ] **Step 7: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 8: 눈으로 확인.** `php artisan serve` 후 Playwright로 `/`를 1200px와 390px 폭에서 스크린샷 찍어 시안 B와 비교하고 어긋난 간격·크기를 고친다.
- [ ] **Step 9: 커밋** `feat: add site content, layout and home page`

---

### Task 4: 프로젝트 목록, 상세, 404

**Files:**
- Create: `app/Http/Controllers/ProjectController.php`, `resources/views/projects/index.blade.php`, `resources/views/projects/show.blade.php`, `resources/views/errors/404.blade.php`
- Modify: `routes/web.php`, `public/css/site.css`
- Test: `tests/Feature/ProjectsTest.php`

**Interfaces:**
- Consumes: `ProjectRepository::{all,ofType,find}`, `ProjectType`, `<x-layout>`, `<x-project-card>`.
- Produces: 라우트 `projects.index`(`GET /projects`), `projects.show`(`GET /projects/{slug}`, 제약 없이 받고 컨트롤러에서 `find()`가 `null`이면 `abort(404)`).
- 목록 필터: `?type=company|freelance|personal`. `ProjectType::tryFrom()`이 `null`이면 전체. 필터 링크는 `전체 / 회사 / 외주 / 개인`이며 현재 것에 `aria-current="true"`.
- 상세: 종류 라벨, 제목, 요약, 정보 표(기간·역할·사용 기술: 값이 빈 항목은 줄을 그리지 않음), 성과 강조 줄, 본문 HTML(`{!! !!}`), 맨 아래 `프로젝트 문의하기` 버튼과 `← 프로젝트 목록` 링크. `<x-layout>`의 title은 프로젝트 제목, description은 요약.
- 404: `<x-layout title="페이지를 찾을 수 없습니다">`, 프롬프트 `$ cd {요청 경로}` 다음 줄에 `찾을 수 없는 페이지입니다`, `처음으로` 링크.

- [ ] **Step 1: 실패하는 테스트 쓰기**

```php
public function test_index_lists_published_projects_in_order(): void
{
    $this->get('/projects')->assertOk()
        ->assertSeeInOrder(['beta 제목', 'alpha 제목'])
        ->assertDontSee('draft 제목');
}

public function test_index_filters_by_type_and_ignores_unknown_type(): void
{
    $this->get('/projects?type=freelance')->assertOk()->assertSee('beta 제목')->assertDontSee('alpha 제목');
    $this->get('/projects?type=xyz')->assertOk()->assertSee('alpha 제목')->assertSee('beta 제목');
}

public function test_index_shows_empty_state(): void
{
    config(['portfolio.projects_path' => base_path('tests/fixtures/does-not-exist')]);
    $this->get('/projects')->assertOk()->assertSee('아직 등록된 프로젝트가 없습니다');
    $this->get('/projects?type=personal')->assertOk(); // 픽스처에 personal 없음
}

public function test_show_renders_project_body_and_meta(): void
{
    $this->get('/projects/alpha')->assertOk()
        ->assertSee('alpha 제목')->assertSee('<h2>문제</h2>', false)
        ->assertSee('정산 오류 0건')->assertSee('MySQL')
        ->assertSee('<title>alpha 제목 | 테스트이름</title>', false);
}

public function test_unknown_unpublished_and_unsafe_slugs_are_404(): void
{
    foreach (['/projects/nope', '/projects/draft', '/projects/Alpha', '/projects/..%2F.env', '/no-such-page'] as $url) {
        $this->get($url)->assertNotFound()->assertSee('찾을 수 없는 페이지입니다');
    }
}

public function test_new_markdown_file_appears_without_code_changes(): void
{
    $dir = storage_path('framework/testing/projects-'.uniqid());
    File::makeDirectory($dir, 0755, true);
    File::put($dir.'/brand-new.md', "---\ntitle: 새 프로젝트\ntype: personal\nsummary: 요약\n---\n본문");
    config(['portfolio.projects_path' => $dir]);
    $this->app->forgetInstance(ProjectRepository::class);

    $this->get('/projects')->assertSee('새 프로젝트');
    $this->get('/projects/brand-new')->assertOk()->assertSee('본문');
    File::deleteDirectory($dir);
}
```

(픽스처 `alpha.md`·`beta.md`·`draft.md`의 title을 각각 `alpha 제목`·`beta 제목`·`draft 제목`으로 맞춘다.)

- [ ] **Step 2: 실행** `php artisan test --filter=ProjectsTest` → 실패.
- [ ] **Step 3: 컨트롤러, 뷰 3개, 스타일 구현.** 임시 `projects.index` 라우트를 교체한다. 본문 영역(`.prose`)은 제목·문단·목록·코드·인용·이미지(`max-width:100%`) 스타일을 갖는다. 설정 값을 테스트 중에 바꿀 수 있도록 Repository 바인딩이 `config()`를 바인딩 시점이 아닌 해석 시점에 읽는지 확인한다.
- [ ] **Step 4: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 5: 눈으로 확인.** `/projects`, `/projects/order-settlement-renewal`, `/없는주소`를 1200px·390px에서 스크린샷으로 확인.
- [ ] **Step 6: 커밋** `feat: add project list, detail and 404 pages`

---

### Task 5: 경력 페이지

**Files:**
- Create: `app/Http/Controllers/CareerController.php`, `resources/views/career.blade.php`
- Modify: `routes/web.php`, `public/css/site.css`
- Test: `tests/Feature/CareerTest.php`

**Interfaces:**
- Consumes: `$site->get('about')`, `$site->get('career', [])`, `$site->get('skills', [])`.
- Produces: 라우트 `career`(`GET /career`).
- 구성: 프롬프트 `$ cat career.md` → 제목 `경력` → `about` 문단 → 기술 태그 → 연표(최신이 위: YAML에 적힌 순서 그대로. 각 항목은 기간(고정폭), 회사, 역할, 요약, 주요 성과 목록, 기술 태그) → `프로젝트 문의하기`·`프로젝트 보기` 버튼. `career`가 비면 연표 구역을 그리지 않는다.

- [ ] **Step 1: 실패하는 테스트 쓰기**

```php
public function test_career_shows_about_and_timeline(): void
{
    $this->get('/career')->assertOk()
        ->assertSee('픽스처 소개 문단')
        ->assertSee('픽스처 회사')->assertSee('2020 – 현재')->assertSee('픽스처 성과')
        ->assertSee('<title>경력 | 테스트이름</title>', false);
}

public function test_career_renders_without_site_file(): void
{
    config(['portfolio.site_path' => base_path('nope.yaml')]);
    $this->app->forgetInstance(Site::class);
    $this->get('/career')->assertOk();
}
```

(픽스처 `site.yaml`의 about·career 값을 위 문자열로 맞춘다.)

- [ ] **Step 2: 실행** `php artisan test --filter=CareerTest` → 실패.
- [ ] **Step 3: 구현.** 임시 `career` 라우트 교체.
- [ ] **Step 4: 실행** `php artisan test` → 전부 통과. 스크린샷으로 1200px·390px 확인.
- [ ] **Step 5: 커밋** `feat: add career page`

---

### Task 6: 문의 폼

**Files:**
- Create: `app/Http/Controllers/ContactController.php`, `app/Http/Requests/ContactRequest.php`, `app/Mail/ContactMessage.php`, `resources/views/contact.blade.php`, `resources/views/mail/contact.blade.php`
- Modify: `routes/web.php`, `public/css/site.css`
- Test: `tests/Feature/ContactTest.php`

**Interfaces:**
- Consumes: `config('portfolio.contact_to')`, `$site->get('privacy_notice')`.
- Produces: 라우트 `contact`(`GET /contact`), `contact.send`(`POST /contact`, 미들웨어 `throttle:5,1`).
- 입력: `name`(필수, 최대 50자, 줄바꿈 불가 `not_regex:/[\r\n]/`), `email`(필수, `email`, 최대 100자), `kind`(필수, `hiring|project|other` → 화면 표시 `채용 제안 / 프로젝트 의뢰 / 기타`), `message`(필수, 10~5000자), `website`(숨은 칸, 스팸 미끼).
- 검증 메시지는 `ContactRequest::messages()`·`attributes()`에 한국어로 직접 적는다(예: `이름을 입력해 주세요.`, `이메일 형식이 올바르지 않습니다.`, `내용은 10자 이상 적어 주세요.`).
- `website`가 채워져 있으면 검증·발송 없이 성공 때와 똑같이 응답한다.
- 성공: `Mail::to(config('portfolio.contact_to'))->send(new ContactMessage(name, email, kind, message))` 후 `/contact`로 리다이렉트하고 세션 `status`로 `문의가 접수되었습니다. 확인 후 답변드리겠습니다.`를 보여준다.
- `ContactMessage`: 제목 `[포트폴리오 문의] {종류 한글} - {name}`, `replyTo`는 보낸 사람 이메일, 본문은 텍스트 뷰 `mail.contact`.
- 폼: 모든 입력에 `<label for>`, 오류는 입력 아래에 `role="alert"`로, 이전 입력값 유지(`old()`), `@csrf`, 숨은 칸은 화면 밖으로 빼고 `tabindex="-1" autocomplete="off" aria-hidden="true"`. 폼 아래에 `privacy_notice` 한 줄. `?kind=project`로 들어오면 종류가 미리 선택된다(첫 화면과 상세의 `프로젝트 문의하기` 버튼이 이 주소를 쓴다).

- [ ] **Step 1: 실패하는 테스트 쓰기**

```php
private array $valid = ['name' => '김의뢰', 'email' => 'client@example.com', 'kind' => 'project', 'message' => '쇼핑몰 개편을 문의드립니다.'];

public function test_form_page_shows_fields_and_privacy_notice(): void
{
    $this->get('/contact?kind=project')->assertOk()
        ->assertSee('프로젝트 의뢰')->assertSee('채용 제안')
        ->assertSee('픽스처 개인정보 안내')
        ->assertSee('value="project" selected', false);
}

public function test_valid_submission_sends_mail_and_confirms(): void
{
    Mail::fake();
    $this->post('/contact', $this->valid)->assertRedirect('/contact')->assertSessionHas('status');
    Mail::assertSent(ContactMessage::class, fn ($m) =>
        $m->hasTo(config('portfolio.contact_to'))
        && $m->hasReplyTo('client@example.com')
        && $m->hasSubject('[포트폴리오 문의] 프로젝트 의뢰 - 김의뢰'));
    $this->get('/contact')->assertSee('문의가 접수되었습니다');
}

public function test_invalid_input_shows_korean_errors_and_sends_nothing(): void
{
    Mail::fake();
    $this->from('/contact')->post('/contact', ['name' => '', 'email' => 'nope', 'kind' => 'x', 'message' => '짧음'])
        ->assertRedirect('/contact')
        ->assertSessionHasErrors(['name', 'email', 'kind', 'message']);
    $this->get('/contact')->assertSee('이름을 입력해 주세요.');
    Mail::assertNothingSent();
}

public function test_newline_in_name_and_oversized_message_are_rejected(): void
{
    Mail::fake();
    $this->post('/contact', [...$this->valid, 'name' => "a\r\nBcc: x@example.com"])->assertSessionHasErrors('name');
    $this->post('/contact', [...$this->valid, 'message' => str_repeat('가', 5001)])->assertSessionHasErrors('message');
    Mail::assertNothingSent();
}

public function test_honeypot_submission_looks_successful_but_sends_nothing(): void
{
    Mail::fake();
    $this->post('/contact', [...$this->valid, 'website' => 'http://spam.example'])
        ->assertRedirect('/contact')->assertSessionHas('status');
    Mail::assertNothingSent();
}

public function test_sixth_submission_within_a_minute_is_throttled(): void
{
    Mail::fake();
    foreach (range(1, 5) as $i) { $this->post('/contact', $this->valid)->assertRedirect(); }
    $this->post('/contact', $this->valid)->assertStatus(429);
}
```

(픽스처 `site.yaml`의 `privacy_notice`를 `픽스처 개인정보 안내`로 둔다.)

- [ ] **Step 2: 실행** `php artisan test --filter=ContactTest` → 실패.
- [ ] **Step 3: 구현.** 임시 `contact` 라우트 교체. 첫 화면·상세·경력의 `프로젝트 문의하기` 링크를 `route('contact', ['kind' => 'project'])`로 맞춘다(HomeTest의 `route('contact')` 단언은 접두 일치로 계속 통과한다).
- [ ] **Step 4: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 5: 실제 동작 확인.** `php artisan serve`에서 Playwright로 폼을 채워 보내고 완료 안내를 확인한 뒤, `storage/logs/laravel.log`에 메일 내용이 기록됐는지 본다. 빈 폼 제출 시 오류 표시도 1200px·390px 스크린샷으로 확인.
- [ ] **Step 6: 커밋** `feat: add contact form with log-mailer default`

---

### Task 7: README와 마무리 점검

**Files:**
- Create: `README.md` (덮어쓰기)
- Modify: 점검에서 나온 수정 사항

- [ ] **Step 1: README를 한국어로 쓴다.** 구역: ① 소개 한 줄 ② 필요한 것(PHP 8.3 이상·권장 8.4 이상, Composer, PHP 확장 `openssl mbstring curl fileinfo zip`) ③ 윈도우에서 설치·실행(`composer install` → `copy .env.example .env` → `php artisan key:generate` → `php artisan serve` → `http://127.0.0.1:8000`) ④ 프로젝트 추가하기(`content/projects/`에 파일 추가, 파일명 규칙, 머리말 항목 표, 복사해 쓸 전체 예시, `published: false`로 숨기기) ⑤ 소개·경력 고치기(`content/site.yaml` 항목 표, `headline`의 별표 강조) ⑥ 문의 메일을 실제로 받기(`.env`의 `MAIL_MAILER`·`MAIL_HOST`·`MAIL_PORT`·`MAIL_USERNAME`·`MAIL_PASSWORD`·`MAIL_FROM_ADDRESS`·`CONTACT_TO_ADDRESS`, 그 전까지는 `storage/logs/laravel.log`에 기록됨) ⑦ 테스트 실행(`php artisan test`) ⑧ 나중에 할 일(PDF 이력서 버튼, 웹서버 배포).
- [ ] **Step 2: README대로 처음부터 따라 해 본다.** 새 폴더에 저장소를 복제해 ③의 명령을 순서대로 실행하고 다섯 페이지가 열리는지 확인한다.
- [ ] **Step 3: 전체 점검.** `php artisan test` 전부 통과. `grep -rnE "8\.4|->\w+ \{ (get|set)" app/`로 8.4 전용 문법이 없는지 본다. 다섯 페이지와 404를 1200px·390px에서 스크린샷으로 훑어 넘치는 글자·깨진 줄·대비 낮은 글자를 고친다. 키보드 Tab만으로 메뉴와 폼을 쓸 수 있는지 확인한다.
- [ ] **Step 4: 커밋·푸시** `docs: add Korean README` 후 `git push -u origin claude/focused-brahmagupta-qi0x0e`.
