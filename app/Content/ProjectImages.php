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
 */
final class ProjectImages
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const NAME_PATTERN = '/^[a-z0-9]{20}\.(jpg|jpeg|png|webp|gif)$/';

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
        $extension = self::detectExtension($file)
            ?? throw new InvalidArgumentException('허용하지 않는 이미지 형식입니다.');

        $name = Str::lower(Str::random(20)).'.'.$extension;
        $dir = $this->directory($project);
        File::ensureDirectoryExists($dir);
        $file->move($dir, $name);

        return $name;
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

    private function directory(Project $project): string
    {
        $id = (int) $project->getKey();

        if ($id < 1) {
            throw new InvalidArgumentException('저장된 프로젝트에만 이미지를 올릴 수 있습니다.');
        }

        return rtrim($this->root, '/\\').DIRECTORY_SEPARATOR.'projects'.DIRECTORY_SEPARATOR.$id;
    }
}
