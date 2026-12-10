<x-layout>
    <section class="hero">
        <div class="prompt mono">$ whoami</div>
        <h1 class="hero__title">{{ $site->emphasized('headline') }}</h1>
        <p class="lead">{{ $site->get('intro') }}</p>

        <div class="actions">
            <a class="btn btn--primary" href="{{ route('contact', ['kind' => 'project']) }}">프로젝트 문의하기</a>
            <a class="btn" href="{{ route('career') }}">이력서 보기</a>
        </div>

        @if ($site->get('skills'))
            <ul class="tags mono" aria-label="주요 기술">
                @foreach ($site->get('skills', []) as $skill)
                    <li>{{ $skill }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="featured-title">
        <div class="section-head">
            <h2 id="featured-title" class="section-title mono">대표 프로젝트</h2>
            <a class="more mono" href="{{ route('projects.index') }}">모든 프로젝트 보기 →</a>
        </div>

        @if ($projects->isEmpty())
            <p class="empty">아직 등록된 프로젝트가 없습니다.</p>
        @else
            <div class="grid">
                @foreach ($projects as $project)
                    <x-project-card :project="$project" :index="$loop->iteration" />
                @endforeach
            </div>
        @endif
    </section>
</x-layout>
