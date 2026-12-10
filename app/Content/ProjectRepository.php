<?php

namespace App\Content;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\MarkdownConverter;
use Throwable;

/**
 * 프로젝트 글을 마크다운 파일에서 읽는다.
 *
 * 파일 하나가 프로젝트 하나이고, 파일명(확장자 제외)이 주소가 된다.
 * 형식이 잘못된 파일은 건너뛰고 경고만 남긴다. 글 하나의 실수로
 * 사이트 전체가 멈추면 안 되기 때문이다.
 */
final class ProjectRepository
{
    private const SLUG_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /** @var Collection<int, Project>|null */
    private ?Collection $projects = null;

    public function __construct(private readonly string $directory) {}

    /**
     * 공개된 프로젝트 전체. order 오름차순, 같으면 파일명 순.
     *
     * @return Collection<int, Project>
     */
    public function all(): Collection
    {
        return $this->projects ??= $this->load();
    }

    /**
     * @return Collection<int, Project>
     */
    public function featured(): Collection
    {
        return $this->all()->filter(fn (Project $p) => $p->featured)->values();
    }

    /**
     * @return Collection<int, Project>
     */
    public function ofType(ProjectType $type): Collection
    {
        return $this->all()->filter(fn (Project $p) => $p->type === $type)->values();
    }

    public function find(string $slug): ?Project
    {
        if (preg_match(self::SLUG_PATTERN, $slug) !== 1) {
            return null;
        }

        return $this->all()->first(fn (Project $p) => $p->slug === $slug);
    }

    /**
     * @return Collection<int, Project>
     */
    private function load(): Collection
    {
        $files = is_dir($this->directory)
            ? glob($this->directory.DIRECTORY_SEPARATOR.'*.md') ?: []
            : [];

        $converter = $this->converter();

        return collect($files)
            ->map(fn (string $file) => $this->parse($file, $converter))
            ->filter()
            ->sort(fn (Project $a, Project $b) => [$a->order, $a->slug] <=> [$b->order, $b->slug])
            ->values();
    }

    private function parse(string $file, MarkdownConverter $converter): ?Project
    {
        $slug = basename($file, '.md');

        try {
            if (preg_match(self::SLUG_PATTERN, $slug) !== 1) {
                throw new InvalidArgumentException('파일명은 영문 소문자, 숫자, 하이픈만 쓸 수 있습니다.');
            }

            $rendered = $converter->convert((string) file_get_contents($file));

            $meta = $rendered instanceof RenderedContentWithFrontMatter ? $rendered->getFrontMatter() : null;

            if (! is_array($meta)) {
                throw new InvalidArgumentException('머리말(front matter)이 없습니다.');
            }

            if (($meta['published'] ?? true) === false) {
                return null;
            }

            foreach (['title', 'type', 'summary'] as $key) {
                if (! is_scalar($meta[$key] ?? null) || trim((string) $meta[$key]) === '') {
                    throw new InvalidArgumentException("필수 항목 [{$key}]이 없습니다.");
                }
            }

            $type = ProjectType::tryFrom((string) $meta['type'])
                ?? throw new InvalidArgumentException('type은 company, freelance, personal 중 하나여야 합니다.');

            return new Project(
                slug: $slug,
                title: trim((string) $meta['title']),
                type: $type,
                summary: trim((string) $meta['summary']),
                period: $this->text($meta, 'period'),
                role: $this->text($meta, 'role'),
                stack: $this->strings($meta['stack'] ?? []),
                result: $this->text($meta, 'result'),
                featured: ($meta['featured'] ?? false) === true,
                order: is_numeric($meta['order'] ?? null) ? (int) $meta['order'] : 100,
                bodyHtml: $rendered->getContent(),
            );
        } catch (Throwable $e) {
            Log::warning('프로젝트 파일을 건너뜁니다: '.basename($file), ['reason' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function text(array $meta, string $key): string
    {
        return is_scalar($meta[$key] ?? null) ? trim((string) $meta[$key]) : '';
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $value): array
    {
        return collect(is_array($value) ? $value : [$value])
            ->filter(fn ($item) => is_scalar($item) && trim((string) $item) !== '')
            ->map(fn ($item) => trim((string) $item))
            ->values()
            ->all();
    }

    private function converter(): MarkdownConverter
    {
        // 글을 쓰는 사람이 사이트 주인이므로 본문의 HTML은 그대로 둔다.
        $environment = new Environment(['html_input' => 'allow']);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new FrontMatterExtension);

        return new MarkdownConverter($environment);
    }
}
