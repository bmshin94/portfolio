<?php

namespace Tests\Unit;

use App\Content\ProjectAttachments;
use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProjectAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    private string $uploads;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploads = storage_path('framework/testing/uploads-'.uniqid());
        config(['portfolio.uploads_path' => $this->uploads]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploads);

        parent::tearDown();
    }

    private function project(string $slug = 'mine'): Project
    {
        return Project::create(['slug' => $slug, 'title' => 'M', 'type' => 'company', 'summary' => 's']);
    }

    private function attachments(): ProjectAttachments
    {
        return app(ProjectAttachments::class);
    }

    public function test_add_saves_files_and_rows_in_order(): void
    {
        $project = $this->project();
        $this->attachments()->add($project, [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')]);

        $images = $project->images()->get();
        $this->assertCount(2, $images);
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        $this->assertSame(['', ''], $images->pluck('alt')->all());

        foreach ($images as $image) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]{20}\.png$/', $image->filename);
            $this->assertFileExists($this->uploads."/projects/{$project->id}/{$image->filename}");
        }

        $this->attachments()->add($project, [UploadedFile::fake()->image('c.png')]);
        $this->assertSame([1, 2, 3], $project->images()->pluck('sort_order')->all());
    }

    public function test_images_relation_is_ordered(): void
    {
        $project = $this->project();
        $project->images()->create(['filename' => 'a.png', 'sort_order' => 3]);
        $project->images()->create(['filename' => 'b.png', 'sort_order' => 1]);

        $this->assertSame([1, 3], $project->images()->pluck('sort_order')->all());
    }

    public function test_update_alts_only_touches_this_projects_images(): void
    {
        $project = $this->project();
        $other = $this->project('other');
        $mine = $project->images()->create(['filename' => 'a.png', 'sort_order' => 1]);
        $theirs = $other->images()->create(['filename' => 'b.png', 'sort_order' => 1, 'alt' => '남의 사진']);

        $this->attachments()->updateAlts($project, [
            $mine->id => '  메인 화면 ',
            $theirs->id => '바꿈',
            'x' => ['배열'],
        ]);

        $this->assertSame('메인 화면', $mine->fresh()->alt);
        $this->assertSame('남의 사진', $theirs->fresh()->alt);
    }

    public function test_remove_deletes_file_and_row_and_ignores_foreign_ids(): void
    {
        $project = $this->project();
        $other = $this->project('other');
        $this->attachments()->add($project, [UploadedFile::fake()->image('a.png')]);
        $this->attachments()->add($other, [UploadedFile::fake()->image('b.png')]);
        $mine = $project->images()->first();
        $theirs = $other->images()->first();
        $gone = $project->images()->create(['filename' => str_repeat('z', 20).'.png', 'sort_order' => 9]);

        $this->attachments()->remove($project, [$mine->id, $theirs->id, $gone->id]);

        $this->assertSame(0, $project->images()->count());
        $this->assertFileDoesNotExist($this->uploads."/projects/{$project->id}/{$mine->filename}");
        $this->assertNotNull($theirs->fresh());
        $this->assertFileExists($this->uploads."/projects/{$other->id}/{$theirs->filename}");
    }

    public function test_url(): void
    {
        $project = $this->project();
        $image = $project->images()->create(['filename' => 'abc.png', 'sort_order' => 1]);

        $this->assertSame("/uploads/projects/{$project->id}/abc.png", $image->url());
    }
}
