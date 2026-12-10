<x-layout title="프로젝트" description="회사, 외주, 개인 프로젝트에서 어떤 문제를 어떻게 풀었는지 정리했습니다.">
    <header class="page-head">
        <div class="prompt mono">$ ls projects/</div>
        <h1 class="page-title">프로젝트</h1>
        <p class="lead">어떤 문제를 만났고, 무엇을 했고, 결과가 어땠는지 정리했습니다.</p>
    </header>

    <nav class="filters mono" aria-label="프로젝트 종류">
        <a href="{{ route('projects.index') }}" @if (! $currentType) aria-current="true" @endif>전체</a>
        @foreach ($types as $type)
            <a href="{{ route('projects.index', ['type' => $type->value]) }}" @if ($currentType === $type) aria-current="true" @endif>{{ $type->label() }}</a>
        @endforeach
    </nav>

    @if ($projects->isEmpty())
        <p class="empty">아직 등록된 프로젝트가 없습니다.</p>
    @else
        <div class="grid">
            @foreach ($projects as $project)
                <x-project-card :project="$project" :index="$loop->iteration" />
            @endforeach
        </div>
    @endif
</x-layout>
