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
}
