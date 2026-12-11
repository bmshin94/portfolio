# 포트폴리오

PHP 풀스택 웹개발자의 포트폴리오 사이트입니다. Laravel 13으로 만들었습니다.
프로젝트 글은 로그인한 뒤 관리 화면(`/admin`)에서 쓰고 MySQL에 저장합니다.
소개와 경력은 YAML 파일 하나(`content/site.yaml`)로 관리합니다.

## 필요한 것

- PHP 8.3 이상 (8.4 이상 권장)
- PHP 확장: `openssl`, `mbstring`, `curl`, `fileinfo`, `zip`, `pdo_mysql`
- MySQL 또는 MariaDB (윈도우에서는 XAMPP에 들어 있는 것을 쓰면 됩니다)
- [Composer](https://getcomposer.org/)

> XAMPP의 PHP를 쓰지 않는다면, `php.ini`에서 `;extension=pdo_mysql` 앞의 `;`를 지워 확장을 켜 주세요.
> `php -m` 을 실행했을 때 목록에 `pdo_mysql`이 보이면 된 것입니다.

Node.js는 필요 없습니다. CSS는 `public/css/site.css`, 관리 화면의 자바스크립트(첨부 사진 미리보기)는 `public/js/admin.js` 한 파일이고 빌드 과정이 없습니다.

## 설치와 실행 (윈도우)

### 1. 데이터베이스 준비 (처음 한 번)

1. XAMPP 제어판(XAMPP Control Panel)에서 **MySQL** 옆의 `Start`를 누릅니다.
2. 같은 화면에서 MySQL 옆의 `Admin`을 누르면 phpMyAdmin이 열립니다.
3. 왼쪽 위 `새로운`(New)을 누르고 데이터베이스 이름에 `portfolio`,
   정렬 방식(Collation)에 `utf8mb4_unicode_ci`를 고른 뒤 `만들기`를 누릅니다.

### 2. 사이트 설치 (처음 한 번)

PowerShell에서 프로젝트 폴더로 이동한 뒤 순서대로 실행합니다.

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan portfolio:create-admin
```

- `.env`의 DB 설정은 XAMPP 기본값(주소 `127.0.0.1`, 사용자 `root`, 비밀번호 없음, DB 이름 `portfolio`)에
  맞춰 두었습니다. MySQL 비밀번호를 정해 두었다면 `.env`의 `DB_PASSWORD=` 뒤에 적어 주세요.

  ```dotenv
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=portfolio
  DB_USERNAME=root
  DB_PASSWORD=
  ```

- `php artisan migrate`는 데이터베이스에 표를 만듭니다. `git pull`로 새 버전을 받은 뒤에도 한 번 실행하세요. 새로 생긴 표만 더합니다.
- `php artisan portfolio:create-admin`은 관리 화면에 로그인할 이메일과 비밀번호(8자 이상)를 물어봅니다.
- 예전처럼 `content/projects/`에 마크다운 글이 있다면 한 번 가져옵니다. (아래 "예전 마크다운 글 가져오기")

  ```powershell
  php artisan portfolio:import-projects
  ```

### 3. 실행

```powershell
php artisan serve
```

브라우저에서 <http://127.0.0.1:8000> 을 엽니다. 끌 때는 터미널에서 `Ctrl + C`.
XAMPP의 MySQL이 켜져 있어야 합니다.

macOS나 리눅스에서는 `copy` 대신 `cp`를 쓰면 됩니다.

## 프로젝트 추가하기 (관리 화면)

1. <http://127.0.0.1:8000/admin/login> 에서 로그인합니다. 공개 메뉴에는 관리 화면 링크가 없으니 주소를 직접 입력하세요.
   (`로그인 유지`를 체크하면 브라우저를 닫아도 로그인이 유지됩니다.)
2. `새 프로젝트 등록`을 누르고 항목을 채운 뒤 `등록`을 누릅니다.
3. 목록에서 `수정`, `보기`(공개 페이지), `삭제`를 할 수 있습니다. 삭제는 확인 화면을 한 번 더 거칩니다.

| 항목 | 필수 | 설명 |
|---|---|---|
| 제목 | ✅ | 프로젝트 제목 |
| 주소 | ✅ | 공개 페이지 주소. `shop-renewal` → `/projects/shop-renewal`. 영문 소문자, 숫자, 하이픈(`-`)만, 다른 프로젝트와 겹치면 안 됩니다 |
| 종류 | ✅ | 회사 / 외주 / 개인 |
| 한 줄 요약 | ✅ | 카드와 상세 페이지 위에 나오는 한 줄 |
| 기간 | | 예: `2025.03 – 2025.05` |
| 역할 | | 맡은 역할 |
| 사용 기술 | | 쉼표로 구분해 입력. 예: `PHP, Laravel, MySQL` |
| 성과 | | 카드 아래와 상세 페이지에 강조되는 성과 한 줄 |
| 본문 | | 마크다운으로 씁니다 (아래 예시) |
| 순서 | | 숫자가 작을수록 앞에 나옵니다. 기본값 `100` |
| 공개 | | 체크를 풀면 방문자에게 보이지 않습니다(작성 중인 글 보관용) |
| 대표 프로젝트 | | 체크하면 첫 화면의 대표 프로젝트에 나옵니다 |

본문 예시:

```markdown
## 문제

어떤 상황이었고 무엇이 문제였는지 적습니다.

## 내가 한 일

- 한 일을 적습니다.

## 결과

- 결과를 숫자와 함께 적습니다.
```

### 비공개 글 미리보기

`공개`를 체크하지 않은 글도 로그인한 상태에서는 목록의 `보기`로 공개 페이지 모양 그대로 볼 수 있습니다.
화면 위에 "비공개 글 미리보기" 표시가 나오고, 로그인하지 않은 방문자에게는 "찾을 수 없는 페이지"로 보입니다.

### 사진 첨부 (게시판처럼)

새 프로젝트나 `수정` 화면의 본문 아래 **첨부 이미지** 칸에서 사진을 고르고 `등록`/`저장`을 누르면 함께 올라갑니다.
jpg, png, webp, gif만 올릴 수 있고, 한 장에 5MB, 한 번에 10장, 프로젝트 하나에 30장까지입니다.
사진을 고르면 저장하기 전에 칸 아래에 미리보기가 나옵니다.

- **설명**: `수정` 화면에서 사진마다 설명을 적을 수 있습니다. 화면 읽기 프로그램이 읽어 주는 글이니, 무슨 화면인지 짧게 적어 주세요.
  비워 두면 "프로젝트 제목 이미지 1"처럼 나옵니다.
- **삭제**: `수정` 화면에서 지울 사진의 `삭제`를 체크하고 저장합니다.
- **입력 오류가 났을 때**: 다른 칸에 오류가 나서 화면이 돌아오면, 고른 사진은 브라우저가 다시 채워 주지 못합니다.
  "사진은 다시 골라 주세요" 안내가 나오면 사진을 다시 고른 뒤 저장하세요.
- **공개 페이지**: 첨부한 사진은 프로젝트 페이지의 본문 아래에 모여서 나오고, 누르면 원본이 새 탭에서 열립니다.
- 프로젝트를 삭제하면 그 프로젝트의 사진도 함께 지워집니다.
  사진 폴더를 지우지 못하면(예: 윈도우에서 사진 파일이 다른 프로그램에 열려 있을 때) 프로젝트도 지우지 않고
  안내를 보여 줍니다. 그 프로그램을 닫고 다시 삭제하세요.

사진 파일은 `public/uploads/projects/{프로젝트 번호}/`에 저장됩니다. 주소(slug)를 바꿔도 사진 주소는 그대로입니다.
본문 안 원하는 자리에 그림을 넣고 싶으면 마크다운 `![설명](이미지 주소)`를 직접 써도 됩니다.

> 전에 쓰던 "본문 칸에 끌어다 놓기" 방식은 없어졌습니다. 그때 생긴 `public/uploads/tmp/` 폴더는 지워도 됩니다.
> 그 방식으로 본문에 넣은 이미지는 주소가 그대로라 계속 보입니다.

> **사진이 안 올라갈 때:** PHP의 기본 업로드 한도는 한 장 2MB, 한 번에 8MB입니다.
> 여러 장을 한 번에 보내므로 `php.ini`(XAMPP는 `C:\xampp\php\php.ini`)에서 아래 값을 바꾸고 `php artisan serve`를 다시 실행하세요.
>
> ```ini
> upload_max_filesize = 6M
> post_max_size = 60M
> max_file_uploads = 20
> ```
>
> 이 값보다 크게 보내면 "파일이 너무 큽니다" 화면이나 "서버의 업로드 한도" 안내가 나옵니다.

### 비밀번호를 잊었을 때

같은 이메일로 계정 만들기 명령을 다시 실행하면 비밀번호가 바뀝니다.

```powershell
php artisan portfolio:create-admin
```

같은 이메일과 IP에서 1분에 5번 넘게 틀리면 잠시 로그인이 막힙니다. 1분 뒤 다시 시도하세요.

## 예전 마크다운 글 가져오기

예전에는 `content/projects/*.md` 파일이 곧 프로젝트 글이었습니다. 이제 사이트는 이 폴더를 직접 읽지 않고
데이터베이스만 읽습니다. 마크다운 파일은 가져오기용 원본으로만 남겨 둡니다(지우지 않아도 됩니다).

```powershell
php artisan portfolio:import-projects
```

- 머리말(`title`, `type`, `summary`, `period`, `role`, `stack`, `result`, `featured`, `order`, `published`)과
  본문을 그대로 옮깁니다. 파일명이 주소가 됩니다. `published: false`인 글은 비공개 글로 들어갑니다.
- 같은 주소가 이미 있으면 건너뜁니다. 여러 번 실행해도 안전하고, 관리 화면에서 고친 내용을 덮어쓰지 않습니다.
- 마지막 줄에 `가져옴 N개, 이미 있어 건너뜀 N개, 형식 오류 N개`가 나오고, 형식이 틀린 파일은 이름과 이유를 알려 줍니다.
- 관리 화면과 같은 글자 수 제한을 지킵니다: 제목 150자, 요약·기간·역할·성과 255자, 사용 기술 500자(쉼표로 이은 길이),
  본문 100,000자. 넘는 파일은 가져오지 않고 형식 오류로 알려 주니, 파일을 줄인 뒤 다시 실행하세요.
- 저장 중 데이터베이스 오류가 난 파일은 `저장 실패`로 따로 알려 주고, 나머지 파일은 계속 가져옵니다.
- 다른 폴더에서 가져오려면 `php artisan portfolio:import-projects --path=폴더경로`.

## 소개와 경력 고치기

`content/site.yaml` 파일 하나만 고치면 모든 화면에 반영됩니다.

| 항목 | 쓰이는 곳 |
|---|---|
| `name` | 왼쪽 위 로고, 브라우저 탭 제목, 하단 |
| `title` | 직함. 브라우저 탭 제목 |
| `headline` | 첫 화면의 큰 문장. `*별표*`로 감싼 부분은 초록색으로 강조됩니다 |
| `intro` | 첫 화면 소개 문장, 검색 결과 설명 |
| `about` | 경력 페이지 맨 위의 소개 문단 |
| `skills` | 첫 화면과 경력 페이지의 기술 태그 |
| `email`, `github` | 하단의 연락처 링크 |
| `privacy_notice` | 문의 폼 아래의 개인정보 안내 |
| `career` | 경력 페이지의 연표. 위에 적은 것이 먼저 나옵니다 |

처음 들어 있는 내용은 전부 예시입니다. 자신의 내용으로 바꿔 주세요.

## 문의 메일 받기

처음에는 메일을 실제로 보내지 않고 `storage/logs/laravel.log`에 기록합니다.
메일 서버가 준비되면 `.env`의 아래 값만 바꾸면 됩니다. 코드는 고치지 않습니다.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=메일 서버 주소
MAIL_PORT=587
MAIL_USERNAME=계정
MAIL_PASSWORD=비밀번호
MAIL_FROM_ADDRESS="보내는 주소"
CONTACT_TO_ADDRESS=문의를 받을 내 메일 주소
```

같은 사람이 1분에 5번 넘게 보내면 잠시 막힙니다.

## 색과 글꼴 바꾸기

`public/css/site.css` 맨 위의 `:root` 안에 색과 글꼴 변수가 모여 있습니다.
포인트 색을 바꾸려면 `--accent` 값만 고치면 됩니다.

## 백업과 서버로 옮기기

백업할 것은 두 가지입니다.

1. **데이터베이스**: phpMyAdmin에서 `portfolio`를 고르고 `내보내기`(Export) → `실행`. 또는
   ```powershell
   C:\xampp\mysql\bin\mysqldump -u root --default-character-set=utf8mb4 --result-file=portfolio.sql portfolio
   ```
2. **올린 이미지 폴더**: `public/uploads/` 폴더 전체를 복사합니다. (git에는 올라가지 않습니다)

노트북에서 쓴 글을 웹서버로 옮길 때도 같습니다.

1. 서버에 사이트 파일을 올리고 `.env`의 `DB_*`를 서버 값으로 바꿉니다.
2. 서버에 **빈** 데이터베이스를 만들고, 서버의 phpMyAdmin `가져오기`(Import)로 `portfolio.sql`을 넣습니다.
   이때 서버에서는 `php artisan migrate`와 `portfolio:create-admin`을 실행하지 않습니다.
   표와 계정이 이미 `portfolio.sql` 안에 들어 있기 때문입니다.
   (먼저 실행했다면 "Table already exists" 오류가 납니다. 내보낼 때 `DROP TABLE 추가` 옵션을 켜거나,
   위의 `mysqldump` 명령으로 만든 파일을 쓰면 그대로 덮어씁니다.)
3. `public/uploads/` 폴더를 서버의 같은 자리에 복사합니다.

프로젝트 번호가 그대로 옮겨지므로 사진 주소가 깨지지 않습니다.

> 로그인 비밀번호는 HTTPS(주소가 `https://`로 시작)인 서버에서만 안전하게 전달됩니다.
> 웹서버에 올릴 때는 꼭 HTTPS를 켜 주세요. 배포 절차는 서버를 정한 뒤 따로 정리합니다.

## 테스트

```powershell
php artisan test
```

테스트는 MySQL이 아니라 메모리 안의 SQLite를 씁니다. 그래서 PHP 확장 `pdo_sqlite`와 `sqlite3`이 켜져 있어야 합니다.
(`php.ini`에서 `;extension=pdo_sqlite`, `;extension=sqlite3` 앞의 `;`를 지웁니다. XAMPP는 보통 켜져 있습니다.)
테스트는 실제 `portfolio` 데이터베이스를 건드리지 않습니다.

## 폴더 구조

```
content/projects/   예전 마크다운 프로젝트 글 (가져오기 원본)
content/site.yaml   소개, 기술, 경력
public/css/site.css 스타일
public/js/admin.js  관리 화면 첨부 사진 미리보기
public/uploads/     관리 화면에서 올린 이미지 (git에 올리지 않음, 백업 대상)
resources/views/    화면 템플릿 (Blade). 관리 화면은 admin/
app/Models/         프로젝트와 계정 (데이터베이스)
app/Content/        마크다운 변환, 가져오기, 이미지 저장, site.yaml 읽기
app/Console/        portfolio:create-admin, portfolio:import-projects 명령
app/Http/           컨트롤러와 폼 검증 (관리 화면은 Admin/)
database/           데이터베이스 표 정의 (마이그레이션)
tests/              자동 테스트
docs/               설계 문서와 디자인 시안
```

## 나중에 할 일

- 이력서 PDF 다운로드 버튼
- 웹서버 배포
