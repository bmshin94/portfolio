<x-layout title="페이지가 오래 열려 있었습니다">
    <section class="not-found">
        <div class="prompt mono">$ echo $?</div>
        <p class="not-found__msg">419</p>
        <h1 class="page-title">페이지가 오래 열려 있었습니다</h1>
        <p class="lead">보안을 위해 입력 화면의 유효 시간이 지났습니다. 이전 화면으로 돌아가 새로고침한 뒤 다시 보내 주세요.</p>
        <div class="actions">
            <a class="btn btn--primary" href="{{ route('home') }}">처음으로</a>
        </div>
    </section>
</x-layout>
