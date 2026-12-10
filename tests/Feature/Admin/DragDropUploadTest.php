<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 본문 칸에 이미지를 끌어다 놓거나 붙여 넣을 때 자바스크립트가 부르는 주소들.
 */
class DragDropUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        config(['portfolio.uploads_path' => storage_path('framework/testing/uploads-'.uniqid())]);
        $this->owner = User::create(['email' => 'me@example.com', 'password' => 'password1']);
        $this->key = str_repeat('k', 32);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('portfolio.uploads_path'));

        parent::tearDown();
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 30);
    }

    private function uploads(string $path = ''): string
    {
        return config('portfolio.uploads_path').($path === '' ? '' : '/'.$path);
    }

    public function test_existing_project_upload_answers_with_json(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);

        $res = $this->actingAs($this->owner)
            ->postJson("/admin/projects/{$p->id}/images", ['image' => $this->png()])
            ->assertCreated()
            ->assertJsonStructure(['url', 'markdown']);

        $this->assertMatchesRegularExpression("#^/uploads/projects/{$p->id}/[a-z0-9]{20}\\.png$#", $res->json('url'));
        $this->assertSame('![설명]('.$res->json('url').')', $res->json('markdown'));
        $this->assertFileExists($this->uploads(ltrim(substr($res->json('url'), strlen('/uploads/')), '/')));
    }

    public function test_existing_project_upload_also_answers_what_the_image_list_needs(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);

        $res = $this->actingAs($this->owner)
            ->postJson("/admin/projects/{$p->id}/images", ['image' => $this->png()])
            ->assertCreated();

        $name = basename($res->json('url'));
        $res->assertJsonPath('name', $name)
            ->assertJsonPath('delete_url', route('admin.projects.images.destroy', [$p, $name]));
    }

    public function test_temporary_upload_has_no_delete_url(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/admin/uploads', ['upload_key' => $this->key, 'image' => $this->png()])
            ->assertCreated()
            ->assertJsonMissingPath('delete_url');
    }

    public function test_edit_screen_has_an_image_list_and_a_row_template_even_when_empty(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);

        $this->actingAs($this->owner)->get("/admin/projects/{$p->id}/edit")
            ->assertSee('data-image-list', false)
            ->assertSee('<template id="image-item-template">', false)
            ->assertSee('data-image-empty', false)
            ->assertSee('아직 올린 이미지가 없습니다.');

        $this->get('/admin/projects/create')->assertDontSee('image-item-template', false);
    }

    public function test_json_upload_errors_are_korean_422(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);

        $this->actingAs($this->owner)
            ->postJson("/admin/projects/{$p->id}/images", ['image' => UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;')])
            ->assertStatus(422)
            ->assertJsonPath('errors.image.0', 'jpg, png, webp, gif 이미지만 올릴 수 있습니다.');

        $this->postJson('/admin/uploads', ['upload_key' => $this->key, 'image' => UploadedFile::fake()->image('big.png')->size(5121)])
            ->assertStatus(422)
            ->assertJsonPath('errors.image.0', '이미지는 5MB까지 올릴 수 있습니다.');
    }

    public function test_guest_cannot_use_the_temporary_upload(): void
    {
        $this->postJson('/admin/uploads', ['upload_key' => $this->key, 'image' => $this->png()])->assertUnauthorized();
        $this->post('/admin/uploads', ['upload_key' => $this->key, 'image' => $this->png()])->assertRedirect('/admin/login');
        $this->assertDirectoryDoesNotExist($this->uploads());
    }

    public function test_temporary_upload_goes_to_the_forms_own_folder(): void
    {
        $res = $this->actingAs($this->owner)
            ->postJson('/admin/uploads', ['upload_key' => $this->key, 'image' => $this->png()])
            ->assertCreated();

        $this->assertMatchesRegularExpression("#^/uploads/tmp/{$this->key}/[a-z0-9]{20}\\.png$#", $res->json('url'));
        $this->assertFileExists($this->uploads(substr($res->json('url'), strlen('/uploads/'))));
    }

    public function test_tampered_upload_keys_are_rejected(): void
    {
        foreach (['../../evil', str_repeat('A', 32), 'short', ['x']] as $key) {
            $this->actingAs($this->owner)
                ->postJson('/admin/uploads', ['upload_key' => $key, 'image' => $this->png()])
                ->assertStatus(422);
        }
        $this->assertDirectoryDoesNotExist($this->uploads());
    }

    public function test_saving_a_new_project_moves_its_temporary_images_and_fixes_the_body(): void
    {
        $this->actingAs($this->owner);
        $url = $this->postJson('/admin/uploads', ['upload_key' => $this->key, 'image' => $this->png()])->json('url');
        $other = str_repeat('o', 32);
        $otherUrl = $this->postJson('/admin/uploads', ['upload_key' => $other, 'image' => $this->png()])->json('url');

        $this->post('/admin/projects', [
            'title' => '새 글', 'slug' => 'new-one', 'type' => 'personal', 'summary' => '요약', 'published' => '1',
            'upload_key' => $this->key,
            'body' => "## 화면\n\n![첫 화면]({$url})\n\n다른 폼의 그림: ![x]({$otherUrl})",
        ])->assertRedirect('/admin');

        $p = Project::where('slug', 'new-one')->firstOrFail();
        $name = basename($url);
        $this->assertStringContainsString("![첫 화면](/uploads/projects/{$p->id}/{$name})", $p->body);
        $this->assertStringNotContainsString("/uploads/tmp/{$this->key}/", $p->body);
        $this->assertFileExists($this->uploads("projects/{$p->id}/{$name}"));
        $this->assertDirectoryDoesNotExist($this->uploads("tmp/{$this->key}"));

        // 다른 폼의 임시 이미지는 건드리지 않는다.
        $this->assertStringContainsString($otherUrl, $p->body);
        $this->assertFileExists($this->uploads("tmp/{$other}/".basename($otherUrl)));
    }

    public function test_saving_without_temporary_images_still_works(): void
    {
        $this->actingAs($this->owner)->post('/admin/projects', [
            'title' => '새 글', 'slug' => 'plain', 'type' => 'personal', 'summary' => '요약', 'upload_key' => $this->key, 'body' => '그림 없음',
        ])->assertRedirect('/admin');

        $this->assertSame('그림 없음', Project::where('slug', 'plain')->value('body'));
    }

    public function test_upload_key_survives_a_validation_error(): void
    {
        $this->actingAs($this->owner)->from('/admin/projects/create')->followingRedirects()
            ->post('/admin/projects', ['title' => '', 'slug' => 'x', 'type' => 'personal', 'summary' => 's', 'upload_key' => $this->key])
            ->assertSee('name="upload_key" value="'.$this->key.'"', false);
    }

    public function test_old_temporary_folders_are_cleaned_up(): void
    {
        $old = $this->uploads('tmp/'.str_repeat('a', 32));
        $fresh = $this->uploads('tmp/'.str_repeat('b', 32));
        File::ensureDirectoryExists($old);
        File::ensureDirectoryExists($fresh);
        File::put("{$old}/x.png", 'x');
        touch($old, time() - 2 * 86400);

        $this->actingAs($this->owner)->postJson('/admin/uploads', ['upload_key' => $this->key, 'image' => $this->png()])->assertCreated();

        $this->assertDirectoryDoesNotExist($old);
        $this->assertDirectoryExists($fresh);
    }

    public function test_forms_carry_what_the_script_needs(): void
    {
        $p = Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'company', 'summary' => 's']);
        $this->actingAs($this->owner);

        $this->get('/admin/projects/create')
            ->assertSee('<meta name="csrf-token"', false)
            ->assertSee('js/admin.js', false)
            ->assertSee('data-upload-url="'.route('admin.uploads.store').'"', false)
            ->assertSeeInOrder(['name="upload_key" value="', '"'], false)
            ->assertSee('끌어다 놓거나 붙여 넣으면 바로 올라가고');

        $this->get("/admin/projects/{$p->id}/edit")
            ->assertSee('data-upload-url="'.route('admin.projects.images.store', $p).'"', false)
            ->assertDontSee('name="upload_key"', false);
    }
}
