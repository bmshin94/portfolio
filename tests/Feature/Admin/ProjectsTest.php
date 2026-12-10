<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private array $valid = [
        'title' => '새 프로젝트', 'slug' => 'new-project', 'type' => 'freelance', 'summary' => '요약',
        'period' => '2025.10', 'role' => '1인 개발', 'stack' => 'PHP, Laravel ,, MySQL', 'result' => '완료율 18% 상승',
        'body' => "## 문제\n\n본문", 'sort_order' => '3', 'featured' => '1', 'published' => '1',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create(['email' => 'me@example.com', 'password' => 'password1']);
    }

    public function test_every_admin_route_requires_login(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);

        foreach ([
            ['get', '/admin'], ['get', '/admin/projects/create'], ['post', '/admin/projects'],
            ['get', "/admin/projects/{$p->id}/edit"], ['put', "/admin/projects/{$p->id}"],
            ['get', "/admin/projects/{$p->id}/delete"], ['delete', "/admin/projects/{$p->id}"],
        ] as [$method, $url]) {
            $this->{$method}($url, $this->valid)->assertRedirect('/admin/login');
        }
        $this->assertSame(1, Project::count());
        $this->assertSame('A', $p->fresh()->title);
    }

    public function test_owner_registers_a_project_and_it_appears_on_the_site(): void
    {
        $this->actingAs($this->owner)->post('/admin/projects', $this->valid)
            ->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 등록했습니다.');

        $p = Project::where('slug', 'new-project')->firstOrFail();
        $this->assertSame(['PHP', 'Laravel', 'MySQL'], $p->stack);
        $this->assertSame('2025.10', $p->period);
        $this->assertSame(3, $p->sort_order);
        $this->assertTrue($p->featured);

        auth()->logout();
        $this->get('/')->assertSee('새 프로젝트');
        $this->get('/projects/new-project')->assertOk()->assertSee('<h2>문제</h2>', false);
    }

    public function test_unchecked_boxes_mean_draft_and_not_featured(): void
    {
        $data = $this->valid;
        unset($data['featured'], $data['published']);
        $this->actingAs($this->owner)->post('/admin/projects', $data);

        $p = Project::firstOrFail();
        $this->assertFalse($p->published);
        $this->assertFalse($p->featured);
    }

    public function test_empty_optional_fields_get_safe_defaults(): void
    {
        $this->actingAs($this->owner)->post('/admin/projects', ['title' => 'T', 'slug' => 't', 'type' => 'company', 'summary' => 's', 'sort_order' => '', 'period' => '', 'stack' => '']);

        $p = Project::firstOrFail()->fresh();
        $this->assertSame(100, $p->sort_order);
        $this->assertSame('', $p->period);
        $this->assertSame([], $p->stack);
        $this->assertNull($p->body);
    }

    public function test_create_form_defaults(): void
    {
        $this->actingAs($this->owner)->get('/admin/projects/create')->assertOk()
            ->assertSee('name="published" value="1" checked', false)
            ->assertSee('value="100"', false)
            ->assertSee('사이트 주소: /projects/');
    }

    public function test_invalid_input_shows_korean_errors_and_keeps_typed_values(): void
    {
        $this->actingAs($this->owner)->from('/admin/projects/create')->followingRedirects()
            ->post('/admin/projects', ['title' => '', 'slug' => 'Bad Slug', 'type' => 'x', 'summary' => '', 'role' => '쓰던 값'])
            ->assertSee('제목을 입력해 주세요.')
            ->assertSee('주소는 영문 소문자, 숫자, 하이픈(-)만 쓸 수 있습니다.')
            ->assertSee('종류를 골라 주세요.')
            ->assertSee('한 줄 요약을 입력해 주세요.')
            ->assertSee('value="쓰던 값"', false);
        $this->assertSame(0, Project::count());
    }

    public function test_slug_must_be_unique_but_a_project_may_keep_its_own(): void
    {
        Project::create(['slug' => 'taken', 'title' => 'T', 'type' => 'company', 'summary' => 's']);
        $mine = Project::create(['slug' => 'mine', 'title' => 'M', 'type' => 'company', 'summary' => 's']);

        $this->actingAs($this->owner)->from("/admin/projects/{$mine->id}/edit")
            ->put("/admin/projects/{$mine->id}", [...$this->valid, 'slug' => 'taken'])
            ->assertSessionHasErrors('slug');

        $this->put("/admin/projects/{$mine->id}", [...$this->valid, 'slug' => 'mine', 'title' => '고친 제목'])
            ->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 수정했습니다.');
        $this->assertSame('고친 제목', $mine->fresh()->title);
    }

    public function test_edit_form_is_filled_with_current_values(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => '원래 제목', 'type' => 'personal', 'summary' => 's', 'stack' => ['PHP', 'MySQL'], 'body' => '본문 원문']);

        $this->actingAs($this->owner)->get("/admin/projects/{$p->id}/edit")->assertOk()
            ->assertSee('value="원래 제목"', false)->assertSee('value="PHP, MySQL"', false)
            ->assertSee('본문 원문')->assertSee('value="personal" selected', false);
    }

    public function test_unknown_project_id_is_404(): void
    {
        $this->actingAs($this->owner)->get('/admin/projects/999/edit')->assertNotFound();
    }

    public function test_index_lists_drafts_with_markers_and_empty_state(): void
    {
        $this->actingAs($this->owner)->get('/admin')->assertSee('아직 등록된 프로젝트가 없습니다.');

        Project::create(['slug' => 'd', 'title' => '숨긴 글', 'type' => 'company', 'summary' => 's', 'published' => false, 'featured' => true]);
        $this->get('/admin')->assertSee('숨긴 글')->assertSee('비공개')->assertSee('대표')
            ->assertSee('content="noindex, nofollow"', false);
    }

    public function test_delete_asks_first_then_removes(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => '지울 글', 'type' => 'company', 'summary' => 's']);

        $this->actingAs($this->owner)->get("/admin/projects/{$p->id}/delete")->assertOk()
            ->assertSee('지울 글')->assertSee('되돌릴 수 없습니다');
        $this->assertSame(1, Project::count());

        $this->delete("/admin/projects/{$p->id}")->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 삭제했습니다.');
        $this->assertSame(0, Project::count());
    }

    public function test_array_and_oversized_input_is_rejected_not_crashed(): void
    {
        $this->actingAs($this->owner)->from('/admin/projects/create')->followingRedirects()
            ->post('/admin/projects', [...$this->valid, 'title' => ['x'], 'stack' => ['a'], 'body' => str_repeat('가', 100001)])
            ->assertOk();
        $this->assertSame(0, Project::count());
    }
}
