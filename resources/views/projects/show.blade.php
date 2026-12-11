<x-layout :title="$project->title" :description="$project->summary">
    @if ($isPreview ?? false)
        <p class="notice notice--preview" role="status">비공개 글 미리보기입니다. 방문자에게는 보이지 않습니다.</p>
    @endif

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

        @if ($project->images->isNotEmpty())
            <section class="gallery" aria-label="프로젝트 사진">
                <ul>
                    @foreach ($project->images as $image)
                        <li>
                            <a href="{{ $image->url() }}" target="_blank" rel="noopener">
                                <img src="{{ $image->url() }}" alt="{{ $image->alt !== '' ? $image->alt : $project->title.' 이미지 '.$loop->iteration }}" loading="lazy">
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>

    <div class="page-foot">
        <a class="back mono" href="{{ route('projects.index') }}">← 프로젝트 목록</a>
        <a class="btn btn--primary" href="{{ route('contact', ['kind' => 'project']) }}">프로젝트 문의하기</a>
    </div>
</x-layout>
