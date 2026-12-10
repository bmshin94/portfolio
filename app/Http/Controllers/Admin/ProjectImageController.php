<?php

namespace App\Http\Controllers\Admin;

use App\Content\ProjectImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImageUploadRequest;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ProjectImageController extends Controller
{
    /**
     * 저장된 프로젝트에 이미지를 올린다. 본문 칸 끌어다 놓기(자바스크립트)는 JSON으로, 올리기 폼은 화면 이동으로 답한다.
     */
    public function store(ImageUploadRequest $request, Project $project, ProjectImages $images): JsonResponse|RedirectResponse
    {
        $name = $images->store($project, $request->file('image'));

        if ($request->expectsJson()) {
            // 수정 화면의 이미지 목록에 바로 한 줄을 더할 수 있도록 이름과 삭제 주소도 알려 준다.
            return $this->uploaded($images->url($project, $name), [
                'name' => $name,
                'delete_url' => route('admin.projects.images.destroy', [$project, $name]),
            ]);
        }

        return redirect()->route('admin.projects.edit', $project)
            ->with('status', '이미지를 올렸습니다. 아래 코드를 본문에 붙여 넣으세요.');
    }

    /**
     * 아직 저장하지 않은 새 프로젝트의 본문 칸에 끌어다 놓은 이미지를 임시 폴더에 올린다.
     * 프로젝트를 저장하면 그 프로젝트의 폴더로 옮겨진다.
     */
    public function storeTemporary(ImageUploadRequest $request, ProjectImages $images): JsonResponse
    {
        $images->cleanTemporary();

        return $this->uploaded($images->storeTemporary($request->string('upload_key')->toString(), $request->file('image')));
    }

    public function destroy(Project $project, string $name, ProjectImages $images): RedirectResponse
    {
        if (! $images->delete($project, $name)) {
            abort(404);
        }

        return redirect()->route('admin.projects.edit', $project)->with('status', '이미지를 지웠습니다.');
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function uploaded(string $url, array $extra = []): JsonResponse
    {
        return response()->json(['url' => $url, 'markdown' => "![설명]({$url})"] + $extra, 201);
    }
}
