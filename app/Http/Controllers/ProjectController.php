<?php

namespace App\Http\Controllers;

use App\Content\ProjectType;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    private const SLUG_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    public function index(Request $request): View
    {
        // 알 수 없는 종류가 들어오면 전체 목록을 보여준다.
        $requested = $request->query('type');
        $type = is_string($requested) ? ProjectType::tryFrom($requested) : null;

        return view('projects.index', [
            'projects' => Project::published()
                ->when($type, fn ($query) => $query->where('type', $type->value))
                ->ordered()
                ->get(),
            'types' => ProjectType::cases(),
            'currentType' => $type,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        if (preg_match(self::SLUG_PATTERN, $slug) !== 1) {
            abort(404);
        }

        $project = Project::where('slug', $slug)->first() ?? abort(404);

        // 비공개 글은 로그인한 주인에게만 미리보기로 보여 준다.
        if (! $project->published && $request->user() === null) {
            abort(404);
        }

        return view('projects.show', [
            'project' => $project->load('images'),
            'isPreview' => ! $project->published,
        ]);
    }
}
