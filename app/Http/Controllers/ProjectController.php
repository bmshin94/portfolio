<?php

namespace App\Http\Controllers;

use App\Content\ProjectRepository;
use App\Content\ProjectType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, ProjectRepository $projects): View
    {
        // 알 수 없는 종류가 들어오면 전체 목록을 보여준다.
        $requested = $request->query('type');
        $type = is_string($requested) ? ProjectType::tryFrom($requested) : null;

        return view('projects.index', [
            'projects' => $type ? $projects->ofType($type) : $projects->all(),
            'types' => ProjectType::cases(),
            'currentType' => $type,
        ]);
    }

    public function show(string $slug, ProjectRepository $projects): View
    {
        $project = $projects->find($slug) ?? abort(404);

        return view('projects.show', ['project' => $project]);
    }
}
