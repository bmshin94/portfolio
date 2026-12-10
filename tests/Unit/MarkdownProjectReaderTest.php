<?php

namespace Tests\Unit;

use App\Content\MarkdownProjectReader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MarkdownProjectReaderTest extends TestCase
{
    private ?string $dir = null;

    protected function tearDown(): void
    {
        if ($this->dir !== null) {
            File::deleteDirectory($this->dir);
        }

        parent::tearDown();
    }

    private function fixtures(): array
    {
        return (new MarkdownProjectReader(base_path('tests/fixtures/content/projects')))->read();
    }

    /**
     * 머리말을 받아 임시 파일 하나를 읽고 그 프로젝트 배열을 돌려준다.
     */
    private function one(string $frontMatter): array
    {
        $this->dir ??= storage_path('framework/testing/reader-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        File::put($this->dir.'/one.md', "---\ntitle: 제목\ntype: personal\nsummary: 요약\n{$frontMatter}\n---\n본문");

        return (new MarkdownProjectReader($this->dir))->read()['projects'][0];
    }

    public function test_reads_valid_files_including_drafts_and_reports_skipped(): void
    {
        $result = $this->fixtures();

        $this->assertEqualsCanonicalizing(['alpha', 'beta', 'draft'], array_column($result['projects'], 'slug'));
        $this->assertEqualsCanonicalizing(['broken.md', 'no-title.md', 'Bad_Name.md'], array_column($result['skipped'], 'file'));
    }

    public function test_fields_are_parsed_and_body_stays_markdown(): void
    {
        $alpha = collect($this->fixtures()['projects'])->firstWhere('slug', 'alpha');

        $this->assertSame('company', $alpha['type']);
        $this->assertSame(['PHP', 'MySQL'], $alpha['stack']);
        $this->assertSame('정산 오류 0건', $alpha['result']);
        $this->assertSame(2, $alpha['sort_order']);
        $this->assertTrue($alpha['featured']);
        $this->assertTrue($alpha['published']);
        $this->assertStringContainsString('## 문제', $alpha['body']);
        $this->assertStringNotContainsString('title:', $alpha['body']);
    }

    public function test_keys_match_the_model_and_drafts_are_marked(): void
    {
        $projects = collect($this->fixtures()['projects']);

        $this->assertEqualsCanonicalizing(
            (new \App\Models\Project)->getFillable(),
            array_keys($projects->firstWhere('slug', 'beta')),
        );
        $this->assertFalse($projects->firstWhere('slug', 'draft')['published']);
        $this->assertSame(100, $projects->firstWhere('slug', 'draft')['sort_order']);
    }

    public function test_invalid_files_are_logged(): void
    {
        Log::spy();

        $this->fixtures();

        Log::shouldHaveReceived('warning')->times(3); // broken, no-title, Bad_Name
    }

    public function test_missing_directory_yields_empty_result(): void
    {
        $this->assertSame(
            ['projects' => [], 'skipped' => []],
            (new MarkdownProjectReader(base_path('tests/fixtures/does-not-exist')))->read(),
        );
    }

    public function test_number_like_and_date_like_values_are_kept_as_typed(): void
    {
        $p = $this->one("period: 2025.10\nresult: 2025-03-01\nrole: 100");

        $this->assertSame('2025.10', $p['period']);
        $this->assertSame('2025-03-01', $p['result']);
        $this->assertSame('100', $p['role']);
    }

    public function test_quoted_values_and_trailing_comments_are_read_normally(): void
    {
        $p = $this->one("period: \"2025.10\" # 한 달\nrole: '백엔드: 설계'");

        $this->assertSame('2025.10', $p['period']);
        $this->assertSame('백엔드: 설계', $p['role']);
    }

    public function test_values_longer_than_the_admin_form_allows_are_skipped(): void
    {
        $this->dir = storage_path('framework/testing/reader-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        $write = fn (string $slug, string $extra) => File::put("{$this->dir}/{$slug}.md", "---\ntype: personal\n{$extra}\n---\n본문");

        $write('ok-150', 'title: '.str_repeat('가', 150)."\nsummary: 요약");
        $write('long-title', 'title: '.str_repeat('가', 151)."\nsummary: 요약");
        $write('long-summary', "title: 제목\nsummary: ".str_repeat('a', 256));
        $write('long-role', "title: 제목\nsummary: 요약\nrole: ".str_repeat('나', 256));
        $write('long-stack', "title: 제목\nsummary: 요약\nstack: [".implode(', ', array_fill(0, 200, 'Laravel')).']');
        $write(str_repeat('a', 101), "title: 제목\nsummary: 요약");

        $result = (new MarkdownProjectReader($this->dir))->read();

        $this->assertSame(['ok-150'], array_column($result['projects'], 'slug'));
        $this->assertCount(5, $result['skipped']);
        $reasons = array_column($result['skipped'], 'reason', 'file');
        $this->assertStringContainsString('title', $reasons['long-title.md']);
        $this->assertStringContainsString('150자', $reasons['long-title.md']);
        $this->assertStringContainsString('summary', $reasons['long-summary.md']);
        $this->assertStringContainsString('role', $reasons['long-role.md']);
        $this->assertStringContainsString('stack', $reasons['long-stack.md']);
    }

    public function test_yes_no_and_quoted_booleans(): void
    {
        $this->assertFalse($this->one('published: no')['published']);
        $this->assertFalse($this->one('published: "false"')['published']);
        $this->assertTrue($this->one('featured: yes')['featured']);
    }
}
