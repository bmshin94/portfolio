<?php

namespace App\Http\Controllers\Admin;

use App\Content\ProjectAttachments;
use App\Content\ProjectImages;
use App\Content\ProjectType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('admin.projects.index', ['projects' => Project::ordered()->get()]);
    }

    public function create(): View
    {
        return view('admin.projects.form', [
            'project' => new Project,
            'types' => ProjectType::cases(),
        ]);
    }

    public function store(ProjectRequest $request, ProjectAttachments $attachments, ProjectImages $images): RedirectResponse
    {
        $project = Project::create($request->projectData());

        try {
            $attachments->add($project, $request->newImages());
        } catch (Throwable $e) {
            // 사진을 저장하지 못하면 방금 만든 프로젝트도 되돌린다. (반쯤 저장된 글을 남기지 않는다)
            Log::error('첨부 사진 저장 실패', ['exception' => $e]);
            $images->deleteAll($project);
            $project->delete();

            return $this->imageSaveFailed();
        }

        return redirect()->route('admin.projects.index')->with('status', '프로젝트를 등록했습니다.');
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', [
            'project' => $project->load('images'),
            'types' => ProjectType::cases(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project, ProjectAttachments $attachments): RedirectResponse
    {
        $project->update($request->projectData());
        $attachments->remove($project, $request->removedImageIds());
        $attachments->updateAlts($project, $request->imageAlts());

        try {
            $attachments->add($project, $request->newImages());
        } catch (Throwable $e) {
            Log::error('첨부 사진 저장 실패', ['exception' => $e]);

            return $this->imageSaveFailed();
        }

        return redirect()->route('admin.projects.index')->with('status', '프로젝트를 수정했습니다.');
    }

    private function imageSaveFailed(): RedirectResponse
    {
        return back()->withInput()->withErrors(['images' => '사진을 저장하지 못했습니다. 다시 시도해 주세요.'])
            ->with('images_reselect', true);
    }

    public function delete(Project $project): View
    {
        return view('admin.projects.delete', ['project' => $project]);
    }

    public function destroy(Project $project, ProjectImages $images): RedirectResponse
    {
        // 이미지를 먼저 지운다. 이미지가 남으면 프로젝트도 지우지 않고 알려 준다.
        // (반대 순서면 글은 사라지고 주인 없는 이미지 폴더가 남는다.)
        if (! $images->deleteAll($project)) {
            return redirect()->route('admin.projects.delete', $project)->withErrors([
                'delete' => '이미지 폴더를 지우지 못해 프로젝트를 삭제하지 않았습니다. 이미지 파일이 다른 프로그램에서 열려 있지 않은지 확인한 뒤 다시 시도해 주세요.',
            ]);
        }

        $project->delete();

        return redirect()->route('admin.projects.index')->with('status', '프로젝트를 삭제했습니다.');
    }
}
