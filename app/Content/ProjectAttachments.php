<?php

namespace App\Content;

use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * 프로젝트의 첨부 사진: DB 행(project_images)과 파일을 함께 붙이고 뗀다.
 * 파일 자체를 다루는 일은 ProjectImages 가 한다.
 */
final class ProjectAttachments
{
    public const MAX_PER_PROJECT = 30;

    public function __construct(private readonly ProjectImages $files) {}

    /**
     * 사진을 맨 뒤에 차례로 붙인다. 중간에 실패하면 이번에 붙인 것을 모두 되돌리고 예외를 다시 던진다.
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function add(Project $project, array $uploads): void
    {
        $order = (int) $project->images()->max('sort_order');
        $added = [];

        try {
            foreach ($uploads as $upload) {
                $name = $this->files->store($project, $upload);
                $added[] = $project->images()->create(['filename' => $name, 'sort_order' => ++$order]);
            }
        } catch (Throwable $e) {
            foreach ($added as $image) {
                $this->files->delete($project, $image->filename);
                $image->delete();
            }

            // 파일은 저장됐지만 행을 만들지 못한 경우: 그 파일도 지운다.
            if (isset($name) && ! collect($added)->contains('filename', $name)) {
                $this->files->delete($project, $name);
            }

            throw $e;
        }
    }

    /**
     * 사진 설명을 바꾼다. 이 프로젝트의 사진이 아니거나 글자가 아닌 값은 무시하고, 빈 값(null)은 설명을 지운다.
     *
     * @param  array<int|string, mixed>  $alts  사진 id => 설명
     */
    public function updateAlts(Project $project, array $alts): void
    {
        foreach ($project->images()->get() as $image) {
            if (! array_key_exists($image->id, $alts)) {
                continue;
            }

            // 비운 칸은 Laravel 이 null 로 바꿔 보내므로 빈 설명으로 본다.
            $alt = $alts[$image->id] ?? '';

            if (is_string($alt) && trim($alt) !== $image->alt) {
                $image->update(['alt' => trim($alt)]);
            }
        }
    }

    /**
     * 사진을 지운다. 이 프로젝트의 사진만 지우며, 파일을 지우지 못하면 행은 남긴다.
     *
     * @param  list<int|string>  $ids
     */
    public function remove(Project $project, array $ids): void
    {
        $ids = array_map('intval', $ids);

        $project->images()->whereIn('id', $ids)->get()
            ->each(function (ProjectImage $image) use ($project) {
                if ($this->files->delete($project, $image->filename)) {
                    $image->delete();
                }
            });
    }
}
