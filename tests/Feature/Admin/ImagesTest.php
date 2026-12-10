<?php

namespace Tests\Feature\Admin;

use App\Content\ProjectImages;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        config(['portfolio.uploads_path' => storage_path('framework/testing/uploads-'.uniqid())]);
        $this->owner = User::create(['email' => 'me@example.com', 'password' => 'password1']);
        $this->project = Project::create(['slug' => 'mine', 'title' => 'M', 'type' => 'company', 'summary' => 's']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('portfolio.uploads_path'));

        parent::tearDown();
    }

    public function test_guest_cannot_upload_or_delete(): void
    {
        $this->post("/admin/projects/{$this->project->id}/images", ['image' => UploadedFile::fake()->image('a.png')])->assertRedirect('/admin/login');
        $this->delete("/admin/projects/{$this->project->id}/images/".str_repeat('a', 20).'.png')->assertRedirect('/admin/login');
        $this->assertDirectoryDoesNotExist(config('portfolio.uploads_path'));
    }

    public function test_owner_uploads_an_image_and_gets_the_markdown_snippet(): void
    {
        // 내용은 진짜 PNG, 이름은 한글과 대문자 확장자.
        $png = UploadedFile::fake()->image('a.png', 800, 600);
        $file = new UploadedFile($png->getRealPath(), '내 화면.PNG', 'image/png', null, true);

        $this->actingAs($this->owner)
            ->post("/admin/projects/{$this->project->id}/images", ['image' => $file])
            ->assertRedirect("/admin/projects/{$this->project->id}/edit")->assertSessionHas('status');

        $images = app(ProjectImages::class)->for($this->project);
        $this->assertCount(1, $images);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{20}\.png$/', $images[0]['name']);
        $this->assertFileExists(config('portfolio.uploads_path')."/projects/{$this->project->id}/{$images[0]['name']}");

        $this->get("/admin/projects/{$this->project->id}/edit")
            ->assertSee("![설명](/uploads/projects/{$this->project->id}/{$images[0]['name']})", false);
    }

    public function test_disguised_and_disallowed_files_are_rejected(): void
    {
        $php = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;');
        $named = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $svg = UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $big = UploadedFile::fake()->image('big.png')->size(5121);

        foreach ([$php, $named, $svg, $big] as $file) {
            $this->actingAs($this->owner)->post("/admin/projects/{$this->project->id}/images", ['image' => $file])->assertSessionHasErrors('image');
        }
        $this->post("/admin/projects/{$this->project->id}/images", [])->assertSessionHasErrors('image');
        $this->assertSame([], app(ProjectImages::class)->for($this->project));
    }

    public function test_real_png_content_named_php_is_saved_with_an_image_extension_only(): void
    {
        $png = UploadedFile::fake()->image('a.png');
        $renamed = new UploadedFile($png->getRealPath(), 'shot.php.png', null, null, true);

        $name = app(ProjectImages::class)->store($this->project, $renamed);

        $this->assertMatchesRegularExpression('/^[a-z0-9]{20}\.png$/', $name);
    }

    public function test_upload_errors_are_explained_in_korean(): void
    {
        $this->actingAs($this->owner)->from("/admin/projects/{$this->project->id}/edit")->followingRedirects()
            ->post("/admin/projects/{$this->project->id}/images", ['image' => UploadedFile::fake()->create('a.txt', 1, 'text/plain')])
            ->assertSee('jpg, png, webp, gif 이미지만 올릴 수 있습니다.');
    }

    public function test_rejected_upload_keeps_the_project_form_filled(): void
    {
        $this->project->update(['title' => '원래 제목', 'body' => '본문 원문', 'featured' => true]);

        $this->actingAs($this->owner)->from("/admin/projects/{$this->project->id}/edit")->followingRedirects()
            // 실제 브라우저처럼 _token 도 함께 보낸다. (이 값이 이전 입력으로 저장된다)
            ->post("/admin/projects/{$this->project->id}/images", ['_token' => 'x', 'image' => UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;')])
            ->assertSee('jpg, png, webp, gif 이미지만 올릴 수 있습니다.')
            ->assertSee('value="원래 제목"', false)
            ->assertSee('본문 원문')
            ->assertSee('name="published" value="1" checked', false)
            ->assertSee('name="featured" value="1" checked', false);
    }

    public function test_upload_over_the_server_limit_explains_in_korean(): void
    {
        $this->actingAs($this->owner)->from("/admin/projects/{$this->project->id}/edit")->followingRedirects()
            ->post("/admin/projects/{$this->project->id}/images", ['image' => new UploadedFile(__FILE__, 'big.png', 'image/png', UPLOAD_ERR_INI_SIZE, true)])
            ->assertSee('서버의 업로드 한도');
    }

    public function test_request_bigger_than_post_max_size_shows_a_korean_page(): void
    {
        // 디버그 화면은 테스트 코드를 그대로 보여 주므로 끈 상태로 확인한다.
        config(['app.debug' => false]);

        $this->actingAs($this->owner)
            ->call('POST', "/admin/projects/{$this->project->id}/images", [], [], [], ['CONTENT_LENGTH' => (string) (PHP_INT_MAX)])
            ->assertStatus(413)
            ->assertSee('파일이 너무 큽니다');
    }

    public function test_delete_removes_only_the_named_image_of_that_project(): void
    {
        $images = app(ProjectImages::class);
        $mine = $images->store($this->project, UploadedFile::fake()->image('a.png'));
        $keep = $images->store($this->project, UploadedFile::fake()->image('b.jpg'));
        $otherProject = Project::create(['slug' => 'other', 'title' => 'O', 'type' => 'company', 'summary' => 's']);
        $theirs = $images->store($otherProject, UploadedFile::fake()->image('c.png'));

        $this->actingAs($this->owner)->delete("/admin/projects/{$this->project->id}/images/{$mine}")
            ->assertRedirect("/admin/projects/{$this->project->id}/edit");
        $this->assertSame([$keep], array_column($images->for($this->project), 'name'));

        $this->delete("/admin/projects/{$this->project->id}/images/{$theirs}")->assertNotFound();
        $this->assertCount(1, $images->for($otherProject));
    }

    public function test_tampered_file_names_cannot_escape_the_folder(): void
    {
        $outside = config('portfolio.uploads_path').'/secret.png';
        File::ensureDirectoryExists(dirname($outside));
        File::put($outside, 'x');

        foreach (['..%2Fsecret.png', '..%2F..%2Fsecret.png', 'secret.png', '%2e%2e%2fsecret.png'] as $name) {
            $this->actingAs($this->owner)->delete("/admin/projects/{$this->project->id}/images/{$name}")->assertNotFound();
        }
        $this->assertFalse(app(ProjectImages::class)->delete($this->project, '../../secret.png'));
        $this->assertFileExists($outside);
    }

    public function test_deleting_a_project_removes_its_images_and_changing_slug_keeps_them(): void
    {
        $images = app(ProjectImages::class);
        $name = $images->store($this->project, UploadedFile::fake()->image('a.png'));

        $this->actingAs($this->owner)->put("/admin/projects/{$this->project->id}", ['title' => 'T', 'slug' => 'renamed', 'type' => 'company', 'summary' => 's', 'published' => '1']);
        $this->assertSame([$name], array_column($images->for($this->project->fresh()), 'name'));

        $this->delete("/admin/projects/{$this->project->id}");
        $this->assertDirectoryDoesNotExist(config('portfolio.uploads_path')."/projects/{$this->project->id}");
    }

    public function test_project_is_kept_when_its_image_folder_cannot_be_removed(): void
    {
        $name = app(ProjectImages::class)->store($this->project, UploadedFile::fake()->image('a.png'));
        // 윈도우에서 파일이 열려 있어 폴더를 못 지우는 상황을 흉내 낸다.
        File::partialMock()->shouldReceive('deleteDirectory')->andReturn(false);

        $this->actingAs($this->owner)->from("/admin/projects/{$this->project->id}/delete")
            ->delete("/admin/projects/{$this->project->id}")
            ->assertRedirect("/admin/projects/{$this->project->id}/delete")
            ->assertSessionHasErrors('delete');

        $this->assertNotNull($this->project->fresh());

        $this->from("/admin/projects/{$this->project->id}/delete")->followingRedirects()
            ->delete("/admin/projects/{$this->project->id}")
            ->assertSee('이미지 폴더를 지우지 못해');
        $this->assertSame([$name], array_column(app(ProjectImages::class)->for($this->project), 'name'));
    }

    public function test_deleting_a_project_without_images_works(): void
    {
        $this->actingAs($this->owner)->delete("/admin/projects/{$this->project->id}")
            ->assertRedirect('/admin')->assertSessionHas('status', '프로젝트를 삭제했습니다.');
        $this->assertNull($this->project->fresh());
    }

    public function test_create_screen_explains_images_come_after_saving(): void
    {
        $this->actingAs($this->owner)->get('/admin/projects/create')->assertSee('올리기 버튼으로 올리는 폼은 먼저 저장한 뒤');
    }
}
