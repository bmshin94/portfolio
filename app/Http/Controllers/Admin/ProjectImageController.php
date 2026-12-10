<?php

namespace App\Http\Controllers\Admin;

use App\Content\ProjectImages;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ProjectImageController extends Controller
{
    public function store(Request $request, Project $project, ProjectImages $images): RedirectResponse
    {
        $request->validate(
            ['image' => [
                'bail', 'required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif',
                // 이름만 이미지인 파일을 막기 위해 내용을 직접 읽어 확인한다.
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! $value instanceof UploadedFile || ProjectImages::detectExtension($value) === null) {
                        $fail('jpg, png, webp, gif 이미지만 올릴 수 있습니다.');
                    }
                },
            ]],
            [
                'image.required' => '이미지 파일을 골라 주세요.',
                'image.file' => '이미지 파일을 골라 주세요.',
                'image.uploaded' => '이미지를 올리지 못했습니다. 서버의 업로드 한도(php.ini의 upload_max_filesize)를 넘었을 수 있습니다. README를 참고해 주세요.',
                'image.mimes' => 'jpg, png, webp, gif 이미지만 올릴 수 있습니다.',
                'image.max' => '이미지는 5MB까지 올릴 수 있습니다.',
            ],
        );

        $images->store($project, $request->file('image'));

        return redirect()->route('admin.projects.edit', $project)
            ->with('status', '이미지를 올렸습니다. 아래 코드를 본문에 붙여 넣으세요.');
    }

    public function destroy(Project $project, string $name, ProjectImages $images): RedirectResponse
    {
        if (! $images->delete($project, $name)) {
            abort(404);
        }

        return redirect()->route('admin.projects.edit', $project)->with('status', '이미지를 지웠습니다.');
    }
}
