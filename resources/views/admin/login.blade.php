<x-admin-layout title="로그인">
    <header class="page-head">
        <div class="prompt mono">$ login</div>
        <h1 class="page-title">로그인</h1>
        <p class="lead">사이트 주인만 들어올 수 있는 관리 화면입니다.</p>
    </header>

    <form class="form form--narrow" method="POST" action="{{ route('admin.login.attempt') }}" novalidate>
        @csrf

        <div class="field">
            <label for="email">이메일</label>
            <input type="email" id="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" maxlength="255" autocomplete="username" required autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p class="field__error" id="email-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">비밀번호</label>
            <input type="password" id="password" name="password" maxlength="255" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p class="field__error" id="password-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <label class="check">
            <input type="checkbox" name="remember" value="1">
            <span>로그인 유지</span>
        </label>

        <div>
            <button type="submit" class="btn btn--primary">로그인</button>
        </div>
    </form>
</x-admin-layout>
