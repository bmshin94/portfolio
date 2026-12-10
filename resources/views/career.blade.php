@php
    $career = collect($site->get('career', []))->filter(fn ($item) => is_array($item));
@endphp

<x-layout title="경력" description="경력과 주요 성과, 사용 기술을 정리했습니다.">
    <header class="page-head">
        <div class="prompt mono">$ cat career.md</div>
        <h1 class="page-title">경력</h1>

        @if ($site->get('about'))
            <p class="about">{{ $site->get('about') }}</p>
        @endif

        @if ($site->get('skills'))
            <ul class="tags mono" aria-label="주요 기술">
                @foreach ($site->get('skills', []) as $skill)
                    <li>{{ $skill }}</li>
                @endforeach
            </ul>
        @endif
    </header>

    @if ($career->isNotEmpty())
        <section aria-labelledby="timeline-title">
            <div class="section-head">
                <h2 id="timeline-title" class="section-title mono">걸어온 길</h2>
            </div>

            <ol class="timeline">
                @foreach ($career as $job)
                    <li class="timeline__item">
                        <div class="timeline__period mono">{{ $job['period'] ?? '' }}</div>
                        <h3 class="timeline__company">{{ $job['company'] ?? '' }}</h3>
                        @if (! empty($job['role']))
                            <div class="timeline__role">{{ $job['role'] }}</div>
                        @endif
                        @if (! empty($job['summary']))
                            <p class="timeline__summary">{{ $job['summary'] }}</p>
                        @endif
                        @if (! empty($job['highlights']))
                            <ul class="timeline__highlights">
                                @foreach ((array) $job['highlights'] as $highlight)
                                    <li>{{ $highlight }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if (! empty($job['stack']))
                            <ul class="tags mono">
                                @foreach ((array) $job['stack'] as $tech)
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
