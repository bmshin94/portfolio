<?php

namespace Tests\Feature;

use Tests\TestCase;

class CareerTest extends TestCase
{
    public function test_career_shows_about_and_timeline(): void
    {
        $this->get('/career')->assertOk()
            ->assertSee('픽스처 소개 문단')
            ->assertSee('픽스처 회사')->assertSee('2020 – 현재')->assertSee('픽스처 성과')
            ->assertSee('<title>경력 | 테스트이름</title>', false);
    }

    public function test_career_renders_without_site_file(): void
    {
        config(['portfolio.site_path' => base_path('nope.yaml')]);

        $this->get('/career')->assertOk();
    }
}
