@props(['project', 'index'])

<a class="card" href="{{ route('projects.show', $project->slug) }}">
    <div class="card__label mono">{{ str_pad((string) $index, 2, '0', STR_PAD_LEFT) }} / {{ $project->type->label() }}</div>
    <h3 class="card__title">{{ $project->title }}</h3>
    <p class="card__summary">{{ $project->summary }}</p>
    @if ($project->result !== '')
        <div class="card__result mono">→ {{ $project->result }}</div>
    @endif
</a>
