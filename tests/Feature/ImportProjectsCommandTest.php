<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportProjectsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_projects_and_is_safe_to_repeat(): void
    {
        $this->artisan('portfolio:import-projects')
            ->expectsOutputToContain('broken.md')
            ->expectsOutputToContain('가져옴 3개, 이미 있어 건너뜀 0개, 형식 오류 3개')
            ->assertExitCode(0);

        $this->assertSame(3, Project::count());
        $this->assertFalse(Project::where('slug', 'draft')->value('published'));

        $this->artisan('portfolio:import-projects')
            ->expectsOutputToContain('가져옴 0개, 이미 있어 건너뜀 3개')
            ->assertExitCode(0);

        $this->assertSame(3, Project::count());
    }

    public function test_import_does_not_overwrite_edited_projects(): void
    {
        $this->artisan('portfolio:import-projects');
        Project::where('slug', 'alpha')->update(['title' => '고친 제목']);
        $this->artisan('portfolio:import-projects');

        $this->assertSame('고친 제목', Project::where('slug', 'alpha')->value('title'));
    }

    public function test_imported_body_is_rendered_from_markdown(): void
    {
        $this->artisan('portfolio:import-projects');

        $alpha = Project::where('slug', 'alpha')->firstOrFail();
        $this->assertSame(['PHP', 'MySQL'], $alpha->stack);
        $this->assertStringContainsString('<h2>문제</h2>', $alpha->bodyHtml);
    }

    public function test_path_option_reads_another_folder(): void
    {
        $this->artisan('portfolio:import-projects', ['--path' => base_path('tests/fixtures/does-not-exist')])
            ->expectsOutputToContain('가져옴 0개, 이미 있어 건너뜀 0개, 형식 오류 0개')
            ->assertExitCode(0);
    }
}
