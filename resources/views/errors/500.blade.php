<x-layout title="문제가 생겼습니다">
    <section class="not-found">
        <div class="prompt mono">$ echo $?</div>
        <p class="not-found__msg">500</p>
        <h1 class="page-title">문제가 생겼습니다</h1>
        <p class="lead">잠시 후 다시 시도해 주세요. 계속되면 메일로 알려 주세요.</p>
        <div class="actions">
            <a class="btn btn--primary" href="{{ route('home') }}">처음으로</a>
        </div>
    </section>
</x-layout>
