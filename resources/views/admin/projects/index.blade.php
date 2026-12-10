<x-admin-layout title="프로젝트 관리">
    <header class="page-head admin-head">
        <div>
            <div class="prompt mono">$ ls projects</div>
            <h1 class="page-title">프로젝트 관리</h1>
        </div>
        <a class="btn btn--primary" href="{{ route('admin.projects.create') }}">새 프로젝트 등록</a>
    </header>

    @if ($projects->isEmpty())
        <div class="empty">
            <p>아직 등록된 프로젝트가 없습니다.</p>
            <p class="actions actions--center"><a class="btn btn--primary" href="{{ route('admin.projects.create') }}">첫 프로젝트 등록하기</a></p>
        </div>
    @else
        <ul class="admin-list">
            @foreach ($projects as $project)
                <li class="admin-item">
                    <span class="admin-item__order mono" title="순서">{{ $project->sort_order }}</span>
                    <div class="admin-item__main">
                        <a class="admin-item__title" href="{{ route('admin.projects.edit', $project) }}">{{ $project->title }}</a>
                        <div class="admin-item__meta mono">
                            <span>{{ $project->type->label() }}</span>
                            <span>/projects/{{ $project->slug }}</span>
                            @unless ($project->published)
                                <span class="badge badge--muted">비공개</span>
                            @endunless
                            @if ($project->featured)
                                <span class="badge">대표</span>
                            @endif
                        </div>
                    </div>
                    <div class="admin-item__actions">
                        <a href="{{ route('admin.projects.edit', $project) }}">수정</a>
                        <a href="{{ route('projects.show', $project->slug) }}">보기</a>
                        <a class="danger" href="{{ route('admin.projects.delete', $project) }}">삭제</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-admin-layout>
