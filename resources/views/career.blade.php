@php
    use App\Content\Site;

    $text = fn ($value) => is_scalar($value) && ! is_bool($value) ? trim((string) $value) : '';
    $career = $site->items('career');
@endphp

<x-layout title="경력" description="경력과 주요 성과, 사용 기술을 정리했습니다.">
    <header class="page-head">
        <div class="prompt mono">$ cat career.md</div>
        <h1 class="page-title">경력</h1>

        @if ($site->text('about') !== '')
            <p class="about">{{ $site->text('about') }}</p>
        @endif

        @if ($site->list('skills'))
            <ul class="tags mono" aria-label="주요 기술">
                @foreach ($site->list('skills') as $skill)
                    <li>{{ $skill }}</li>
                @endforeach
            </ul>
        @endif
    </header>

    @if ($career !== [])
        <section aria-labelledby="timeline-title">
            <div class="section-head">
                <h2 id="timeline-title" class="section-title mono">걸어온 길</h2>
            </div>

            <ol class="timeline">
                @foreach ($career as $job)
                    @php
                        $highlights = Site::strings($job['highlights'] ?? []);
                        $stack = Site::strings($job['stack'] ?? []);
                    @endphp
                    <li class="timeline__item">
                        <div class="timeline__period mono">{{ $text($job['period'] ?? '') }}</div>
                        <h3 class="timeline__company">{{ $text($job['company'] ?? '') }}</h3>
                        @if ($text($job['role'] ?? '') !== '')
                            <div class="timeline__role">{{ $text($job['role']) }}</div>
                        @endif
                        @if ($text($job['summary'] ?? '') !== '')
                            <p class="timeline__summary">{{ $text($job['summary']) }}</p>
                        @endif
                        @if ($highlights !== [])
                            <ul class="timeline__highlights">
                                @foreach ($highlights as $highlight)
                                    <li>{{ $highlight }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($stack !== [])
                            <ul class="tags mono">
                                @foreach ($stack as $tech)
                                    <li>{{ $tech }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <div class="page-foot">
        <a class="back mono" href="{{ route('projects.index') }}">프로젝트 보기 →</a>
        <a class="btn btn--primary" href="{{ route('contact', ['kind' => 'project']) }}">프로젝트 문의하기</a>
    </div>
</x-layout>
