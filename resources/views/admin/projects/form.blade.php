@php
    $editing = $project->exists;
    // 저장하다 오류가 났을 때만 이전 입력을 다시 채운다.
    $fromThisForm = session()->hasOldInput();
    // 이상한 형식의 값이 들어와도 화면이 깨지지 않게, 이전 입력은 글자일 때만 다시 채운다.
    $value = function (string $key, string $current) use ($fromThisForm) {
        $old = old($key);

        return $fromThisForm ? (is_string($old) ? $old : '') : $current;
    };
    $checked = fn (string $key, bool $current) => $fromThisForm ? (bool) old($key) : $current;
    $currentType = $value('type', $project->type?->value ?? '');
    $attached = $editing ? $project->images : collect();
    $removing = $fromThisForm && is_array(old('remove_images')) ? array_map('strval', old('remove_images')) : [];
    // images.0, images.1 … 중 첫 오류 하나만 보여 준다.
    $imageError = $errors->first('images') ?: collect($errors->getMessages())
        ->filter(fn ($messages, $key) => str_starts_with($key, 'images.'))->flatten()->first();
    $altError = collect($errors->getMessages())
        ->filter(fn ($messages, $key) => str_starts_with($key, 'image_alt.'))->flatten()->first();
@endphp

<x-admin-layout :title="$editing ? '프로젝트 수정' : '새 프로젝트'">
    <header class="page-head">
        <div class="prompt mono">$ {{ $editing ? 'edit' : 'new' }} project</div>
        <h1 class="page-title">{{ $editing ? '프로젝트 수정' : '새 프로젝트' }}</h1>
    </header>

    @if ($errors->any())
        <p class="notice notice--error" role="alert">입력한 내용을 다시 확인해 주세요.</p>
    @endif

    <form class="form" method="POST" action="{{ $editing ? route('admin.projects.update', $project) : route('admin.projects.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($editing)
            @method('PUT')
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
            <textarea id="body" name="body" class="mono field__body" maxlength="100000"
                aria-describedby="body-help @error('body') body-error @enderror" @error('body') aria-invalid="true" @enderror>{{ $value('body', (string) $project->body) }}</textarea>
            <p class="field__help" id="body-help">마크다운으로 씁니다. ## 소제목, - 목록, **굵게**</p>
            @error('body')
                <p class="field__error" id="body-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="field attach">
            <legend>첨부 이미지</legend>

            @if (session('images_reselect'))
                <p class="notice notice--error" role="alert">사진은 다시 골라 주세요. (오류가 나면 고른 파일이 지워집니다)</p>
            @endif

            @if ($editing)
                @if ($attached->isEmpty())
                    <p class="field__help">아직 첨부한 사진이 없습니다.</p>
                @else
                    <ul class="attach-list">
                        @foreach ($attached as $image)
                            @php
                                $oldAlt = $fromThisForm ? old('image_alt.'.$image->id) : null;
                            @endphp
                            <li class="attach-item">
                                <a href="{{ $image->url() }}" target="_blank" rel="noopener"><img src="{{ $image->url() }}" alt="" loading="lazy" width="96" height="72"></a>
                                <div class="attach-item__main">
                                    <label for="alt-{{ $image->id }}">사진 {{ $loop->iteration }} 설명</label>
                                    <input type="text" id="alt-{{ $image->id }}" name="image_alt[{{ $image->id }}]" value="{{ is_string($oldAlt) ? $oldAlt : $image->alt }}" maxlength="150" placeholder="예: 주문 완료 화면">
                                </div>
                                <label class="check attach-item__remove">
                                    <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array((string) $image->id, $removing, true))>
                                    <span>삭제</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <p class="field__help">설명은 그림을 볼 수 없는 사람에게 읽어 주는 글입니다. "삭제"에 체크하고 저장하면 사진이 지워집니다.</p>
                @endif
                @if ($altError)
                    <p class="field__error" role="alert">{{ $altError }}</p>
                @endif
            @endif

            <label for="images">{{ $editing ? '사진 추가' : '사진 고르기' }}</label>
            <input type="file" id="images" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif"
                aria-describedby="images-help @if ($imageError) images-error @endif" @if ($imageError) aria-invalid="true" @endif>
            <p class="field__help" id="images-help">jpg, png, webp, gif · 한 장에 5MB, 한 번에 10장까지 · 저장하면 함께 올라갑니다.</p>
            @if ($imageError)
                <p class="field__error" id="images-error" role="alert">{{ $imageError }}</p>
            @endif
            <ul class="attach-preview" data-attach-preview hidden></ul>
        </fieldset>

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

</x-admin-layout>
