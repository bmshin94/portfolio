@php
    $currentKind = old('kind', $selectedKind);
@endphp

<x-layout title="문의" description="채용 제안과 프로젝트 의뢰를 기다립니다.">
    <header class="page-head">
        <div class="prompt mono">$ mail {{ $site->get('name') }}</div>
        <h1 class="page-title">문의</h1>
        <p class="lead">채용 제안, 프로젝트 의뢰 모두 환영합니다. 편하게 남겨 주세요.</p>
    </header>

    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif

    <form class="form" method="POST" action="{{ route('contact.send') }}" novalidate>
        @csrf

        <div class="hp" aria-hidden="true">
            <label for="website">이 칸은 비워 두세요</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="field">
            <label for="name">이름</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="50" autocomplete="name" required
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')
                <p class="field__error" id="name-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="email">이메일</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p class="field__error" id="email-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="kind">문의 종류</label>
            <select id="kind" name="kind" required
                @error('kind') aria-invalid="true" aria-describedby="kind-error" @enderror>
                <option value="">골라 주세요</option>
                @foreach ($kinds as $value => $label)
                    <option value="{{ $value }}" @selected($currentKind === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('kind')
                <p class="field__error" id="kind-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="message">내용</label>
            <textarea id="message" name="message" maxlength="5000" required
                placeholder="어떤 일인지, 일정과 예산은 어느 정도인지 편하게 적어 주세요."
                @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
            @error('message')
                <p class="field__error" id="message-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <button type="submit" class="btn btn--primary">문의 보내기</button>
        </div>

        @if ($site->get('privacy_notice'))
            <p class="form__note">{{ $site->get('privacy_notice') }}</p>
        @endif
    </form>
</x-layout>
