<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->importFixtureProjects();
    }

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
        // 개인 프로젝트는 비공개인 draft 하나뿐이다.
        $this->get('/projects?type=personal')->assertOk()->assertSee('아직 등록된 프로젝트가 없습니다');

        Project::query()->delete();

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

    public function test_draft_is_hidden_from_visitors_everywhere(): void
    {
        Project::where('slug', 'draft')->update(['featured' => true]);

        $this->get('/')->assertDontSee('draft 제목');
        $this->get('/projects')->assertDontSee('draft 제목');
        $this->get('/projects?type=personal')->assertDontSee('draft 제목');
        $this->get('/projects/draft')->assertNotFound();
    }

    public function test_owner_can_preview_a_draft(): void
    {
        $this->actingAs(User::create(['email' => 'me@example.com', 'password' => 'password1']))
            ->get('/projects/draft')->assertOk()
            ->assertSee('draft 제목')->assertSee('비공개 글 미리보기입니다');
    }

    public function test_published_page_has_no_preview_notice_even_for_the_owner(): void
    {
        $this->actingAs(User::create(['email' => 'me@example.com', 'password' => 'password1']))
            ->get('/projects/alpha')->assertOk()->assertDontSee('비공개 글 미리보기입니다');
    }

    public function test_project_page_shows_gallery_with_alt_fallback(): void
    {
        $project = Project::create(['slug' => 'shop', 'title' => '쇼핑몰', 'type' => 'company', 'summary' => 's']);
        $first = $project->images()->create(['filename' => 'a.png', 'sort_order' => 1, 'alt' => '메인']);
        $second = $project->images()->create(['filename' => 'b.png', 'sort_order' => 2]);

        $this->get('/projects/shop')
            ->assertOk()
            ->assertSee('class="gallery"', false)
            ->assertSeeInOrder(['alt="메인"', 'alt="쇼핑몰 이미지 2"'], false)
            ->assertSee('href="'.$first->url().'"', false)
            ->assertSee('src="'.$second->url().'"', false);
    }

    public function test_project_without_images_has_no_gallery(): void
    {
        Project::create(['slug' => 'shop', 'title' => '쇼핑몰', 'type' => 'company', 'summary' => 's']);

        $this->get('/projects/shop')->assertOk()->assertDontSee('class="gallery"', false);
    }
}
