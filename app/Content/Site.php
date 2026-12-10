<?php

namespace App\Content;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * 이름, 소개, 기술, 경력처럼 사이트 주인이 직접 고치는 내용을
 * YAML 파일 하나에서 읽는다.
 */
final class Site
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function __construct(private readonly string $path) {}

    /**
     * 점 표기 키로 값을 읽는다. 예: get('career.0.company')
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->data ??= $this->load(), $key, $default);
    }

    /**
     * 글자 값을 읽는다. 목록처럼 글자가 아닌 값이 적혀 있으면 $default.
     */
    public function text(string $key, string $default = ''): string
    {
        $value = $this->get($key);

        return is_scalar($value) && ! is_bool($value) ? trim((string) $value) : $default;
    }

    /**
     * 글자 목록을 읽는다. 값 하나만 적혀 있으면 한 칸짜리 목록으로 본다.
     *
     * @return list<string>
     */
    public function list(string $key): array
    {
        return self::strings($this->get($key));
    }

    /**
     * 경력처럼 여러 항목으로 된 목록을 읽는다. 형식이 틀린 항목은 뺀다.
     *
     * @return list<array<string, mixed>>
     */
    public function items(string $key): array
    {
        $value = $this->get($key);

        return array_values(array_filter(is_array($value) ? $value : [], 'is_array'));
    }

    /**
     * @return list<string>
     */
    public static function strings(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];

        return array_values(array_map(
            fn ($item) => trim((string) $item),
            array_filter($values, fn ($item) => is_scalar($item) && ! is_bool($item) && trim((string) $item) !== ''),
        ));
    }

    /**
     * 글자 값에서 *별표로 감싼 부분*을 강조 표시로 바꾼다.
     */
    public function emphasized(string $key): HtmlString
    {
        $text = e($this->text($key));

        return new HtmlString((string) preg_replace('/\*(.+?)\*/u', '<em>$1</em>', $text));
    }

    /**
     * @return array<string, mixed>
     */
    private function load(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        try {
            $data = Yaml::parseFile($this->path);

            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            Log::warning('사이트 정보 파일을 읽지 못했습니다: '.basename($this->path), ['reason' => $e->getMessage()]);

            return [];
        }
    }
}
