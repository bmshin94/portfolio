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

    public function store(ProjectRequest $request): RedirectResponse
    {
        Project::create($request->projectData());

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
        $project->delete();
        $images->deleteAll($project);

        return redirect()->route('admin.projects.index')->with('status', '프로젝트를 삭제했습니다.');
    }
}
