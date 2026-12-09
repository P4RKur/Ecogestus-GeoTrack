{{-- Cartão de projeto (protótipo Figma "Projetos"). Sem barra de progresso: não há meta de registos. --}}
@php
    /** @var \App\Models\Project $project */
    $project = $getRecord();
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $kicker = $project->client ?: $project->municipality ?: $project->location;
@endphp

<div class="geo-project-card">
    <div class="geo-project-card-top">
        {{ \App\Filament\Support\ProjectMonogram::badge($project) }}
        <x-filament::badge :color="$project->archived_at ? 'gray' : $project->status->color()">
            {{ $project->archived_at ? 'Arquivado' : $project->status->label() }}
        </x-filament::badge>
    </div>

    @if ($kicker)
        <span class="geo-eyebrow">{{ $kicker }}</span>
    @endif
    <h3 class="geo-display">{{ $project->name }}</h3>
    @if ($project->description)
        <p>{{ $project->description }}</p>
    @endif

    <dl class="geo-project-card-stats">
        <div><dt>Registos</dt><dd>{{ $fmt($project->records_count) }}</dd></div>
        <div><dt>Fotografias</dt><dd>{{ $fmt($project->photos_count) }}</dd></div>
        <div><dt>Equipa</dt><dd>{{ $fmt($project->members_count) }}</dd></div>
    </dl>

    <div class="geo-project-card-foot">
        <span>
            @if ($project->start_date)
                {{ $project->start_date->format('d/m/Y') }}{{ $project->end_date ? ' – ' . $project->end_date->format('d/m/Y') : '' }}
            @else
                Sem datas definidas
            @endif
        </span>
        <span class="geo-project-card-link">Ver projeto →</span>
    </div>
</div>
