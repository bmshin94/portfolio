# 프로젝트 관리 화면과 로그인 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 사이트 주인이 로그인해 브라우저에서 프로젝트를 등록·수정·삭제하고 이미지를 올릴 수 있게 한다.

**Architecture:** 프로젝트와 계정을 MySQL에 Eloquent 모델로 저장한다. 공개 페이지는 파일 대신 `Project` 모델을 읽고, 기존 마크다운 파서는 가져오기 명령 전용 읽기 도구로 남긴다. 관리 화면은 `/admin` 아래의 세션 로그인 보호 라우트이며 이미지는 `public/uploads/projects/{id}/`에 저장한다.

**Tech Stack:** Laravel 13(Eloquent, 세션 인증, RateLimiter), MySQL/MariaDB, 테스트는 메모리 SQLite + `RefreshDatabase`, Blade, 기존 `public/css/site.css`.

**Spec:** `docs/superpowers/specs/2026-12-10-admin-projects-design.md` (앞선 설계 `2026-12-10-portfolio-site-design.md`도 유효)

## Global Constraints

- PHP 8.3에서 동작해야 한다. 8.4 전용 문법 금지. 윈도우·리눅스 양쪽에서 동작.
- Node 빌드 없음. 자바스크립트는 쓰지 않는다(삭제 확인도 별도 화면으로 한다).
- `php artisan storage:link`에 기대지 않는다. 올린 파일은 `public/uploads/` 아래에 직접 둔다.
- 화면 문구는 쉬운 한국어. 색·글꼴은 기존 `site.css` 변수를 쓴다.
- 운영 DB는 MySQL. `.env.example` 기본값: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=portfolio`, `DB_USERNAME=root`, `DB_PASSWORD=`(빈 값). 테스트는 `phpunit.xml`의 `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`.
- 마이그레이션은 MySQL과 SQLite 양쪽에서 돌아야 한다(원시 SQL 금지).
- 주소(slug) 규칙: `^[a-z0-9]+(-[a-z0-9]+)*$`, 최대 100자, 유일.
- 이미지: jpg·jpeg·png·webp·gif만, 5MB(5120KB)까지, SVG 불가.
- 로그인 실패 제한: 이메일+IP 조합으로 1분에 5번.
- 세션·캐시 드라이버는 `file` 유지.
- 커밋은 `claude/focused-brahmagupta-qi0x0e` 브랜치에만, 메시지 끝에 세션 attribution 두 줄.

## Review Focus

1. **로그인하지 않은 요청**이 `/admin` 아래의 모든 GET·POST·PUT·DELETE 주소(이미지 올리기·삭제 포함)에서 로그인 화면으로 보내지고 아무것도 바뀌지 않는다. (Task 3, 4, 5)
2. **이미지로 위장한 파일**(내용은 PHP인데 이름이 `.jpg`, 또는 이름이 `.php`)이 거부되고, 저장되는 파일의 확장자는 허용 목록 안에서만 정해진다. (Task 5)
3. **이미지 삭제 주소의 파일명 조작**(`..%2F..%2F.env`, 다른 프로젝트의 파일명) → 404, 폴더 밖 파일은 지워지지 않는다. (Task 5)
4. **수정 시 주소 중복 검사**가 자기 자신은 허용하고 다른 프로젝트의 주소는 거부한다. 주소를 바꿔도 이미지 폴더(id 기준)는 그대로다. (Task 4)
5. **비공개 글**이 로그인하지 않은 방문자의 목록·첫 화면·상세·종류 필터 어디에도 나오지 않고, 주인에게만 미리보기 표시와 함께 보인다. (Task 2)

---

## File Structure

```
database/migrations/..._create_users_table.php
database/migrations/..._create_projects_table.php
app/Models/User.php
app/Models/Project.php                    Eloquent 모델 + 범위 + bodyHtml
app/Content/MarkdownRenderer.php          마크다운 → HTML
app/Content/MarkdownProjectReader.php     (기존 ProjectRepository를 이름 바꿔 가져오기 전용으로)
app/Content/Project.php                   삭제 (값 객체)
app/Content/ProjectImages.php             프로젝트별 이미지 폴더 다루기
app/Console/Commands/CreateAdmin.php      portfolio:create-admin
app/Console/Commands/ImportProjects.php   portfolio:import-projects
app/Http/Controllers/Admin/LoginController.php
app/Http/Controllers/Admin/ProjectController.php
app/Http/Controllers/Admin/ProjectImageController.php
app/Http/Requests/Admin/ProjectRequest.php
resources/views/components/admin-layout.blade.php
resources/views/admin/login.blade.php
resources/views/admin/projects/{index,form,delete}.blade.php
tests/Feature/Admin/{Login,Projects,Images}Test.php
tests/Feature/{ImportProjects,CreateAdmin}CommandTest.php
tests/Unit/{ProjectModel,MarkdownProjectReader}Test.php
```

---

### Task 1: DB 기반, 모델

**Files:**
- Create: 마이그레이션 2개, `app/Models/User.php`, `app/Models/Project.php`, `app/Content/MarkdownRenderer.php`
- Modify: `.env.example`, `phpunit.xml`, `.gitignore`(`/public/uploads` 추가), `config/portfolio.php`
- Test: `tests/Unit/ProjectModelTest.php`

**Interfaces:**
- Produces:
  - `users`: `id`, `email`(unique), `password`, `remember_token`, timestamps. `User extends Authenticatable`, `$fillable = ['email','password']`, `password`는 `hashed` 캐스트.
  - `projects`: `id`, `slug`(string 100, unique), `title`, `type`(string 20), `summary`(string 255), `period`·`role`·`result`(string 255, 기본 `''`), `stack`(json), `body`(longText, nullable), `featured`(boolean, 기본 false), `published`(boolean, 기본 true), `sort_order`(integer, 기본 100), timestamps.
  - `App\Models\Project`: `$fillable`은 위 항목 전부(id·timestamps 제외). 캐스트 `type => ProjectType`, `stack => 'array'`, `featured`·`published => 'boolean'`, `sort_order => 'integer'`. 범위 `scopePublished($q)`, `scopeOrdered($q)`(`sort_order` 오름차순 → `slug` 오름차순), `scopeFeatured($q)`. 접근자 `bodyHtml`(문자열, `MarkdownRenderer`로 변환, body가 null이면 `''`). `stack`이 null이면 `[]`를 돌려준다.
  - `MarkdownRenderer::toHtml(string $markdown): string` — CommonMark 핵심 확장, `html_input => 'allow'`.
  - `config('portfolio.uploads_path')` 기본 `public_path('uploads')`.

- [ ] **Step 1: 실패하는 테스트 쓰기** (`RefreshDatabase` 사용)

```php
public function test_scopes_hide_drafts_and_order_by_sort_order_then_slug(): void
{
    Project::create(['slug' => 'b', 'title' => 'B', 'type' => 'company', 'summary' => 's', 'sort_order' => 2]);
    Project::create(['slug' => 'c', 'title' => 'C', 'type' => 'personal', 'summary' => 's', 'sort_order' => 1]);
    Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'personal', 'summary' => 's', 'sort_order' => 1, 'featured' => true]);
    Project::create(['slug' => 'd', 'title' => 'D', 'type' => 'company', 'summary' => 's', 'published' => false, 'featured' => true]);

    $this->assertSame(['a', 'c', 'b'], Project::published()->ordered()->pluck('slug')->all());
    $this->assertSame(['a'], Project::published()->featured()->pluck('slug')->all());
}

public function test_casts_defaults_and_body_html(): void
{
    $p = Project::create(['slug' => 'x', 'title' => 'X', 'type' => 'freelance', 'summary' => 's', 'stack' => ['PHP', 'MySQL'], 'body' => "## 문제\n\n본문"])->fresh();

    $this->assertSame(ProjectType::Freelance, $p->type);
    $this->assertSame(['PHP', 'MySQL'], $p->stack);
    $this->assertTrue($p->published);
    $this->assertFalse($p->featured);
    $this->assertSame(100, $p->sort_order);
    $this->assertSame('', $p->period);
    $this->assertStringContainsString('<h2>문제</h2>', $p->bodyHtml);
}

public function test_missing_stack_and_body_are_safe(): void
{
    $p = Project::create(['slug' => 'y', 'title' => 'Y', 'type' => 'company', 'summary' => 's'])->fresh();

    $this->assertSame([], $p->stack);
    $this->assertSame('', $p->bodyHtml);
}

public function test_slug_must_be_unique(): void
{
    Project::create(['slug' => 'dup', 'title' => 'A', 'type' => 'company', 'summary' => 's']);
    $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
    Project::create(['slug' => 'dup', 'title' => 'B', 'type' => 'company', 'summary' => 's']);
}
```

- [ ] **Step 2: 실행** `php artisan test --filter=ProjectModelTest` → 클래스 없음으로 실패.
- [ ] **Step 3: `.env.example`·`phpunit.xml`·`.gitignore`·`config/portfolio.php` 수정, 마이그레이션과 모델, 렌더러 구현.**
- [ ] **Step 4: 실행** → 4개 통과. 기존 테스트도 전부 통과(`php artisan test`).
- [ ] **Step 5: 커밋** `feat: add database, user and project models`

---

### Task 2: 공개 페이지를 DB로 전환, 가져오기 명령, 미리보기

**Files:**
- Rename: `app/Content/ProjectRepository.php` → `app/Content/MarkdownProjectReader.php`
- Delete: `app/Content/Project.php`
- Create: `app/Console/Commands/ImportProjects.php`
- Modify: `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/{HomeController,ProjectController}.php`, `resources/views/projects/show.blade.php`, `public/css/site.css`, `tests/TestCase.php`
- Test: `tests/Unit/MarkdownProjectReaderTest.php`(기존 `ProjectRepositoryTest` 대체), `tests/Feature/ImportProjectsCommandTest.php`, 기존 `HomeTest`·`ProjectsTest`·`RobustnessTest` 수정

**Interfaces:**
- Consumes: `Project` 모델과 범위, `MarkdownRenderer`.
- Produces:
  - `MarkdownProjectReader::__construct(string $directory)`, `read(): array` — `['projects' => list<array>, 'skipped' => list<array{file: string, reason: string}>]`. 각 프로젝트 배열의 키는 `Project::$fillable`과 같다(`slug,title,type,summary,period,role,stack,result,body,featured,published,sort_order`). `body`는 머리말을 뺀 **마크다운 원문**. `published: false` 파일도 `published => false`로 포함한다. 형식 오류 파일은 `skipped`에 넣고 `Log::warning`을 남긴다. 기존의 숫자·날짜 원문 복원과 yes/no 처리 동작은 유지한다.
  - `portfolio:import-projects {--path=}`: 기본 경로 `config('portfolio.projects_path')`. slug가 DB에 있으면 건너뛴다. 출력 마지막 줄: `가져옴 N개, 이미 있어 건너뜀 N개, 형식 오류 N개`. 형식 오류 파일은 파일명과 이유를 한 줄씩 출력한다. 종료 코드 0.
  - `TestCase::importFixtureProjects(): void` — 픽스처 폴더를 가져오기 명령으로 DB에 넣는 테스트 도우미.
  - 공개 컨트롤러: 첫 화면 `Project::published()->featured()->ordered()->get()`, 목록은 종류 필터 + `published()->ordered()`, 상세는 slug로 찾되 **비공개면 로그인한 사용자에게만** 보이고 `$isPreview = true`를 뷰에 준다. 방문자에게는 404.
  - 상세 화면: `$isPreview`면 맨 위에 `<p class="notice notice--preview">비공개 글 미리보기입니다. 방문자에게는 보이지 않습니다.</p>`.
- 뷰가 쓰는 속성 이름(`slug,title,type,summary,period,role,stack,result,bodyHtml`)은 모델이 그대로 제공하므로 카드·목록·상세 뷰의 다른 부분은 바꾸지 않는다.

- [ ] **Step 1: 읽기 도구 테스트를 새 형태로 고친다.** `ProjectRepositoryTest`의 6개와 `RobustnessTest`의 프로젝트 파일 관련 3개를 `MarkdownProjectReaderTest`로 옮기고 단언을 바꾼다.

```php
public function test_reads_valid_files_including_drafts_and_reports_skipped(): void
{
    $result = (new MarkdownProjectReader(base_path('tests/fixtures/content/projects')))->read();

    $this->assertEqualsCanonicalizing(['alpha', 'beta', 'draft'], array_column($result['projects'], 'slug'));
    $this->assertEqualsCanonicalizing(['broken.md', 'no-title.md', 'Bad_Name.md'], array_column($result['skipped'], 'file'));
}

public function test_fields_are_parsed_and_body_stays_markdown(): void
{
    $alpha = collect((new MarkdownProjectReader(base_path('tests/fixtures/content/projects')))->read()['projects'])->firstWhere('slug', 'alpha');

    $this->assertSame('company', $alpha['type']);
    $this->assertSame(['PHP', 'MySQL'], $alpha['stack']);
    $this->assertSame(2, $alpha['sort_order']);
    $this->assertTrue($alpha['featured']);
    $this->assertTrue($alpha['published']);
    $this->assertStringContainsString('## 문제', $alpha['body']);
    $this->assertStringNotContainsString('title:', $alpha['body']);
}
// + 옮겨 온 것: 없는 폴더 → 빈 결과, 2025.10·2025-03-01·100 원문 유지, 따옴표·주석 처리,
//   published: no / "false" → published false, featured: yes → featured true
```

- [ ] **Step 2: 가져오기 명령 테스트 쓰기**

```php
public function test_import_creates_projects_and_is_safe_to_repeat(): void
{
    $this->artisan('portfolio:import-projects')
        ->expectsOutputToContain('가져옴 3개, 이미 있어 건너뜀 0개, 형식 오류 3개')
        ->assertExitCode(0);

    $this->assertSame(3, Project::count());
    $this->assertFalse(Project::where('slug', 'draft')->value('published'));

    $this->artisan('portfolio:import-projects')
        ->expectsOutputToContain('가져옴 0개, 이미 있어 건너뜀 3개')
        ->assertExitCode(0);

    $this->assertSame(3, Project::count());
}

public function test_import_does_not_overwrite_edited_projects(): void
{
    $this->artisan('portfolio:import-projects');
    Project::where('slug', 'alpha')->update(['title' => '고친 제목']);
    $this->artisan('portfolio:import-projects');

    $this->assertSame('고친 제목', Project::where('slug', 'alpha')->value('title'));
}
```

- [ ] **Step 3: 공개 페이지 테스트 고치기.** `HomeTest`, `ProjectsTest`, `RobustnessTest`에 `RefreshDatabase`를 쓰고 `setUp()`에서 `$this->importFixtureProjects()`를 부른다. "프로젝트 0개" 테스트는 가져오기를 하지 않는 별도 테스트로 바꾼다. `test_new_markdown_file_appears_without_code_changes`는 지운다(Task 4의 관리 화면 등록 테스트가 대신한다). 미리보기 테스트를 `ProjectsTest`에 더한다:

```php
public function test_draft_is_hidden_from_visitors_everywhere(): void
{
    Project::where('slug', 'draft')->update(['featured' => true]);

    $this->get('/')->assertDontSee('draft 제목');
    $this->get('/projects')->assertDontSee('draft 제목');
    $this->get('/projects?type=personal')->assertDontSee('draft 제목');
    $this->get('/projects/draft')->assertNotFound();
}

public function test_owner_can_preview_a_draft(): void
{
    $this->actingAs(User::create(['email' => 'me@example.com', 'password' => 'password1']))
        ->get('/projects/draft')->assertOk()
        ->assertSee('draft 제목')->assertSee('비공개 글 미리보기입니다');
}
```

- [ ] **Step 4: 실행** `php artisan test` → 새·수정 테스트가 실패하는 것을 확인.
- [ ] **Step 5: 구현.** 읽기 도구 이름 바꾸고 `read()`로 정리, 값 객체 삭제, 명령 구현, 컨트롤러 전환, 서비스 프로바이더에서 `ProjectRepository` 바인딩 제거, 미리보기 표시와 `.notice--preview` 스타일.
- [ ] **Step 6: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 7: 커밋** `feat: serve projects from the database and add markdown import`

---

### Task 3: 계정 만들기 명령, 로그인

**Files:**
- Create: `app/Console/Commands/CreateAdmin.php`, `app/Http/Controllers/Admin/LoginController.php`, `resources/views/components/admin-layout.blade.php`, `resources/views/admin/login.blade.php`
- Modify: `routes/web.php`, `bootstrap/app.php`, `public/css/site.css`
- Test: `tests/Feature/CreateAdminCommandTest.php`, `tests/Feature/Admin/LoginTest.php`

**Interfaces:**
- Consumes: `User`.
- Produces:
  - `portfolio:create-admin {--email=} {--password=}`: 옵션이 없으면 `이메일`, `비밀번호 (8자 이상)`을 묻는다(비밀번호는 `secret`). 이메일 형식이 틀리거나 비밀번호가 8자 미만이면 한국어 오류와 종료 코드 1. 같은 이메일이 있으면 비밀번호만 바꾸고 `비밀번호를 바꿨습니다`, 없으면 `계정을 만들었습니다`.
  - 라우트: `GET /admin/login`(`login`), `POST /admin/login`(`admin.login.attempt`) — 둘 다 `guest` 미들웨어. `POST /admin/logout`(`admin.logout`) — `auth`. `GET /admin`(`admin.projects.index`)은 이 태스크에서 `auth` 그룹 안의 임시 화면(문구 `프로젝트 관리`)으로 두고 Task 4에서 교체한다.
  - `bootstrap/app.php`: `redirectGuestsTo(fn () => route('login'))`, `redirectUsersTo(fn () => route('admin.projects.index'))`.
  - 로그인: `email`·`password` 필수, `remember` 선택. 성공 시 세션 재생성 후 `redirect()->intended(route('admin.projects.index'))`. 실패 문구 `이메일 또는 비밀번호가 올바르지 않습니다.`(email 오류로, 이메일 입력만 유지). 제한 키 `Str::lower(email).'|'.ip`, 5번 초과 시 문구 `로그인 시도가 너무 많습니다. :seconds초 뒤에 다시 시도해 주세요.`, 성공하면 제한 기록을 지운다.
  - 로그아웃: `Auth::logout()`, 세션 무효화, 토큰 재생성, `/`로 이동.
  - `<x-admin-layout title="...">`: `<meta name="robots" content="noindex, nofollow">`, `site.css`, 상단에 `~/관리` 로고(→ `/admin`), `사이트 보기`(→ `/`), 로그아웃 버튼(POST 폼, 로그인 상태일 때만), 세션 `status` 알림 영역.

- [ ] **Step 1: 실패하는 테스트 쓰기**

```php
// CreateAdminCommandTest (RefreshDatabase)
public function test_creates_an_account_then_changes_its_password(): void
{
    $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'first-pass'])
        ->expectsOutputToContain('계정을 만들었습니다')->assertExitCode(0);
    $this->assertTrue(Hash::check('first-pass', User::first()->password));

    $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'second-pass'])
        ->expectsOutputToContain('비밀번호를 바꿨습니다')->assertExitCode(0);
    $this->assertSame(1, User::count());
    $this->assertTrue(Hash::check('second-pass', User::first()->password));
}

public function test_prompts_when_options_are_missing(): void
{
    $this->artisan('portfolio:create-admin')
        ->expectsQuestion('이메일', 'me@example.com')
        ->expectsQuestion('비밀번호 (8자 이상)', 'prompted-pass')
        ->assertExitCode(0);
    $this->assertTrue(Hash::check('prompted-pass', User::first()->password));
}

public function test_rejects_bad_email_and_short_password(): void
{
    $this->artisan('portfolio:create-admin', ['--email' => 'nope', '--password' => 'long-enough'])->assertExitCode(1);
    $this->artisan('portfolio:create-admin', ['--email' => 'me@example.com', '--password' => 'short'])->assertExitCode(1);
    $this->assertSame(0, User::count());
}

// Admin/LoginTest (RefreshDatabase; setUp에서 User 1명: me@example.com / correct-pass)
public function test_guest_is_sent_to_login_and_back_after_signing_in(): void
{
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->post('/admin/login', ['email' => 'me@example.com', 'password' => 'correct-pass'])->assertRedirect('/admin');
    $this->assertAuthenticated();
}

public function test_login_page_is_korean_and_not_indexed(): void
{
    $this->get('/admin/login')->assertOk()
        ->assertSee('로그인')->assertSee('로그인 유지')
        ->assertSee('content="noindex, nofollow"', false);
}

public function test_wrong_credentials_show_one_generic_message(): void
{
    foreach ([['me@example.com', 'wrong'], ['nobody@example.com', 'correct-pass']] as [$email, $password]) {
        $this->from('/admin/login')->followingRedirects()
            ->post('/admin/login', ['email' => $email, 'password' => $password])
            ->assertSee('이메일 또는 비밀번호가 올바르지 않습니다.');
        $this->assertGuest();
    }
}

public function test_sixth_wrong_attempt_is_locked_out_even_with_the_right_password(): void
{
    foreach (range(1, 5) as $i) {
        $this->post('/admin/login', ['email' => 'me@example.com', 'password' => 'wrong']);
    }
    $this->from('/admin/login')->followingRedirects()
        ->post('/admin/login', ['email' => 'me@example.com', 'password' => 'correct-pass'])
        ->assertSee('로그인 시도가 너무 많습니다');
    $this->assertGuest();
}

public function test_logout_ends_the_session(): void
{
    $this->actingAs(User::first())->post('/admin/logout')->assertRedirect('/');
    $this->assertGuest();
    $this->get('/admin')->assertRedirect('/admin/login');
}

public function test_signed_in_user_skips_the_login_page(): void
{
    $this->actingAs(User::first())->get('/admin/login')->assertRedirect('/admin');
}

public function test_public_menu_has_no_admin_link(): void
{
    $this->get('/')->assertDontSee('/admin', false);
}
```

- [ ] **Step 2: 실행** `php artisan test --filter='CreateAdminCommandTest|LoginTest'` → 실패.
- [ ] **Step 3: 구현.**
- [ ] **Step 4: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 5: 커밋** `feat: add admin account command and login`

---

### Task 4: 프로젝트 등록·수정·삭제

**Files:**
- Create: `app/Http/Controllers/Admin/ProjectController.php`, `app/Http/Requests/Admin/ProjectRequest.php`, `resources/views/admin/projects/{index,form,delete}.blade.php`
- Modify: `routes/web.php`, `public/css/site.css`
- Test: `tests/Feature/Admin/ProjectsTest.php`

**Interfaces:**
- Consumes: `Project`, `<x-admin-layout>`, `auth` 미들웨어.
- Produces (모두 `auth` 그룹, 경로 매개변수 `{project}`는 id 바인딩):
  - `GET /admin` `admin.projects.index` — 전체(비공개 포함), `ordered()`.
  - `GET /admin/projects/create` `admin.projects.create`, `POST /admin/projects` `admin.projects.store`
  - `GET /admin/projects/{project}/edit` `admin.projects.edit`, `PUT /admin/projects/{project}` `admin.projects.update`
  - `GET /admin/projects/{project}/delete` `admin.projects.delete`(확인 화면), `DELETE /admin/projects/{project}` `admin.projects.destroy`
- `ProjectRequest` 규칙: `title` 필수·최대 150, `slug` 필수·최대 100·정규식·`Rule::unique('projects','slug')->ignore($this->route('project'))`, `type` 필수·`Rule::enum(ProjectType::class)`, `summary` 필수·최대 255, `period`·`role`·`result` 선택·문자열·최대 255, `stack` 선택·문자열·최대 500(쉼표 구분 입력), `body` 선택·문자열·최대 100000, `sort_order` 선택·정수·0~9999, `featured`·`published` 불리언(체크박스).
- `ProjectRequest::projectData(): array` — 검증된 값을 모델 형태로 바꾼다: `stack`은 쉼표로 나눠 다듬고 빈 것을 뺀 목록, 빈 선택 항목은 `''`, `sort_order` 비면 100, 체크박스는 `boolean()`.
- 한국어 오류 문구 예: `제목을 입력해 주세요.`, `주소는 영문 소문자, 숫자, 하이픈(-)만 쓸 수 있습니다.`, `이미 쓰고 있는 주소입니다.`, `종류를 골라 주세요.`, `한 줄 요약을 입력해 주세요.`
- 저장 후 `/admin`으로 가며 `status`: `프로젝트를 등록했습니다.` / `프로젝트를 수정했습니다.` / `프로젝트를 삭제했습니다.`
- 등록 폼의 `published` 기본은 체크됨, `sort_order` 기본 100.
- 목록 각 줄: 순서, 제목, 종류, `비공개`·`대표` 표시, `수정`·`보기`(공개 주소)·`삭제` 링크. 0개면 `아직 등록된 프로젝트가 없습니다.`와 등록 버튼.
- 삭제 확인 화면: 제목과 `이 프로젝트와 올린 이미지를 모두 지웁니다. 되돌릴 수 없습니다.`, `삭제` 버튼(DELETE 폼), `취소` 링크.

- [ ] **Step 1: 실패하는 테스트 쓰기** (`RefreshDatabase`, `actingAs`)

```php
private array $valid = [
    'title' => '새 프로젝트', 'slug' => 'new-project', 'type' => 'freelance', 'summary' => '요약',
    'period' => '2025.10', 'role' => '1인 개발', 'stack' => 'PHP, Laravel ,, MySQL', 'result' => '완료율 18% 상승',
    'body' => "## 문제\n\n본문", 'sort_order' => '3', 'featured' => '1', 'published' => '1',
];

public function test_every_admin_route_requires_login(): void
{
    $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);

    foreach ([
        ['get', '/admin'], ['get', '/admin/projects/create'], ['post', '/admin/projects'],
        ['get', "/admin/projects/{$p->id}/edit"], ['put', "/admin/projects/{$p->id}"],
        ['get', "/admin/projects/{$p->id}/delete"], ['delete', "/admin/projects/{$p->id}"],
    ] as [$method, $url]) {
        $this->{$method}($url, $this->valid)->assertRedirect('/admin/login');
    }
    $this->assertSame(1, Project::count());
    $this->assertSame('A', $p->fresh()->title);
}

public function test_owner_registers_a_project_and_it_appears_on_the_site(): void
{
    $this->actingAs($this->owner)->post('/admin/projects', $this->valid)
        ->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 등록했습니다.');

    $p = Project::where('slug', 'new-project')->firstOrFail();
    $this->assertSame(['PHP', 'Laravel', 'MySQL'], $p->stack);
    $this->assertSame('2025.10', $p->period);
    $this->assertSame(3, $p->sort_order);
    $this->assertTrue($p->featured);

    auth()->logout();
    $this->get('/')->assertSee('새 프로젝트');
    $this->get('/projects/new-project')->assertOk()->assertSee('<h2>문제</h2>', false);
}

public function test_unchecked_boxes_mean_draft_and_not_featured(): void
{
    $data = $this->valid; unset($data['featured'], $data['published']);
    $this->actingAs($this->owner)->post('/admin/projects', $data);

    $p = Project::firstOrFail();
    $this->assertFalse($p->published);
    $this->assertFalse($p->featured);
}

public function test_invalid_input_shows_korean_errors_and_keeps_typed_values(): void
{
    $this->actingAs($this->owner)->from('/admin/projects/create')->followingRedirects()
        ->post('/admin/projects', ['title' => '', 'slug' => 'Bad Slug', 'type' => 'x', 'summary' => '', 'role' => '쓰던 값'])
        ->assertSee('제목을 입력해 주세요.')
        ->assertSee('주소는 영문 소문자, 숫자, 하이픈(-)만 쓸 수 있습니다.')
        ->assertSee('종류를 골라 주세요.')
        ->assertSee('한 줄 요약을 입력해 주세요.')
        ->assertSee('value="쓰던 값"', false);
    $this->assertSame(0, Project::count());
}

public function test_slug_must_be_unique_but_a_project_may_keep_its_own(): void
{
    $other = Project::create(['slug' => 'taken', 'title' => 'T', 'type' => 'company', 'summary' => 's']);
    $mine = Project::create(['slug' => 'mine', 'title' => 'M', 'type' => 'company', 'summary' => 's']);

    $this->actingAs($this->owner)->from("/admin/projects/{$mine->id}/edit")
        ->put("/admin/projects/{$mine->id}", [...$this->valid, 'slug' => 'taken'])
        ->assertSessionHasErrors('slug');

    $this->put("/admin/projects/{$mine->id}", [...$this->valid, 'slug' => 'mine', 'title' => '고친 제목'])
        ->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 수정했습니다.');
    $this->assertSame('고친 제목', $mine->fresh()->title);
}

public function test_edit_form_is_filled_with_current_values(): void
{
    $p = Project::create(['slug' => 'a', 'title' => '원래 제목', 'type' => 'personal', 'summary' => 's', 'stack' => ['PHP', 'MySQL'], 'body' => '본문 원문']);

    $this->actingAs($this->owner)->get("/admin/projects/{$p->id}/edit")->assertOk()
        ->assertSee('value="원래 제목"', false)->assertSee('value="PHP, MySQL"', false)
        ->assertSee('본문 원문')->assertSee('value="personal" selected', false);
}

public function test_index_lists_drafts_with_markers_and_empty_state(): void
{
    $this->actingAs($this->owner)->get('/admin')->assertSee('아직 등록된 프로젝트가 없습니다.');

    Project::create(['slug' => 'd', 'title' => '숨긴 글', 'type' => 'company', 'summary' => 's', 'published' => false, 'featured' => true]);
    $this->get('/admin')->assertSee('숨긴 글')->assertSee('비공개')->assertSee('대표');
}

public function test_delete_asks_first_then_removes(): void
{
    $p = Project::create(['slug' => 'a', 'title' => '지울 글', 'type' => 'company', 'summary' => 's']);

    $this->actingAs($this->owner)->get("/admin/projects/{$p->id}/delete")->assertOk()
        ->assertSee('지울 글')->assertSee('되돌릴 수 없습니다');
    $this->assertSame(1, Project::count());

    $this->delete("/admin/projects/{$p->id}")->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 삭제했습니다.');
    $this->assertSame(0, Project::count());
}

public function test_array_and_oversized_input_is_rejected_not_crashed(): void
{
    $this->actingAs($this->owner)->from('/admin/projects/create')->followingRedirects()
        ->post('/admin/projects', [...$this->valid, 'title' => ['x'], 'stack' => ['a'], 'body' => str_repeat('가', 100001)])
        ->assertOk();
    $this->assertSame(0, Project::count());
}
```

- [ ] **Step 2: 실행** `php artisan test --filter='Admin.ProjectsTest'` → 실패.
- [ ] **Step 3: 구현.** 등록과 수정은 같은 `form.blade.php`를 쓴다. `old()` 값은 문자열일 때만 다시 채운다. 주소 입력 아래에 `사이트 주소: /projects/…` 설명을 둔다. Task 3의 임시 `/admin` 화면을 교체한다.
- [ ] **Step 4: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 5: 눈으로 확인.** 서버를 띄우고 Playwright로 로그인 → 등록 → 수정 → 삭제 확인 화면을 1200px·390px에서 스크린샷으로 확인한다.
- [ ] **Step 6: 커밋** `feat: add project admin screens`

---

### Task 5: 이미지 올리기

**Files:**
- Create: `app/Content/ProjectImages.php`, `app/Http/Controllers/Admin/ProjectImageController.php`
- Modify: `routes/web.php`, `resources/views/admin/projects/form.blade.php`, `app/Http/Controllers/Admin/ProjectController.php`(삭제 시 이미지 정리), `public/css/site.css`
- Test: `tests/Feature/Admin/ImagesTest.php`

**Interfaces:**
- Consumes: `config('portfolio.uploads_path')`, `Project`.
- Produces:

```php
final class ProjectImages {
    public function __construct(private string $root) {}          // config('portfolio.uploads_path')
    /** @return list<array{name: string, url: string}> 이름순 */
    public function for(Project $project): array;
    public function store(Project $project, UploadedFile $file): string;   // 저장된 파일명
    public function delete(Project $project, string $name): bool;          // 없거나 이름이 규칙에 안 맞으면 false
    public function deleteAll(Project $project): void;
}
```

  - 저장 위치 `{root}/projects/{id}/{무작위 20자 소문자·숫자}.{확장자}`. 확장자는 **파일 내용에서 판별한 형식**(`UploadedFile::extension()`)이 `jpg|jpeg|png|webp|gif`일 때만 쓰고, 아니면 예외. 올린 사람이 붙인 파일명은 쓰지 않는다.
  - URL은 `/uploads/projects/{id}/{name}`.
  - `delete()`의 이름 규칙: `^[a-z0-9]{20}\.(jpg|jpeg|png|webp|gif)$`. 맞지 않으면 파일 시스템을 건드리지 않는다.
  - 라우트(`auth` 그룹): `POST /admin/projects/{project}/images` `admin.projects.images.store`, `DELETE /admin/projects/{project}/images/{name}` `admin.projects.images.destroy`.
  - 올리기 검증: `image` 필수·`file`·`mimes:jpg,jpeg,png,webp,gif`·`max:5120`. 문구 `이미지 파일을 골라 주세요.`, `jpg, png, webp, gif 이미지만 올릴 수 있습니다.`, `이미지는 5MB까지 올릴 수 있습니다.`
  - 성공하면 수정 화면으로 돌아가 `status`: `이미지를 올렸습니다. 아래 코드를 본문에 붙여 넣으세요.` / `이미지를 지웠습니다.`
  - 수정 화면 아래 "이미지" 구역: 올리기 폼(`enctype="multipart/form-data"`), 올린 이미지마다 작은 그림, 붙여 넣을 코드 `![설명](/uploads/projects/{id}/{name})`가 담긴 읽기 전용 입력 칸, 삭제 버튼. 등록 화면(아직 id 없음)에는 `먼저 저장한 뒤 이미지를 올릴 수 있습니다.`만 보인다.
  - 프로젝트 삭제 시 `deleteAll()`을 부른다.
- 테스트는 `setUp()`에서 `config(['portfolio.uploads_path' => storage_path('framework/testing/uploads-'.uniqid())])`로 임시 폴더를 쓰고 `tearDown()`에서 지운다.

- [ ] **Step 1: 실패하는 테스트 쓰기** (`RefreshDatabase`)

```php
public function test_guest_cannot_upload_or_delete(): void
{
    $this->post("/admin/projects/{$this->project->id}/images", ['image' => UploadedFile::fake()->image('a.png')])->assertRedirect('/admin/login');
    $this->delete("/admin/projects/{$this->project->id}/images/".str_repeat('a', 20).'.png')->assertRedirect('/admin/login');
    $this->assertDirectoryDoesNotExist(config('portfolio.uploads_path'));
}

public function test_owner_uploads_an_image_and_gets_the_markdown_snippet(): void
{
    $this->actingAs($this->owner)
        ->post("/admin/projects/{$this->project->id}/images", ['image' => UploadedFile::fake()->image('내 화면.PNG', 800, 600)])
        ->assertRedirect("/admin/projects/{$this->project->id}/edit")->assertSessionHas('status');

    $images = app(ProjectImages::class)->for($this->project);
    $this->assertCount(1, $images);
    $this->assertMatchesRegularExpression('/^[a-z0-9]{20}\.png$/', $images[0]['name']);
    $this->assertFileExists(config('portfolio.uploads_path')."/projects/{$this->project->id}/{$images[0]['name']}");

    $this->get("/admin/projects/{$this->project->id}/edit")
        ->assertSee("![설명](/uploads/projects/{$this->project->id}/{$images[0]['name']})", false);
}

public function test_disguised_and_disallowed_files_are_rejected(): void
{
    $php = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;');
    $named = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
    $svg = UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $big = UploadedFile::fake()->image('big.png')->size(5121);

    foreach ([$php, $named, $svg, $big] as $file) {
        $this->actingAs($this->owner)->post("/admin/projects/{$this->project->id}/images", ['image' => $file])->assertSessionHasErrors('image');
    }
    $this->post("/admin/projects/{$this->project->id}/images", [])->assertSessionHasErrors('image');
    $this->assertSame([], app(ProjectImages::class)->for($this->project));
}

public function test_delete_removes_only_the_named_image_of_that_project(): void
{
    $images = app(ProjectImages::class);
    $mine = $images->store($this->project, UploadedFile::fake()->image('a.png'));
    $keep = $images->store($this->project, UploadedFile::fake()->image('b.jpg'));
    $otherProject = Project::create(['slug' => 'other', 'title' => 'O', 'type' => 'company', 'summary' => 's']);
    $theirs = $images->store($otherProject, UploadedFile::fake()->image('c.png'));

    $this->actingAs($this->owner)->delete("/admin/projects/{$this->project->id}/images/{$mine}")
        ->assertRedirect("/admin/projects/{$this->project->id}/edit");
    $this->assertSame([$keep], array_column($images->for($this->project), 'name'));

    $this->delete("/admin/projects/{$this->project->id}/images/{$theirs}")->assertNotFound();
    $this->assertCount(1, $images->for($otherProject));
}

public function test_tampered_file_names_cannot_escape_the_folder(): void
{
    $outside = config('portfolio.uploads_path').'/secret.png';
    File::ensureDirectoryExists(dirname($outside));
    File::put($outside, 'x');

    foreach (['..%2Fsecret.png', '..%2F..%2Fsecret.png', 'secret.png', '%2e%2e%2fsecret.png'] as $name) {
        $this->actingAs($this->owner)->delete("/admin/projects/{$this->project->id}/images/{$name}")->assertNotFound();
    }
    $this->assertFalse(app(ProjectImages::class)->delete($this->project, '../../secret.png'));
    $this->assertFileExists($outside);
}

public function test_deleting_a_project_removes_its_images_and_changing_slug_keeps_them(): void
{
    $images = app(ProjectImages::class);
    $name = $images->store($this->project, UploadedFile::fake()->image('a.png'));

    $this->actingAs($this->owner)->put("/admin/projects/{$this->project->id}", ['title' => 'T', 'slug' => 'renamed', 'type' => 'company', 'summary' => 's', 'published' => '1']);
    $this->assertSame([$name], array_column($images->for($this->project->fresh()), 'name'));

    $this->delete("/admin/projects/{$this->project->id}");
    $this->assertDirectoryDoesNotExist(config('portfolio.uploads_path')."/projects/{$this->project->id}");
}

public function test_create_screen_explains_images_come_after_saving(): void
{
    $this->actingAs($this->owner)->get('/admin/projects/create')->assertSee('먼저 저장한 뒤 이미지를 올릴 수 있습니다.');
}
```

- [ ] **Step 2: 실행** `php artisan test --filter=ImagesTest` → 실패.
- [ ] **Step 3: 구현.** `ProjectImages`를 서비스 프로바이더에서 `bind`로 등록한다(테스트가 경로 설정을 바꾸므로).
- [ ] **Step 4: 실행** `php artisan test` → 전부 통과.
- [ ] **Step 5: 실제 확인.** 서버에서 Playwright로 실제 PNG 파일을 올리고, 화면에 뜬 코드를 본문에 넣어 저장한 뒤 공개 상세 페이지에서 이미지가 실제로 표시되는지(`naturalWidth > 0`) 확인한다.
- [ ] **Step 6: 커밋** `feat: add project image uploads`

---

### Task 6: MySQL 검증, README, 마무리

**Files:**
- Modify: `README.md`
- Create: `public/uploads/.gitignore` 불필요(루트 `.gitignore`로 처리). 점검에서 나온 수정 사항.

- [ ] **Step 1: MariaDB에서 실제로 돌려 본다.** 이 환경의 `mariadbd`를 띄우고 `portfolio` DB를 만든 뒤 `.env`를 MySQL 설정으로 두고 `php artisan migrate` → `portfolio:import-projects` → `portfolio:create-admin` → 서버 실행 → Playwright로 로그인, 한글 제목 프로젝트 등록(이모지 포함 본문), 수정, 이미지 올리기, 삭제까지 한 번에 확인한다. `php artisan migrate:fresh`가 다시 도는지도 본다.
- [ ] **Step 2: 테스트 묶음을 MariaDB에서도 한 번 돌린다.** `DB_CONNECTION=mysql DB_DATABASE=portfolio_test php artisan test` → 전부 통과(실패하면 SQLite와 MySQL의 차이이므로 원인을 고친다).
- [ ] **Step 3: README를 고친다.** ① "필요한 것"에 MySQL/MariaDB와 `pdo_mysql` 확장 추가 ② 설치 순서에 XAMPP에서 MySQL 켜기, phpMyAdmin에서 `portfolio` DB 만들기(`utf8mb4_unicode_ci`), `.env`의 `DB_*`, `php artisan migrate`, `php artisan portfolio:create-admin`, (기존 글이 있으면) `php artisan portfolio:import-projects` ③ "프로젝트 추가하기"를 관리 화면 기준으로 다시 쓰기: `/admin/login` 주소, 항목 설명 표, 비공개 미리보기, 이미지 올리고 본문에 붙여 넣는 법 ④ 비밀번호를 잊었을 때(같은 명령 다시 실행) ⑤ 5MB 이미지를 올리려면 `php.ini`의 `upload_max_filesize`·`post_max_size` 올리기 ⑥ 백업과 서버로 옮기기: phpMyAdmin 내보내기 또는 `mysqldump`, `public/uploads/` 복사 ⑦ 테스트에는 `pdo_sqlite`·`sqlite3` 확장 필요 ⑧ 로그인은 HTTPS에서만 안전하다는 점 ⑨ 마크다운 파일은 이제 가져오기 원본일 뿐 사이트가 직접 읽지 않는다는 점.
- [ ] **Step 4: 전체 점검.** `php artisan test` 전부 통과. 8.4 전용 문법 검색. 공개 페이지 5개와 관리 화면 4개를 1200px·390px 스크린샷으로 훑는다. 키보드만으로 로그인과 등록이 되는지 확인.
- [ ] **Step 5: 커밋·푸시** `docs: document database setup and admin screens`
