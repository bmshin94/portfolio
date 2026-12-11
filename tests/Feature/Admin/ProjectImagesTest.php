<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProjectImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $uploads;

    /** @var array<string, string> */
    private array $valid = [
        'title' => '쇼핑몰',
        'slug' => 'shop',
        'type' => 'company',
        'summary' => '요약',
        'published' => '1',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploads = storage_path('framework/testing/uploads-'.uniqid());
        config(['portfolio.uploads_path' => $this->uploads]);
        $this->owner = User::create(['email' => 'me@example.com', 'password' => 'password1']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploads);

        parent::tearDown();
    }

    private function project(string $slug = 'shop'): Project
    {
        return Project::create(['slug' => $slug, 'title' => '쇼핑몰', 'type' => 'company', 'summary' => '요약']);
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 30);
    }

    /**
     * 파일 없이 행만 만든 사진.
     */
    private function row(Project $project, int $order, string $alt = ''): ProjectImage
    {
        return $project->images()->create(['filename' => str_pad((string) $order, 20, 'x').'.png', 'sort_order' => $order, 'alt' => $alt]);
    }

    private function fileOf(ProjectImage $image): string
    {
        return $this->uploads."/projects/{$image->project_id}/{$image->filename}";
    }

    public function test_create_form_has_attachment_field_and_no_drag_drop(): void
    {
        $this->actingAs($this->owner)->get('/admin/projects/create')
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('첨부 이미지')
            ->assertDontSee('data-upload-url', false)
            ->assertDontSee('upload_key', false);
    }

    public function test_store_with_two_images_saves_them(): void
    {
        $this->actingAs($this->owner)
            ->post('/admin/projects', $this->valid + ['images' => [$this->png(), $this->png('b.png')]])
            ->assertRedirect('/admin')->assertSessionHasNoErrors();

        $project = Project::where('slug', 'shop')->firstOrFail();
        $this->assertCount(2, $project->images);

        foreach ($project->images as $image) {
            $this->assertFileExists($this->fileOf($image));
        }
    }

    public function test_update_adds_renames_and_removes(): void
    {
        $project = $this->project();
        app(\App\Content\ProjectAttachments::class)->add($project, [$this->png(), $this->png('b.png')]);
        [$a, $b] = $project->images()->get()->all();

        $this->actingAs($this->owner)
            ->put("/admin/projects/{$project->id}", $this->valid + [
                'image_alt' => [$a->id => '첫 화면', $b->id => ''],
                'remove_images' => [$b->id],
                'images' => [$this->png('c.png')],
            ])
            ->assertRedirect('/admin')->assertSessionHasNoErrors();

        $this->assertSame('첫 화면', $a->fresh()->alt);
        $this->assertNull($b->fresh());
        $this->assertFileDoesNotExist($this->fileOf($b));
        $this->assertSame([1, 2], $project->images()->pluck('sort_order')->all());
    }

    public function test_clearing_a_description_saves_it_empty(): void
    {
        $project = $this->project();
        $image = $this->row($project, 1, '옛 설명');

        $this->actingAs($this->owner)
            ->put("/admin/projects/{$project->id}", $this->valid + ['image_alt' => [$image->id => '']])
            ->assertRedirect('/admin')->assertSessionHasNoErrors();

        $this->assertSame('', $image->fresh()->alt);
    }

    public function test_foreign_image_ids_are_ignored(): void
    {
        $project = $this->project();
        $other = $this->project('other');
        $theirs = $this->row($other, 1, '남의 사진');

        $this->actingAs($this->owner)
            ->put("/admin/projects/{$project->id}", $this->valid + [
                'image_alt' => [$theirs->id => '바꿈'],
                'remove_images' => [$theirs->id],
            ])
            ->assertRedirect('/admin');

        $this->assertSame('남의 사진', $theirs->fresh()->alt);
    }

    public function test_disguised_svg_big_and_too_many_files_are_rejected(): void
    {
        $cases = [
            'images.0' => [UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;')],
            'images.1' => [$this->png(), UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
            'images.0 ' => [UploadedFile::fake()->image('big.png')->size(5121)],
            'images' => array_map(fn ($i) => $this->png("{$i}.png"), range(1, 11)),
        ];

        foreach ($cases as $key => $files) {
            $this->actingAs($this->owner)
                ->post('/admin/projects', $this->valid + ['images' => $files])
                ->assertSessionHasErrors(trim($key));
        }

        $this->assertSame(0, Project::count());
        $this->assertSame(0, ProjectImage::count());
        $this->assertDirectoryDoesNotExist($this->uploads);
    }

    public function test_error_messages_are_korean(): void
    {
        $this->actingAs($this->owner)
            ->post('/admin/projects', $this->valid + ['images' => array_map(fn ($i) => $this->png("{$i}.png"), range(1, 11))])
            ->assertSessionHasErrors(['images' => '사진은 한 번에 10장까지 올릴 수 있습니다.']);

        $this->post('/admin/projects', $this->valid + ['images' => [UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;')]])
            ->assertSessionHasErrors(['images.0' => 'jpg, png, webp, gif 이미지만 올릴 수 있습니다.']);

        $this->post('/admin/projects', $this->valid + ['images' => [UploadedFile::fake()->image('big.png')->size(5121)]])
            ->assertSessionHasErrors(['images.0' => '사진은 한 장에 5MB까지 올릴 수 있습니다.']);
    }

    public function test_project_limit_counts_removed_images(): void
    {
        $project = $this->project();
        foreach (range(1, 30) as $i) {
            $this->row($project, $i);
        }
        $first = $project->images()->first();

        $this->actingAs($this->owner)
            ->put("/admin/projects/{$project->id}", $this->valid + ['images' => [$this->png()]])
            ->assertSessionHasErrors(['images' => '사진은 프로젝트 하나에 30장까지 둘 수 있습니다. (지금 30장)']);
        $this->assertSame(30, $project->images()->count());

        $this->put("/admin/projects/{$project->id}", $this->valid + ['images' => [$this->png()], 'remove_images' => [$first->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame(30, $project->images()->count());
        $this->assertNull($first->fresh());
    }

    public function test_validation_error_elsewhere_asks_to_reselect_and_saves_nothing(): void
    {
        $this->actingAs($this->owner)
            ->from('/admin/projects/create')
            ->followingRedirects()
            ->post('/admin/projects', ['title' => ''] + $this->valid + ['images' => [$this->png()]])
            ->assertSee('제목을 입력해 주세요.')
            ->assertSee('사진은 다시 골라 주세요.');

        $this->assertSame(0, ProjectImage::count());

        // 사진을 고르지 않았으면 안내하지 않는다.
        $this->from('/admin/projects/create')->followingRedirects()
            ->post('/admin/projects', ['title' => ''] + $this->valid)
            ->assertDontSee('사진은 다시 골라 주세요.');
    }

    public function test_edit_lists_images_with_alt_and_delete_checkbox(): void
    {
        $project = $this->project();
        $image = $this->row($project, 1, '첫 화면');

        $this->actingAs($this->owner)->get("/admin/projects/{$project->id}/edit")
            ->assertOk()
            ->assertSee('name="image_alt['.$image->id.']"', false)
            ->assertSee('value="첫 화면"', false)
            ->assertSee('name="remove_images[]" value="'.$image->id.'"', false)
            ->assertSee($image->url(), false);

        $empty = $this->project('empty');
        $this->get("/admin/projects/{$empty->id}/edit")->assertSee('아직 첨부한 사진이 없습니다.');
    }

    public function test_old_upload_routes_are_gone(): void
    {
        $project = $this->project();

        $this->actingAs($this->owner)->post('/admin/uploads', ['image' => $this->png()])->assertNotFound();
        $this->post("/admin/projects/{$project->id}/images", ['image' => $this->png()])->assertNotFound();
    }

    public function test_guest_cannot_post_images(): void
    {
        $this->post('/admin/projects', $this->valid + ['images' => [$this->png()]])->assertRedirect('/admin/login');
        $this->assertDirectoryDoesNotExist($this->uploads);
    }

    public function test_deleting_a_project_removes_its_images(): void
    {
        $project = $this->project();
        app(\App\Content\ProjectAttachments::class)->add($project, [$this->png()]);
        $image = $project->images()->first();

        $this->actingAs($this->owner)->delete("/admin/projects/{$project->id}")->assertRedirect('/admin');

        $this->assertSame(0, ProjectImage::count());
        $this->assertFileDoesNotExist($this->fileOf($image));
    }
}
