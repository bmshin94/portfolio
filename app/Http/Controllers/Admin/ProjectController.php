<?php

namespace App\Http\Controllers\Admin;

use App\Content\ProjectImages;
use App\Content\ProjectType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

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

    public function store(ProjectRequest $request, ProjectImages $images): RedirectResponse
    {
        $project = Project::create($request->projectData());

        // 저장 전에 본문 칸에 끌어다 놓은 이미지를 이 프로젝트의 폴더로 옮긴다.
        $key = $request->input('upload_key');

        if (ProjectImages::isUploadKey($key)) {
            $body = $images->adoptTemporary($project, $key, $project->body);

            if ($body !== $project->body) {
                $project->update(['body' => $body]);
            }
        }

        return redirect()->route('admin.projects.index')->with('status', '프로젝트를 등록했습니다.');
    }

    public function edit(Project $project, ProjectImages $images): View
    {
        return view('admin.projects.form', [
            'project' => $project,
            'types' => ProjectType::cases(),
            'images' => $images->for($project),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->projectData());

        return redirect()->route('admin.projects.index')->with('status', '프로젝트를 수정했습니다.');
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
