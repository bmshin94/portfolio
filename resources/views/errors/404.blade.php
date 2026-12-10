<x-layout title="페이지를 찾을 수 없습니다">
    <section class="not-found">
        <div class="prompt mono">$ cd /{{ request()->path() === '/' ? '' : request()->path() }}</div>
        <p class="not-found__msg">cd: 그런 페이지가 없습니다</p>
        <h1 class="page-title">찾을 수 없는 페이지입니다</h1>
        <p class="lead">주소가 바뀌었거나 없어진 페이지입니다.</p>
        <div class="actions">
            <a class="btn btn--primary" href="{{ route('home') }}">처음으로</a>
            <a class="btn" href="{{ route('projects.index') }}">프로젝트 보기</a>
        </div>
    </section>
</x-layout>
