<x-layout :title="$project->title" :description="$project->summary">
    <article>
        <header class="page-head">
            <div class="prompt mono">{{ $project->type->label() }} 프로젝트</div>
            <h1 class="page-title">{{ $project->title }}</h1>
            <p class="lead">{{ $project->summary }}</p>
        </header>

        @if ($project->period !== '' || $project->role !== '' || $project->stack !== [])
            <dl class="project-meta">
                @if ($project->period !== '')
                    <dt>기간</dt>
                    <dd>{{ $project->period }}</dd>
                @endif
                @if ($project->role !== '')
                    <dt>역할</dt>
                    <dd>{{ $project->role }}</dd>
                @endif
                @if ($project->stack !== [])
                    <dt>사용 기술</dt>
                    <dd>
                        <ul class="tags mono">
                            @foreach ($project->stack as $tech)
                                <li>{{ $tech }}</li>
                            @endforeach
                        </ul>
                    </dd>
                @endif
            </dl>
        @endif

        @if ($project->result !== '')
            <p class="project-result"><span class="mono">→</span> {{ $project->result }}</p>
        @endif

        <div class="prose">
            {!! $project->bodyHtml !!}
        </div>
    </article>

    <div class="page-foot">
        <a class="back mono" href="{{ route('projects.index') }}">← 프로젝트 목록</a>
        <a class="btn btn--primary" href="{{ route('contact', ['kind' => 'project']) }}">프로젝트 문의하기</a>
    </div>
</x-layout>
