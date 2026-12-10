<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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

    public function test_a_too_long_file_is_reported_and_the_rest_are_still_imported(): void
    {
        $dir = storage_path('framework/testing/import-'.uniqid());
        File::ensureDirectoryExists($dir);
        File::put("{$dir}/a-first.md", "---\ntitle: 첫 글\ntype: personal\nsummary: 요약\n---\n본문");
        File::put("{$dir}/b-long.md", "---\ntitle: ".str_repeat('가', 300)."\ntype: personal\nsummary: 요약\n---\n본문");
        File::put("{$dir}/c-last.md", "---\ntitle: 마지막 글\ntype: personal\nsummary: 요약\n---\n본문");

        try {
            $this->artisan('portfolio:import-projects', ['--path' => $dir])
                ->expectsOutputToContain('b-long.md')
                ->expectsOutputToContain('가져옴 2개, 이미 있어 건너뜀 0개, 형식 오류 1개')
                ->assertExitCode(0);
        } finally {
            File::deleteDirectory($dir);
        }

        $this->assertEqualsCanonicalizing(['a-first', 'c-last'], Project::pluck('slug')->all());
    }

    public function test_a_database_error_on_one_file_does_not_stop_the_import(): void
    {
        // 다른 경로로 이미 같은 주소가 들어가는 상황처럼, 저장 중 DB 오류가 나도 나머지는 계속 가져온다.
        Project::creating(function (Project $p) {
            if ($p->slug === 'beta') {
                throw new \RuntimeException('DB 오류 흉내');
            }
        });

        $this->artisan('portfolio:import-projects')
            ->expectsOutputToContain('beta.md')
            ->expectsOutputToContain('가져옴 2개, 이미 있어 건너뜀 0개, 형식 오류 3개, 저장 실패 1개')
            ->assertExitCode(0);

        $this->assertEqualsCanonicalizing(['alpha', 'draft'], Project::pluck('slug')->all());
    }

    public function test_path_option_reads_another_folder(): void
    {
        $this->artisan('portfolio:import-projects', ['--path' => base_path('tests/fixtures/does-not-exist')])
            ->expectsOutputToContain('가져옴 0개, 이미 있어 건너뜀 0개, 형식 오류 0개')
            ->assertExitCode(0);
    }
}
