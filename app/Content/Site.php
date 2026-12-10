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
     * 글자 값에서 *별표로 감싼 부분*을 강조 표시로 바꾼다.
     */
    public function emphasized(string $key): HtmlString
    {
        $text = e((string) $this->get($key, ''));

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
