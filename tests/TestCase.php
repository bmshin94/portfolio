<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 테스트는 실제 콘텐츠가 아닌 고정된 예제 콘텐츠를 본다.
        config([
            'portfolio.projects_path' => base_path('tests/fixtures/content/projects'),
            'portfolio.site_path' => base_path('tests/fixtures/content/site.yaml'),
        ]);
    }

    /**
     * 예제 마크다운 프로젝트를 가져오기 명령으로 DB에 넣는다.
     */
    protected function importFixtureProjects(): void
    {
        $this->artisan('portfolio:import-projects')->assertExitCode(0);
    }
}
