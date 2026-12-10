<?php

namespace Tests\Unit;

use App\Content\ProjectRepository;
use App\Content\ProjectType;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProjectRepositoryTest extends TestCase
{
    private function repo(?string $dir = null): ProjectRepository
    {
        return new ProjectRepository($dir ?? base_path('tests/fixtures/content/projects'));
    }

    public function test_all_returns_only_valid_published_projects_in_order(): void
    {
        $this->assertSame(['beta', 'alpha'], $this->repo()->all()->pluck('slug')->all());
    }

    public function test_project_fields_are_parsed(): void
    {
        $p = $this->repo()->find('alpha');

        $this->assertSame(ProjectType::Company, $p->type);
        $this->assertSame('회사', $p->type->label());
        $this->assertSame(['PHP', 'MySQL'], $p->stack);
        $this->assertSame('정산 오류 0건', $p->result);
        $this->assertTrue($p->featured);
        $this->assertStringContainsString('<h2>문제</h2>', $p->bodyHtml);
    }

    public function test_featured_and_of_type_filter(): void
    {
        $this->assertSame(['alpha'], $this->repo()->featured()->pluck('slug')->all());
        $this->assertSame(['beta'], $this->repo()->ofType(ProjectType::Freelance)->pluck('slug')->all());
    }

    public function test_invalid_files_are_skipped_and_logged(): void
    {
        Log::spy();

        $this->repo()->all();

        Log::shouldHaveReceived('warning')->times(3); // broken, no-title, Bad_Name
    }

    public function test_find_rejects_unsafe_unknown_and_unpublished_slugs(): void
    {
        foreach (['../.env', '..%2F.env', 'Alpha', 'draft', 'nope', ''] as $slug) {
            $this->assertNull($this->repo()->find($slug), $slug);
        }
    }

    public function test_missing_directory_yields_empty_collection(): void
    {
        $this->assertCount(0, $this->repo(base_path('tests/fixtures/does-not-exist'))->all());
    }
}
