<x-admin-layout title="프로젝트 삭제">
    <header class="page-head">
        <div class="prompt mono">$ rm project</div>
        <h1 class="page-title">프로젝트를 삭제할까요?</h1>
    </header>

    @error('delete')
        <p class="notice notice--error" role="alert">{{ $message }}</p>
    @enderror

    <div class="confirm">
        <p class="confirm__title">{{ $project->title }}</p>
        <p class="confirm__warn">이 프로젝트와 올린 이미지를 모두 지웁니다. 되돌릴 수 없습니다.</p>

        <form method="POST" action="{{ route('admin.projects.destroy', $project) }}" class="form__actions">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn--danger">삭제</button>
            <a class="btn" href="{{ route('admin.projects.index') }}">취소</a>
        </form>
    </div>
</x-admin-layout>
