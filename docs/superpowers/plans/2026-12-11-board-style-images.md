# 게시판식 첨부 이미지 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 프로젝트 폼에 "첨부 이미지" 칸을 둔다. 저장 버튼으로 사진을 함께 올리고, 수정 화면에서 설명을 고치거나 사진을 지우며, 공개 페이지 본문 아래에 갤러리로 보여 준다. 본문 칸 끌어다 놓기는 없앤다.

**Architecture:** 첨부 이미지 목록은 `project_images` 테이블(`ProjectImage` 모델)에 저장하고, 파일은 지금처럼 `public/uploads/projects/{id}/`에 둔다. 파일을 다루는 일은 `App\Content\ProjectImages`가 계속 맡지만 임시 폴더 기능은 없앤다. 행과 파일을 맞춰 붙이고 떼는 일은 새 `App\Content\ProjectAttachments`가 맡는다. 관리 컨트롤러의 store와 update가 이 클래스를 부른다.

**Tech Stack:** Laravel 13, PHP 8.3, Blade, 빌드 없는 바닐라 JS, MySQL/MariaDB (테스트는 메모리 SQLite)

**Spec:** `docs/superpowers/specs/2026-12-11-board-style-images-design.md`

## Global Constraints

- PHP 8.3에서 동작해야 한다. 8.4 전용 문법은 쓰지 않는다. 윈도우와 리눅스 양쪽에서 동작해야 한다 (경로는 `DIRECTORY_SEPARATOR`).
- Node 빌드는 없다. JS는 저장 전 미리보기에만 쓰고, JS 없이도 업로드가 된다.
- 화면 문구는 쉬운 한국어로 쓴다.
- storage:link는 쓰지 않는다. 파일은 `public/uploads/projects/{id}/`에 둔다.
- 한도: 한 번에 10장, 장당 5MB(5120KB), 프로젝트당 30장, 설명 150자. 형식은 jpg, png, webp, gif이고 파일 내용(`detectExtension`)으로 판별한다.
- 테스트는 메모리 SQLite에서 돌리고, MariaDB에서도 한 번 돌린다.

## Review Focus

- **다른 칸 검증 실패:** 파일은 다시 채워지지 않는다. "사진은 다시 골라 주세요" 안내가 보이고, 사진 행이나 파일이 남지 않아야 한다 (Task 2 테스트).
- **다른 프로젝트 사진 id:** `remove_images[]`나 `image_alt[id]`에 다른 프로젝트의 사진 id가 오면 무시한다 (Task 2 테스트).
- **30장 한도:** 남은 장수를 넘으면 오류를 내고 아무것도 저장하지 않는다. 같은 저장에서 지우는 장수는 빼고 센다 (Task 2 테스트).
- **파일 삭제 실패:** 지우려는 사진의 파일이 이미 없으면 행만 지운다. 파일이 남아 있으면 행은 남긴다 (Task 1 테스트).
- **공개 페이지:** 비공개 프로젝트의 사진 파일은 주소로 열 수는 있지만, 목록이나 갤러리 어디에도 나오지 않는다. 사진이 없는 프로젝트에는 갤러리 영역 자체가 없다 (Task 3 테스트).

---

### Task 1: 데이터와 파일 처리

**Files:**
- Create: `database/migrations/2026_12_11_000001_create_project_images_table.php`
- Create: `app/Models/ProjectImage.php`
- Create: `app/Content/ProjectAttachments.php`
- Modify: `app/Models/Project.php` (`images()` 관계)
- Modify: `app/Content/ProjectImages.php` (임시 폴더와 `for()` 제거)
- Test: `tests/Unit/ProjectAttachmentsTest.php` (Feature 기반 TestCase와 RefreshDatabase 사용)

**Interfaces:**
- Produces:
  - `ProjectImage`: fillable `filename, alt, sort_order`. `url(): string`은 `/uploads/projects/{project_id}/{filename}`을 돌려준다. `project(): BelongsTo`.
  - `Project::images(): HasMany`는 `sort_order`, `id` 순서로 정렬한다.
  - `ProjectImages`: `detectExtension(UploadedFile): ?string`(static), `store(Project, UploadedFile): string`(파일명), `delete(Project, string $name): bool`, `deleteAll(Project): bool`, `url(Project, string): string`.
    - 삭제하는 것: `for`, `storeTemporary`, `adoptTemporary`, `cleanTemporary`, `isUploadKey`, `newUploadKey`, `KEY_PATTERN`, 임시 폴더 private 메서드.
    - 바꾸는 것: `delete()`는 파일이 이미 없어도 true를 돌려준다. 이름 규칙에 맞지 않거나 파일을 지우지 못했을 때만 false.
  - `ProjectAttachments` (constructor로 `ProjectImages`를 받음):
    - `add(Project, list<UploadedFile>): void`: 저장하다 실패하면 이번에 저장한 파일과 행을 되돌리고 예외를 다시 던진다.
    - `updateAlts(Project, array<int|string, mixed> $alts): void`: 이 프로젝트 사진만 바꾸고, 글자가 아닌 값은 무시하며, 앞뒤 공백을 지운다.
    - `remove(Project, list<int|string> $ids): void`: 이 프로젝트 사진만 지운다. 파일을 지우지 못하면 행은 남긴다.
    - `const MAX_PER_PROJECT = 30`.

- [ ] **Step 1: 실패하는 테스트 작성**

`ProjectAttachmentsTest`를 만든다. setUp에서 uploads_path를 임시 폴더로 잡고, tearDown에서 지운다.

- `test_add_saves_files_and_rows_in_order`
  - 두 PNG를 넣으면 행 2개가 생긴다.
  - `sort_order`가 1, 2이고, `alt`는 ''이다.
  - 파일이 `{uploads}/projects/{id}/{filename}`에 있다.
  - filename이 `/^[a-z0-9]{20}\.png$/`에 맞는다.
  - 기존 사진이 있으면 sort_order가 그 최대값 + 1부터 이어진다.
- `test_images_relation_is_ordered`
  - sort_order를 3, 1로 만들면 `images()->pluck('sort_order')`가 [1, 3]이다.
- `test_update_alts_only_touches_this_projects_images`
  - 다른 프로젝트 사진 id와 배열 값을 넣는다. 이 프로젝트 사진은 `'  메인 화면 '` → `'메인 화면'`이 된다.
  - 다른 프로젝트 사진의 alt는 그대로 남는다.
- `test_remove_deletes_file_and_row_and_ignores_foreign_ids`
  - 다른 프로젝트 사진은 그대로 남는다.
  - 이미 파일이 사라진 사진은 행만 지워진다.
- `test_url` → `/uploads/projects/{id}/{filename}`

- [ ] **Step 2: 실행해서 실패 확인**

Run: `php artisan test --filter=ProjectAttachmentsTest > /tmp/claude-0/s/792685793301/scratchpad/t.txt 2>&1; tail -20 /tmp/claude-0/s/792685793301/scratchpad/t.txt`
Expected: FAIL (클래스 없음)

- [ ] **Step 3: 구현**

- 마이그레이션 `project_images` 컬럼:
  - `id`
  - `foreignId('project_id')->constrained()->cascadeOnDelete()`
  - `string('filename', 40)`
  - `string('alt', 150)->default('')`
  - `integer('sort_order')->default(0)`
  - `timestamps`
- `ProjectImages`에서 위 메서드를 지운다.
- `ProjectAttachments::add`:
  - 저장한 파일명을 모아 둔다.
  - try 안에서 `store` 후 `$project->images()->create(...)`.
  - catch에서 모아 둔 파일과 행을 지우고 다시 던진다.
- 기존 `ImagesTest`와 `DragDropUploadTest`는 Task 2에서 지운다. 이 Task에서는 컴파일 오류가 나는 테스트만 같이 지운다.

- [ ] **Step 4: 실행해서 통과 확인**

Run: 위 명령에 `--filter=ProjectAttachmentsTest`를 붙여 실행한다.
Expected: PASS

- [ ] **Step 5: 커밋** `feat: 첨부 이미지 테이블과 저장 처리`

### Task 2: 관리 폼의 첨부 이미지 칸

**Files:**
- Modify: `app/Http/Requests/Admin/ProjectRequest.php`
- Modify: `app/Http/Controllers/Admin/ProjectController.php`
- Modify: `resources/views/admin/projects/form.blade.php`
- Modify: `public/js/admin.js` (업로드 코드를 모두 미리보기로 교체)
- Modify: `public/css/site.css`
- Modify: `routes/web.php` (업로드 라우트 3개 삭제)
- Delete: `app/Http/Controllers/Admin/ProjectImageController.php`, `app/Http/Requests/Admin/ImageUploadRequest.php`, `resources/views/admin/projects/_image-item.blade.php`, `tests/Feature/Admin/ImagesTest.php`, `tests/Feature/Admin/DragDropUploadTest.php`
- Test: `tests/Feature/Admin/ProjectImagesTest.php`

**Interfaces:**
- Consumes: Task 1의 `ProjectAttachments`, `Project::images()`, `ProjectImage::url()`
- Produces:
  - 폼 필드: `images[]` (file, multiple), `image_alt[{id}]`, `remove_images[]`.
  - `ProjectRequest::newImages(): list<UploadedFile>`, `imageAlts(): array`, `removedImageIds(): list<int>`.

검증 규칙 (`ProjectRequest`):
- `images`: `['nullable', 'array', 'max:10']`
- `images.*`: `['bail', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif', 내용 판별 클로저]`
- `image_alt`: `['nullable', 'array']`
- `image_alt.*`: `['nullable', 'string', 'max:150']`
- `remove_images`: `['nullable', 'array']`
- `remove_images.*`: `['integer']`
- 30장 한도는 `after()` 검증에서 센다: 현재 장수 − 지울 장수(이 프로젝트 것만) + 새 장수 > 30이면 `images` 오류.

오류 문구 (정확히):
- `images.max`: `사진은 한 번에 10장까지 올릴 수 있습니다.`
- `images.*.mimes` / 내용 판별: `jpg, png, webp, gif 이미지만 올릴 수 있습니다.`
- `images.*.max`: `사진은 한 장에 5MB까지 올릴 수 있습니다.`
- `images.*.uploaded`: `사진을 올리지 못했습니다. 서버의 업로드 한도(php.ini)를 넘었을 수 있습니다. README를 참고해 주세요.`
- 30장 한도: `사진은 프로젝트 하나에 30장까지 둘 수 있습니다. (지금 N장)`
- `image_alt.*`: `사진 설명은 150자까지 쓸 수 있습니다.`
- 다시 고르기 안내 (사진을 골랐는데 검증 오류로 돌아왔을 때 첨부 칸 위에 표시): `사진은 다시 골라 주세요. (오류가 나면 고른 파일이 지워집니다)`
  - 판별 방법: 컨트롤러가 아니라 FormRequest의 `failedValidation` 전에 `session()->flash('images_reselect', true)`. 고른 파일이 있을 때만 남긴다.

컨트롤러 순서:
- **store:** `Project::create` → `add(newImages)` → 목록으로 redirect. `add`가 예외를 던지면 방금 만든 프로젝트를 지우고 폼으로 돌아가 `images` 오류 `사진을 저장하지 못했습니다. 다시 시도해 주세요.`를 보여 준다.
- **update:** `update(projectData)` → `remove(removedImageIds)` → `updateAlts(imageAlts)` → `add(newImages)`. 예외가 나면 edit으로 돌아가 같은 오류를 보여 준다.
- **edit:** `$project->load('images')`

폼 (`enctype="multipart/form-data"`, 본문 칸 아래 "첨부 이미지" 필드):
- **본문 도움말:** 끌어다 놓기 문장과 `data-upload-url`, `upload_key`, 업로드 상태 `<p>`를 지운다. 마크다운 안내는 남긴다.
- **파일 입력:** `<input type="file" id="images" name="images[]" multiple accept=...>`
  - 도움말: `jpg, png, webp, gif · 한 장에 5MB, 한 번에 10장까지 · 저장하면 함께 올라갑니다.`
  - `@error('images')`와 `images.*` 오류를 표시한다 (첫 오류 하나).
- **미리보기:** `<ul class="attach-preview" data-attach-preview hidden>`. JS가 고른 파일의 썸네일과 이름을 채운다.
- **수정 화면, 사진이 있을 때:** `<ul class="attach-list">`에 사진마다 다음을 둔다.
  - 썸네일 `<img alt="">`
  - 설명 입력 `name="image_alt[{id}]"` (label "사진 N 설명", 검증 실패 시 old 값)
  - `<label class="check"><input type="checkbox" name="remove_images[]" value="{id}"> 삭제</label>`
- **수정 화면, 사진이 없을 때:** `아직 첨부한 사진이 없습니다.`
- **아래쪽 "이미지" 섹션:** 통째로 지운다.
- **`$fromThisForm`:** `session()->hasOldInput()`으로 되돌린다. image 오류를 예외로 둘 필요가 없어졌다.

`admin.js`:
- `#images`의 change에서 `[data-attach-preview]`를 비운다.
- 파일마다 `<li><img src=objectURL alt=""><span>파일명</span></li>`를 넣는다. 고른 파일이 없으면 hidden.
- 이전 objectURL은 `URL.revokeObjectURL`로 정리한다.

- [ ] **Step 1: 실패하는 테스트 작성** (`ProjectImagesTest`, setUp은 기존 ImagesTest와 같음)

- `test_create_form_has_attachment_field_and_no_drag_drop`
  - `name="images[]"`, `multiple`, `enctype="multipart/form-data"`가 보인다.
  - `data-upload-url`과 `upload_key`는 보이지 않는다.
- `test_store_with_two_images_saves_them`
  - POST `/admin/projects`에 프로젝트 값과 `images => [png, png]`를 보낸다.
  - 행 2개와 파일 2개가 생긴다.
- `test_update_adds_renames_and_removes`
  - 사진 2장이 있는 프로젝트로 시작한다.
  - PUT에 `image_alt[a]='첫 화면'`, `remove_images=[b]`, `images=[png]`를 보낸다.
  - 결과: a의 alt가 '첫 화면'이 되고, b의 행과 파일이 없고, 새 사진 sort_order는 3이다.
- `test_foreign_image_ids_are_ignored`
  - 다른 프로젝트 사진 id를 remove_images와 image_alt에 넣어도 그대로 남는다.
- `test_disguised_svg_big_and_too_many_files_are_rejected`
  - shell.jpg(PHP 내용), a.svg, 5121KB, 11장을 보내면 각각 `images.*` 또는 `images` 오류가 난다.
  - 행과 파일은 0개다.
- `test_project_limit_counts_removed_images`
  - 사진이 30장인 프로젝트를 만든다 (행은 직접 create하고 파일은 없어도 됨).
  - 1장을 올리면 오류가 나고 문구에 `(지금 30장)`이 있다.
  - 1장을 지우면서 1장을 올리면 성공한다.
- `test_validation_error_elsewhere_asks_to_reselect_and_saves_nothing`
  - title을 비우고 images를 1장 보낸다.
  - redirect를 따라가면 `사진은 다시 골라 주세요`가 보이고, 사진 행은 0개다.
- `test_edit_lists_images_with_alt_and_delete_checkbox`
  - `name="image_alt[{id}]"`, `value="첫 화면"`, `name="remove_images[]"`가 보인다.
- `test_old_upload_routes_are_gone`
  - POST `/admin/uploads`가 404다 (actingAs).
- `test_guest_cannot_post_images`
  - 로그인하지 않으면 POST `/admin/projects`가 `/admin/login`으로 redirect된다.

- [ ] **Step 2: 실행해서 실패 확인**

Run: `--filter=ProjectImagesTest`
Expected: FAIL

- [ ] **Step 3: 구현** (위 규칙대로. 옛 파일과 테스트를 지우고, CSS를 추가한다: `.attach-preview`, `.attach-list`, `.attach-item` 썸네일 96×72와 모바일 줄바꿈, 이전 `.images`, `.image-item`, `.upload-status`, `.is-dragover` 규칙 제거)

- [ ] **Step 4: 전체 테스트 통과 확인**

Run: `php artisan test`
Expected: 모두 PASS. 기존 `Admin/ProjectsTest`의 project 폼 테스트도 통과해야 한다.

- [ ] **Step 5: 커밋** `feat: 프로젝트 폼에 게시판식 첨부 이미지 칸`

### Task 3: 공개 갤러리, 문서, 실제 확인

**Files:**
- Modify: `app/Http/Controllers/ProjectController.php` (show에서 `images` eager load)
- Modify: `resources/views/projects/show.blade.php`
- Modify: `public/css/site.css`
- Modify: `README.md`, `docs/superpowers/specs/2026-12-10-admin-projects-design.md` (10절 아래에 "11. 변경: 게시판식 첨부 이미지로 대체, 자세한 내용은 2026-12-11 문서" 한 단락)
- Test: `tests/Feature/ProjectsTest.php`

**Interfaces:**
- Consumes: `Project::images()`, `ProjectImage::url()`, `alt`

갤러리 마크업:
- 본문 `.prose` 다음에 `@if ($project->images->isNotEmpty())`로 감싼다.
- `<section class="gallery" aria-label="프로젝트 사진">`
  - `<ul>` 항목마다 `<a href="{url}" target="_blank" rel="noopener"><img src="{url}" alt="{alt 또는 '{제목} 이미지 N'}" loading="lazy"></a>`
- CSS:
  - `.gallery ul`: grid 3열, 640px 이하에서 2열, gap 12px
  - `img`: `aspect-ratio: 4/3; object-fit: cover; width: 100%`, border, radius

- [ ] **Step 1: 실패하는 테스트**
  - `test_project_page_shows_gallery_with_alt_fallback`
    - 사진 2장 중 하나는 alt '메인', 하나는 ''이다.
    - `alt="메인"`, `alt="{제목} 이미지 2"`, `class="gallery"`, url이 보인다.
  - `test_project_without_images_has_no_gallery`
    - `class="gallery"`가 보이지 않는다.
- [ ] **Step 2: 실패 확인**
- [ ] **Step 3: 구현**
- [ ] **Step 4: 전체 테스트 PASS 확인** (SQLite). 이어서 MariaDB에서 `DB_CONNECTION=mysql DB_DATABASE=portfolio_test php artisan test`를 돌려 PASS를 확인한다.
- [ ] **Step 5: README 수정**
  - 이미지 절을 게시판식 설명으로 바꾼다 (첨부 칸, 설명, 삭제 체크, 갤러리).
  - php.ini는 `upload_max_filesize=5M`, `post_max_size=60M`, `max_file_uploads=20`로 안내한다.
  - 끌어다 놓기 설명을 지운다. 전에 쓰던 `public/uploads/tmp` 폴더는 지워도 된다고 적는다.
  - 설계 문서 11절도 추가한다.
- [ ] **Step 6: 실제 확인** (dev 서버, Playwright 1200 / 390)
  - 로그인 → 새 프로젝트에 사진 2장 첨부(미리보기가 보이는지) → 등록 → 수정에서 설명 입력, 1장 삭제, 1장 추가 → 공개 페이지 갤러리(naturalWidth > 0, 원본 링크) → 프로젝트 삭제 → 폴더가 없어졌는지.
  - JS 오류가 없어야 한다.
- [ ] **Step 7: 커밋, 푸시** `feat: 공개 페이지 사진 갤러리와 문서`
