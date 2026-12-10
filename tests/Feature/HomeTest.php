<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private function withProjects(): static
    {
        $this->importFixtureProjects();

        return $this;
    }

    public function test_home_shows_intro_both_exits_and_featured_projects(): void
    {
        $this->withProjects()->get('/')->assertOk()
            ->assertSee('픽스처 헤드라인')
            ->assertSee('프로젝트 문의하기')->assertSee(route('contact'), false)
            ->assertSee('이력서 보기')->assertSee(route('career'), false)
            ->assertSee('PHP')
            ->assertSee('01 / 회사')
            ->assertSee('alpha 제목')
            ->assertDontSee('beta 제목');
    }

    public function test_layout_has_korean_menu_and_meta(): void
    {
        $this->get('/')
            ->assertSee('<html lang="ko">', false)
            ->assertSeeInOrder(['프로젝트', '경력', '문의'])
            ->assertSee('property="og:title"', false)
            ->assertSee('name="description"', false);
    }

    public function test_home_renders_with_no_projects(): void
    {
        $this->get('/')->assertOk()->assertSee('아직 등록된 프로젝트가 없습니다');
    }
}
