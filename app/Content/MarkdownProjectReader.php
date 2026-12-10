<?php

namespace App\Content;

use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use League\CommonMark\Extension\FrontMatter\Data\SymfonyYamlFrontMatterParser;
use League\CommonMark\Extension\FrontMatter\FrontMatterParser;
use Throwable;

/**
 * content/projects/*.md 파일을 읽어 DB에 넣을 수 있는 배열로 바꾼다.
 * php artisan portfolio:import-projects 가 쓴다. 사이트는 더 이상 이 폴더를 직접 읽지 않는다.
 *
 * 파일 하나가 프로젝트 하나이고, 파일명(확장자 제외)이 주소가 된다.
 * 형식이 잘못된 파일은 건너뛰고 이유를 알려 준다.
 */
final class MarkdownProjectReader
{
    private const SLUG_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /**
     * 관리 화면의 입력 제한과 같은 글자 수 제한. 넘으면 DB에 넣지 않고 형식 오류로 알려 준다.
     * (넣어 두면 관리 화면에서 고쳐 저장할 수 없고, MySQL에서는 저장 자체가 실패한다.)
     */
    private const MAX_LENGTHS = [
        'title' => 150,
        'summary' => 255,
        'period' => 255,
        'role' => 255,
        'result' => 255,
        'stack' => 500,
        'body' => 100000,
    ];

    public function __construct(private readonly string $directory) {}

    /**
     * @return array{projects: list<array<string, mixed>>, skipped: list<array{file: string, reason: string}>}
     */
    public function read(): array
    {
        $files = is_dir($this->directory)
            ? glob($this->directory.DIRECTORY_SEPARATOR.'*.md') ?: []
            : [];
        sort($files);

        $projects = [];
        $skipped = [];

        foreach ($files as $file) {
            try {
                $projects[] = $this->parse($file);
            } catch (Throwable $e) {
                Log::warning('프로젝트 파일을 건너뜁니다: '.basename($file), ['reason' => $e->getMessage()]);
                $skipped[] = ['file' => basename($file), 'reason' => $e->getMessage()];
            }
        }

        return ['projects' => $projects, 'skipped' => $skipped];
    }

    /**
     * @return array<string, mixed>
     */
    private function parse(string $file): array
    {
        $slug = basename($file, '.md');

        if (preg_match(self::SLUG_PATTERN, $slug) !== 1 || strlen($slug) > 100) {
            throw new InvalidArgumentException('파일명은 영문 소문자, 숫자, 하이픈만 쓸 수 있습니다.');
        }

        $source = (string) file_get_contents($file);
        $parsed = (new FrontMatterParser(new SymfonyYamlFrontMatterParser))->parse($source);
        $meta = $parsed->getFrontMatter();

        if (! is_array($meta)) {
            throw new InvalidArgumentException('머리말(front matter)이 없습니다.');
        }

        $meta = $this->restoreTypedText($meta, $source);

        foreach (['title', 'type', 'summary'] as $key) {
            if (! is_scalar($meta[$key] ?? null) || trim((string) $meta[$key]) === '') {
                throw new InvalidArgumentException("필수 항목 [{$key}]이 없습니다.");
            }
        }

        $type = ProjectType::tryFrom((string) $meta['type'])
            ?? throw new InvalidArgumentException('type은 company, freelance, personal 중 하나여야 합니다.');

        $body = trim($parsed->getContent());

        $project = [
            'slug' => $slug,
            'title' => trim((string) $meta['title']),
            'type' => $type->value,
            'summary' => trim((string) $meta['summary']),
            'period' => $this->text($meta, 'period'),
            'role' => $this->text($meta, 'role'),
            'stack' => $this->strings($meta['stack'] ?? []),
            'result' => $this->text($meta, 'result'),
            'body' => $body === '' ? null : $body,
            'featured' => $this->bool($meta['featured'] ?? null, false),
            'published' => $this->bool($meta['published'] ?? null, true),
            'sort_order' => is_numeric($meta['order'] ?? null) ? (int) $meta['order'] : 100,
        ];

        $this->checkLengths($project);

        return $project;
    }

    /**
     * @param  array<string, mixed>  $project
     */
    private function checkLengths(array $project): void
    {
        foreach (self::MAX_LENGTHS as $key => $max) {
            // 사용 기술은 관리 화면처럼 쉼표로 이은 글자 수로 센다.
            $text = $key === 'stack' ? implode(', ', $project['stack']) : (string) $project[$key];

            if (mb_strlen($text) > $max) {
                throw new InvalidArgumentException("[{$key}]은 {$max}자까지 쓸 수 있습니다. (지금 ".mb_strlen($text).'자)');
            }
        }
    }

    /**
     * YAML은 따옴표 없는 2025.10 을 숫자 2025.1 로, 2025-03-01 을 날짜로 읽는다.
     * 글자로 쓰이는 항목은 주인이 적은 그대로 보여 주기 위해 원문에서 다시 읽는다.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function restoreTypedText(array $meta, string $source): array
    {
        foreach (['title', 'summary', 'period', 'role', 'result'] as $key) {
            if (! is_int($meta[$key] ?? null) && ! is_float($meta[$key] ?? null)) {
                continue;
            }

            if (preg_match('/^'.$key.':[ \t]*(.*?)[ \t]*(?:[ \t]#.*)?$/mu', $source, $found) === 1 && $found[1] !== '') {
                $meta[$key] = $found[1];
            }
        }

        return $meta;
    }

    /**
     * true/false 뿐 아니라 yes/no, "true"/"false" 처럼 적은 값도 받아들인다.
     */
    private function bool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return is_scalar($value)
            ? (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default)
            : $default;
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
}
