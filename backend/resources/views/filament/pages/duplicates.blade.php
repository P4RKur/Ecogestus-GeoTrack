<x-filament-panels::page>
    @php
        $pairs = $this->pairs();
        $options = $this->projectOptions();
    @endphp

    <style>
        .gt-filters { display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; }
        .gt-field { display: flex; flex-direction: column; gap: .25rem; }
        .gt-field > span { font-size: .875rem; font-weight: 500; }
        .gt-dups { display: flex; flex-direction: column; gap: .75rem; }
        .gt-dup { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; padding: .85rem 1rem; border: 1px solid var(--geo-line, #DFE7E3); border-radius: .9rem; background: var(--geo-surface, #fff); }
        .dark .gt-dup { background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .1); }
        .gt-rec { flex: 1 1 15rem; display: flex; align-items: center; gap: .75rem; min-width: 0; color: inherit; text-decoration: none; border-radius: .6rem; padding: .25rem; }
        .gt-rec:hover { background: rgba(13, 128, 107, .06); }
        .gt-rec img, .gt-rec .gt-nothumb { width: 56px; height: 56px; flex: none; border-radius: .5rem; object-fit: cover; background: #E6F3EF; }
        .gt-rec b { display: block; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .gt-rec small { display: block; font-size: .8125rem; opacity: .7; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gt-mid { flex: 0 1 11rem; text-align: center; font-size: .8125rem; line-height: 1.3; }
        .gt-dup > button, .gt-dup > .fi-btn { flex: none; margin-left: auto; }
        .gt-mid strong { display: block; font-size: 1.05rem; color: #0D806B; font-variant-numeric: tabular-nums; }
        .gt-tags { display: flex; flex-wrap: wrap; gap: .25rem; justify-content: center; margin-top: .25rem; }
        .gt-empty { padding: 3rem 1rem; text-align: center; opacity: .7; border: 1px dashed rgba(127, 127, 127, .35); border-radius: .75rem; }
    </style>

    <div class="gt-filters">
        <label class="gt-field" style="min-width:18rem">
            <span>Projeto</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="project">
                    <option value="">Todos os projetos com o aviso ligado</option>
                    @foreach ($options as $uuid => $name)
                        <option value="{{ $uuid }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <p style="font-size:.8125rem;opacity:.7;max-width:46rem;margin-bottom:.35rem">
            A distância de cada projeto muda-se em Projetos › Editar › Definições de recolha (0 desliga). Abra os dois
            registos para comparar; apague o que estiver a mais na página do registo, ou marque o par como não duplicado.
        </p>
    </div>

    <div style="font-size:.875rem;opacity:.75">
        {{ number_format($pairs->total(), 0, ',', '.') }} {{ $pairs->total() === 1 ? 'par' : 'pares' }} por rever
    </div>

    @if ($pairs->isEmpty())
        <div class="gt-empty">Nenhum possível duplicado por rever.</div>
    @else
        <div class="gt-dups" wire:loading.class="opacity-50">
            @foreach ($pairs as $row)
                <div class="gt-dup" wire:key="dup-{{ $row['a']['id'] }}-{{ $row['b']['id'] }}">
                    @foreach (['a', 'b'] as $side)
                        @php $r = $row[$side]; @endphp
                        <a class="gt-rec" href="{{ $r['url'] }}" target="_blank" rel="noopener" title="Abrir o registo noutro separador">
                            @if ($r['thumb'])
                                <img src="{{ $r['thumb'] }}" alt="" loading="lazy">
                            @else
                                <span class="gt-nothumb"></span>
                            @endif
                            <span style="min-width:0">
                                <b>{{ $r['code'] }}</b>
                                <small>{{ $r['technician'] }} · {{ $r['date'] }}@if ($r['status'] === 'draft') · rascunho @endif</small>
                            </span>
                        </a>
                        @if ($side === 'a')
                            <div class="gt-mid">
                                <strong>{{ $row['distance'] }} m</strong>
                                <span style="opacity:.7">{{ $row['project'] }}</span>
                                <div class="gt-tags">
                                    @if ($row['same_answers'])
                                        <x-filament::badge color="warning" size="sm">Respostas iguais</x-filament::badge>
                                    @endif
                                    @if (! $row['same_technician'])
                                        <x-filament::badge color="gray" size="sm">Técnicos diferentes</x-filament::badge>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                    <x-filament::button color="gray" size="sm" icon="heroicon-m-check"
                        wire:click="dismiss({{ $row['a']['id'] }}, {{ $row['b']['id'] }})">
                        Não é duplicado
                    </x-filament::button>
                </div>
            @endforeach
        </div>

        <x-filament::pagination :paginator="$pairs" :page-options="\App\Providers\AppServiceProvider::PER_PAGE" current-page-option-property="perPage" />
    @endif
</x-filament-panels::page>
