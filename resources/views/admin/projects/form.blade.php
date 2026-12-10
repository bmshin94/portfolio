@php
    $editing = $project->exists;
    // 이 폼을 저장하다 오류가 났을 때만 이전 입력을 다시 채운다.
    // (아래 이미지 올리기 폼의 오류로 돌아왔을 때는 저장된 값을 그대로 보여 준다.)
    $fromThisForm = session()->hasOldInput() && ! $errors->has('image');
    // 이상한 형식의 값이 들어와도 화면이 깨지지 않게, 이전 입력은 글자일 때만 다시 채운다.
    $value = function (string $key, string $current) use ($fromThisForm) {
        $old = old($key);

        return $fromThisForm ? (is_string($old) ? $old : '') : $current;
    };
    $checked = fn (string $key, bool $current) => $fromThisForm ? (bool) old($key) : $current;
    $currentType = $value('type', $project->type?->value ?? '');
    // 새 프로젝트: 저장 전에 끌어다 놓은 이미지를 모아 둘 임시 폴더 이름. 검증 오류로 돌아와도 같은 이름을 쓴다.
    $uploadKey = \App\Content\ProjectImages::isUploadKey(old('upload_key')) ? old('upload_key') : \App\Content\ProjectImages::newUploadKey();
    $uploadUrl = $editing ? route('admin.projects.images.store', $project) : route('admin.uploads.store');
@endphp

<x-admin-layout :title="$editing ? '프로젝트 수정' : '새 프로젝트'">
    <header class="page-head">
        <div class="prompt mono">$ {{ $editing ? 'edit' : 'new' }} project</div>
        <h1 class="page-title">{{ $editing ? '프로젝트 수정' : '새 프로젝트' }}</h1>
    </header>

    @if ($errors->any())
        <p class="notice notice--error" role="alert">입력한 내용을 다시 확인해 주세요.</p>
    @endif

    <form class="form" method="POST" action="{{ $editing ? route('admin.projects.update', $project) : route('admin.projects.store') }}" novalidate>
        @csrf
        @if ($editing)
            @method('PUT')
        @else
            <input type="hidden" name="upload_key" value="{{ $uploadKey }}">
        @endif

        <div class="field">
            <label for="title">제목 <span class="req">필수</span></label>
            <input type="text" id="title" name="title" value="{{ $value('title', (string) $project->title) }}" maxlength="150" required
                @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
            @error('title')
                <p class="field__error" id="title-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="slug">주소 <span class="req">필수</span></label>
            <input type="text" id="slug" name="slug" class="mono" value="{{ $value('slug', (string) $project->slug) }}" maxlength="100" required autocapitalize="none" spellcheck="false"
                aria-describedby="slug-help @error('slug') slug-error @enderror" @error('slug') aria-invalid="true" @enderror>
            <p class="field__help" id="slug-help">사이트 주소: /projects/… 영문 소문자, 숫자, 하이픈(-)만 씁니다. 예: shop-renewal</p>
            @error('slug')
                <p class="field__error" id="slug-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="type">종류 <span class="req">필수</span></label>
            <select id="type" name="type" required
                @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                <option value="">골라 주세요</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($currentType === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            @error('type')
                <p class="field__error" id="type-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="summary">한 줄 요약 <span class="req">필수</span></label>
            <input type="text" id="summary" name="summary" value="{{ $value('summary', (string) $project->summary) }}" maxlength="255" required
                @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror>
            @error('summary')
                <p class="field__error" id="summary-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field-row">
            <div class="field">
                <label for="period">기간</label>
                <input type="text" id="period" name="period" value="{{ $value('period', (string) $project->period) }}" maxlength="255" placeholder="예: 2025.03 – 2025.10"
                    @error('period') aria-invalid="true" aria-describedby="period-error" @enderror>
                @error('period')
                    <p class="field__error" id="period-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="role">역할</label>
                <input type="text" id="role" name="role" value="{{ $value('role', (string) $project->role) }}" maxlength="255" placeholder="예: 백엔드 개발"
                    @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
                @error('role')
                    <p class="field__error" id="role-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="field">
            <label for="stack">사용 기술</label>
            <input type="text" id="stack" name="stack" value="{{ $value('stack', implode(', ', $project->stack ?? [])) }}" maxlength="500" placeholder="예: PHP, Laravel, MySQL"
                aria-describedby="stack-help @error('stack') stack-error @enderror" @error('stack') aria-invalid="true" @enderror>
            <p class="field__help" id="stack-help">쉼표(,)로 구분해 적습니다.</p>
            @error('stack')
                <p class="field__error" id="stack-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="result">성과</label>
            <input type="text" id="result" name="result" value="{{ $value('result', (string) $project->result) }}" maxlength="255" placeholder="예: 주문 완료율 18% 상승"
                @error('result') aria-invalid="true" aria-describedby="result-error" @enderror>
            @error('result')
                <p class="field__error" id="result-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="body">본문</label>
            <textarea id="body" name="body" class="mono field__body" maxlength="100000" data-upload-url="{{ $uploadUrl }}"
                aria-describedby="body-help body-upload-status @error('body') body-error @enderror" @error('body') aria-invalid="true" @enderror>{{ $value('body', (string) $project->body) }}</textarea>
            <p class="field__help" id="body-help">마크다운으로 씁니다. ## 소제목, - 목록, **굵게**, ![설명](이미지 주소)<br>
                이미지 파일을 이 칸에 끌어다 놓거나 붙여 넣으면 바로 올라가고, 커서 자리에 이미지 코드가 들어갑니다.</p>
            <p class="field__help upload-status" id="body-upload-status" aria-live="polite"></p>
            @error('body')
                <p class="field__error" id="body-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field field--short">
            <label for="sort_order">순서</label>
            <input type="number" id="sort_order" name="sort_order" value="{{ $value('sort_order', (string) ($project->sort_order ?? 100)) }}" min="0" max="9999" inputmode="numeric"
                aria-describedby="sort-help @error('sort_order') sort_order-error @enderror" @error('sort_order') aria-invalid="true" @enderror>
            <p class="field__help" id="sort-help">작은 숫자가 먼저 나옵니다.</p>
            @error('sort_order')
                <p class="field__error" id="sort_order-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="checks">
            <label class="check">
                <input type="checkbox" name="published" value="1" @checked($checked('published', (bool) $project->published))>
                <span>공개 <small>체크하지 않으면 방문자에게 보이지 않습니다.</small></span>
            </label>
            <label class="check">
                <input type="checkbox" name="featured" value="1" @checked($checked('featured', (bool) $project->featured))>
                <span>대표 프로젝트 <small>첫 화면에 보입니다.</small></span>
            </label>
        </div>

        <div class="form__actions">
            <button type="submit" class="btn btn--primary">{{ $editing ? '저장' : '등록' }}</button>
            <a class="btn" href="{{ route('admin.projects.index') }}">취소</a>
        </div>
    </form>

    <section class="images" aria-labelledby="images-title">
        <h2 id="images-title" class="section-title mono">이미지</h2>

        @if (! $editing)
            <p class="form__note">이미지는 위 본문 칸에 끌어다 놓거나 붙여 넣으세요. 저장하면 이 프로젝트의 이미지로 옮겨집니다.
                (올리기 버튼으로 올리는 폼은 먼저 저장한 뒤 수정 화면에서 쓸 수 있습니다.)</p>
        @else
            <form class="upload" method="POST" action="{{ route('admin.projects.images.store', $project) }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="image">이미지 올리기</label>
                    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" required
                        aria-describedby="image-help @error('image') image-error @enderror" @error('image') aria-invalid="true" @enderror>
                    <p class="field__help" id="image-help">jpg, png, webp, gif · 한 장에 5MB까지</p>
                    @error('image')
                        <p class="field__error" id="image-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <button type="submit" class="btn">올리기</button>
                </div>
            </form>

            @if ($images === [])
                <p class="form__note">아직 올린 이미지가 없습니다.</p>
            @else
                <p class="form__note">아래 코드를 복사해 본문의 원하는 곳에 붙여 넣으세요. "설명"은 그림 설명으로 바꿔 주세요.</p>
                <ul class="image-list">
                    @foreach ($images as $image)
                        <li class="image-item">
                            <img src="{{ $image['url'] }}" alt="" loading="lazy" width="96" height="72">
                            <div class="image-item__main">
                                <label class="visually-hidden" for="code-{{ $loop->index }}">본문에 붙여 넣을 코드</label>
                                <input type="text" id="code-{{ $loop->index }}" class="mono" readonly value="![설명]({{ $image['url'] }})">
                            </div>
                            <form method="POST" action="{{ route('admin.projects.images.destroy', [$project, $image['name']]) }}" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--small">삭제</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </section>
</x-admin-layout>
