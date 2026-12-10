<?php

namespace Tests\Unit;

use App\Content\ProjectType;
use App\Models\Project;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_scopes_hide_drafts_and_order_by_sort_order_then_slug(): void
    {
        Project::create(['slug' => 'b', 'title' => 'B', 'type' => 'company', 'summary' => 's', 'sort_order' => 2]);
        Project::create(['slug' => 'c', 'title' => 'C', 'type' => 'personal', 'summary' => 's', 'sort_order' => 1]);
        Project::create(['slug' => 'a', 'title' => 'A', 'type' => 'personal', 'summary' => 's', 'sort_order' => 1, 'featured' => true]);
        Project::create(['slug' => 'd', 'title' => 'D', 'type' => 'company', 'summary' => 's', 'published' => false, 'featured' => true]);

        $this->assertSame(['a', 'c', 'b'], Project::published()->ordered()->pluck('slug')->all());
        $this->assertSame(['a'], Project::published()->featured()->pluck('slug')->all());
    }

    public function test_casts_defaults_and_body_html(): void
    {
        $p = Project::create(['slug' => 'x', 'title' => 'X', 'type' => 'freelance', 'summary' => 's', 'stack' => ['PHP', 'MySQL'], 'body' => "## 문제\n\n본문"])->fresh();

        $this->assertSame(ProjectType::Freelance, $p->type);
        $this->assertSame(['PHP', 'MySQL'], $p->stack);
        $this->assertTrue($p->published);
        $this->assertFalse($p->featured);
        $this->assertSame(100, $p->sort_order);
        $this->assertSame('', $p->period);
        $this->assertStringContainsString('<h2>문제</h2>', $p->bodyHtml);
    }

    public function test_missing_stack_and_body_are_safe(): void
    {
        $p = Project::create(['slug' => 'y', 'title' => 'Y', 'type' => 'company', 'summary' => 's'])->fresh();

        $this->assertSame([], $p->stack);
        $this->assertSame('', $p->bodyHtml);
    }

    public function test_slug_must_be_unique(): void
    {
        Project::create(['slug' => 'dup', 'title' => 'A', 'type' => 'company', 'summary' => 's']);
        $this->expectException(UniqueConstraintViolationException::class);
        Project::create(['slug' => 'dup', 'title' => 'B', 'type' => 'company', 'summary' => 's']);
    }
}
