<?php

namespace App\Content;

use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * 프로젝트마다 올린 이미지를 public/uploads/projects/{id}/ 폴더에서 다룬다.
 * 폴더 이름이 주소가 아닌 id 라서, 주소를 바꿔도 본문의 이미지 주소가 깨지지 않는다.
 *
 * 아직 저장하지 않은 새 프로젝트에 끌어다 놓은 이미지는 public/uploads/tmp/{폼 열쇠}/ 에 두었다가,
 * 프로젝트를 저장할 때 그 프로젝트의 폴더로 옮긴다. 저장하지 않고 남은 임시 폴더는 하루 뒤 지운다.
 */
final class ProjectImages
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** 새 프로젝트 폼마다 정하는 임시 폴더 이름 */
    public const KEY_PATTERN = '/^[a-z0-9]{32}$/';

    private const NAME_PATTERN = '/^[a-z0-9]{20}\.(jpg|jpeg|png|webp|gif)$/';

    private const TEMPORARY_LIFETIME = 86400;

    public function __construct(private readonly string $root) {}

    /**
     * @return list<array{name: string, url: string}> 이름순
     */
    public function for(Project $project): array
    {
        $dir = $this->directory($project);

        if (! is_dir($dir)) {
            return [];
        }

        $names = array_values(array_filter(
            array_map('basename', File::files($dir)),
            fn (string $name) => preg_match(self::NAME_PATTERN, $name) === 1,
        ));
        sort($names);

        return array_map(fn (string $name) => ['name' => $name, 'url' => $this->url($project, $name)], $names);
    }

    /**
     * 파일 내용을 실제로 읽어 이미지 형식을 판별한다. 허용하는 이미지가 아니면 null.
     * 올린 사람이 붙인 파일명이나 브라우저가 보낸 형식은 믿지 않는다.
     */
    public static function detectExtension(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();
        $info = is_string($path) && $path !== '' ? @getimagesize($path) : false;

        return match ($info === false ? null : $info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };
    }

    /**
     * 올린 파일을 저장하고 저장된 파일명을 돌려준다.
     * 확장자는 올린 사람이 붙인 이름이 아니라 파일 내용으로 판별한 형식에서 정한다.
     */
    public function store(Project $project, UploadedFile $file): string
    {
        return $this->saveInto($this->directory($project), $file);
    }

    public static function isUploadKey(mixed $key): bool
    {
        return is_string($key) && preg_match(self::KEY_PATTERN, $key) === 1;
    }

    public static function newUploadKey(): string
    {
        return Str::lower(Str::random(32));
    }

    /**
     * 새 프로젝트 폼의 임시 폴더에 저장하고 이미지 주소를 돌려준다.
     */
    public function storeTemporary(string $key, UploadedFile $file): string
    {
        $name = $this->saveInto($this->temporaryDirectory($key), $file);

        return '/uploads/tmp/'.$key.'/'.$name;
    }

    /**
     * 임시 폴더의 이미지를 프로젝트 폴더로 옮기고, 본문의 임시 주소를 새 주소로 바꿔 돌려준다.
     * 옮기지 못한 이미지는 본문의 주소도 그대로 둔다.
     */
    public function adoptTemporary(Project $project, string $key, ?string $body): ?string
    {
        $from = $this->temporaryDirectory($key);

        if (! is_dir($from)) {
            return $body;
        }

        $to = $this->directory($project);
        File::ensureDirectoryExists($to);

        foreach (File::files($from) as $file) {
            $name = $file->getFilename();

            if (preg_match(self::NAME_PATTERN, $name) === 1 && File::move($file->getPathname(), $to.DIRECTORY_SEPARATOR.$name)) {
                $body = $body === null ? null : str_replace('/uploads/tmp/'.$key.'/'.$name, $this->url($project, $name), $body);
            }
        }

        File::deleteDirectory($from);

        return $body;
    }

    /**
     * 저장하지 않고 남은 임시 폴더 중 하루가 지난 것을 지운다.
     */
    public function cleanTemporary(): void
    {
        $root = $this->temporaryRoot();

        if (! is_dir($root)) {
            return;
        }

        foreach (File::directories($root) as $dir) {
            if (preg_match(self::KEY_PATTERN, basename($dir)) === 1 && filemtime($dir) < time() - self::TEMPORARY_LIFETIME) {
                File::deleteDirectory($dir);
            }
        }
    }

    /**
     * 이름이 규칙에 맞지 않거나 파일이 없으면 아무것도 하지 않고 false.
     */
    public function delete(Project $project, string $name): bool
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            return false;
        }

        $path = $this->directory($project).DIRECTORY_SEPARATOR.$name;

        return is_file($path) && File::delete($path);
    }

    /**
     * 프로젝트의 이미지 폴더를 통째로 지운다. 폴더가 남아 있으면(예: 윈도우에서 파일이 열려 있을 때) false.
     */
    public function deleteAll(Project $project): bool
    {
        $dir = $this->directory($project);

        if (! is_dir($dir)) {
            return true;
        }

        File::deleteDirectory($dir);

        return ! is_dir($dir);
    }

    public function url(Project $project, string $name): string
    {
        return '/uploads/projects/'.$project->getKey().'/'.$name;
    }

    private function saveInto(string $dir, UploadedFile $file): string
    {
        $extension = self::detectExtension($file)
            ?? throw new InvalidArgumentException('허용하지 않는 이미지 형식입니다.');

        $name = Str::lower(Str::random(20)).'.'.$extension;
        File::ensureDirectoryExists($dir);
        $file->move($dir, $name);

        return $name;
    }

    private function temporaryRoot(): string
    {
        return rtrim($this->root, '/\\').DIRECTORY_SEPARATOR.'tmp';
    }

    private function temporaryDirectory(string $key): string
    {
        if (! self::isUploadKey($key)) {
            throw new InvalidArgumentException('임시 폴더 이름이 올바르지 않습니다.');
        }

        return $this->temporaryRoot().DIRECTORY_SEPARATOR.$key;
    }

    private function directory(Project $project): string
    {
        $id = (int) $project->getKey();

        if ($id < 1) {
            throw new InvalidArgumentException('저장된 프로젝트에만 이미지를 올릴 수 있습니다.');
        }

        return rtrim($this->root, '/\\').DIRECTORY_SEPARATOR.'projects'.DIRECTORY_SEPARATOR.$id;
    }
}
