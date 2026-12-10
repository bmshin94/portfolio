<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    public function test_index_lists_published_projects_in_order(): void
    {
        $this->get('/projects')->assertOk()
            ->assertSeeInOrder(['beta 제목', 'alpha 제목'])
            ->assertDontSee('draft 제목');
    }

    public function test_index_filters_by_type_and_ignores_unknown_type(): void
    {
        $this->get('/projects?type=freelance')->assertOk()->assertSee('beta 제목')->assertDontSee('alpha 제목');
        $this->get('/projects?type=xyz')->assertOk()->assertSee('alpha 제목')->assertSee('beta 제목');
    }

    public function test_index_shows_empty_state(): void
    {
        $this->get('/projects?type=personal')->assertOk()->assertSee('아직 등록된 프로젝트가 없습니다');

        config(['portfolio.projects_path' => base_path('tests/fixtures/does-not-exist')]);

        $this->get('/projects')->assertOk()->assertSee('아직 등록된 프로젝트가 없습니다');
    }

    public function test_show_renders_project_body_and_meta(): void
    {
        $this->get('/projects/alpha')->assertOk()
            ->assertSee('alpha 제목')->assertSee('<h2>문제</h2>', false)
            ->assertSee('정산 오류 0건')->assertSee('MySQL')
            ->assertSee('<title>alpha 제목 | 테스트이름</title>', false);
    }

    public function test_unknown_unpublished_and_unsafe_slugs_are_404(): void
    {
        foreach (['/projects/nope', '/projects/draft', '/projects/Alpha', '/projects/..%2F.env', '/no-such-page'] as $url) {
            $this->get($url)->assertNotFound()->assertSee('찾을 수 없는 페이지입니다');
        }
    }

    public function test_new_markdown_file_appears_without_code_changes(): void
    {
        $dir = storage_path('framework/testing/projects-'.uniqid());
        File::makeDirectory($dir, 0755, true);
        File::put($dir.'/brand-new.md', "---\ntitle: 새 프로젝트\ntype: personal\nsummary: 요약\n---\n본문");
        config(['portfolio.projects_path' => $dir]);

        try {
            $this->get('/projects')->assertSee('새 프로젝트');
            $this->get('/projects/brand-new')->assertOk()->assertSee('본문');
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
