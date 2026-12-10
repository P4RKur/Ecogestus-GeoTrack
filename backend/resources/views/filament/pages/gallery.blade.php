<x-filament-panels::page>
    @php
        $current = $this->currentProject();
    @endphp

    <style>
        .gt-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1.25rem; }
        .gt-card { display: flex; flex-direction: column; text-align: left; padding: 0; border: 1px solid var(--geo-line, #DFE7E3); border-radius: .9rem; overflow: hidden; background: var(--geo-surface, #fff); color: inherit; font: inherit; cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
        .dark .gt-card { background: rgba(255, 255, 255, .04); border-color: rgba(255, 255, 255, .1); }
        .gt-card:hover, .gt-card:focus-visible { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(16, 43, 38, .12); outline: none; }
        .gt-card:focus-visible { box-shadow: 0 0 0 2px #0D806B; }
        .gt-cover { aspect-ratio: 16 / 10; width: 100%; object-fit: cover; background: #E6F3EF; display: block; }
        .gt-cover-logo { aspect-ratio: 16 / 10; width: 100%; display: flex; align-items: center; justify-content: center; background: #E6F3EF; }
        .dark .gt-cover-logo { background: rgba(13, 128, 107, .15); }
        .gt-cover-logo img { height: 46%; opacity: .9; }
        .gt-card-body { padding: .85rem 1rem 1rem; display: flex; flex-direction: column; gap: .35rem; }
        .gt-card-title { font-weight: 700; font-size: .975rem; line-height: 1.3; }
        .gt-card-meta { font-size: .8125rem; opacity: .7; }
        .gt-head { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
        .gt-head h2 { font-weight: 700; font-size: 1.125rem; }
        .gt-filters { display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; }
        .gt-field { display: flex; flex-direction: column; gap: .25rem; }
        .gt-field > span { font-size: .875rem; font-weight: 500; }
        .gt-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1.25rem 1rem; }
        .gt-tile { display: flex; flex-direction: column; gap: .4rem; min-width: 0; background: none; border: 0; padding: 0; cursor: zoom-in; text-align: center; color: inherit; font: inherit; }
        .gt-thumb { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: .5rem; border: 1px solid rgba(127, 127, 127, .25); background: rgba(127, 127, 127, .12); transition: transform .12s ease, box-shadow .12s ease; }
        .gt-tile:hover .gt-thumb, .gt-tile:focus-visible .gt-thumb { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0, 0, 0, .18); }
        .gt-tile:focus-visible { outline: none; }
        .gt-tile:focus-visible .gt-thumb { outline: 2px solid #0D806B; outline-offset: 2px; }
        .gt-caption { font-size: .8125rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gt-empty { padding: 3rem 1rem; text-align: center; opacity: .7; border: 1px dashed rgba(127, 127, 127, .35); border-radius: .75rem; }
        .gt-box { position: fixed; inset: 0; z-index: 60; background: rgba(10, 12, 14, .9); display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3.5rem 1rem 1.25rem; color: #fff; }
        .gt-box img { max-width: min(92vw, 1400px); max-height: calc(100vh - 11rem); object-fit: contain; border-radius: .375rem; background: #111; }
        .gt-box-info { margin-top: .9rem; text-align: center; display: flex; flex-direction: column; gap: .25rem; align-items: center; max-width: 92vw; }
        .gt-box-code { font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .gt-box-meta { font-size: .875rem; opacity: .8; }
        .gt-box-btn { position: absolute; background: rgba(255, 255, 255, .12); color: #fff; border: 0; border-radius: 999px; width: 2.75rem; height: 2.75rem; font-size: 1.5rem; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .gt-box-btn:hover { background: rgba(255, 255, 255, .25); }
        .gt-box-btn[disabled] { opacity: .3; cursor: default; }
        .gt-box-link { margin-top: .4rem; color: #fff; font-weight: 600; font-size: .875rem; background: #0D806B; padding: .45rem .9rem; border-radius: .5rem; text-decoration: none; }
        .gt-box-link:hover { background: #22845b; }
        @media (max-width: 640px) {
            .gt-grid { grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 1rem .75rem; }
            .gt-box-btn.gt-prev, .gt-box-btn.gt-next { top: auto; bottom: 1rem; }
        }
    </style>

    @if (! $current)
        @php $cards = $this->projectCards(); @endphp
        @if (empty($cards))
            <div class="gt-empty">Ainda não há projetos com fotografias para mostrar.</div>
        @else
            <div class="gt-cards">
                @foreach ($cards as $card)
                    <button type="button" class="gt-card" wire:click="openProject('{{ $card['uuid'] }}')" wire:key="card-{{ $card['uuid'] }}">
                        @if ($card['cover'])
                            <img class="gt-cover" src="{{ $card['cover'] }}" alt="Fotografia mais recente de {{ $card['name'] }}" loading="lazy" decoding="async">
                        @else
                            <span class="gt-cover-logo"><img src="{{ asset('images/geotrack-mark.svg') }}" alt=""></span>
                        @endif
                        <span class="gt-card-body">
                            <span><x-filament::badge :color="$card['color']" size="sm" style="display:inline-flex">{{ $card['status'] }}</x-filament::badge></span>
                            <span class="gt-card-title">{{ $card['name'] }}</span>
                            <span class="gt-card-meta">
                                @if ($card['photos'] > 0)
                                    {{ number_format($card['photos'], 0, ',', '.') }} {{ $card['photos'] === 1 ? 'fotografia' : 'fotografias' }}
                                    de {{ number_format($card['records'], 0, ',', '.') }} {{ $card['records'] === 1 ? 'registo' : 'registos' }}
                                    · última a {{ $card['last'] }}
                                @else
                                    Ainda sem fotografias
                                @endif
                            </span>
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
    @else
    @php
        $photos = $this->photos();
        $totals = $this->totals();
        $items = $photos->items();
    @endphp

    <div class="gt-head">
        <x-filament::button color="gray" size="sm" icon="heroicon-m-arrow-left" wire:click="backToProjects">Projetos</x-filament::button>
        <h2>{{ $current->name }}</h2>
    </div>

    <div class="gt-filters">
        <label class="gt-field" style="min-width:12rem">
            <span>Técnico</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="technician">
                    <option value="">Todos</option>
                    @foreach ($this->getTechnicianOptions() as $uuid => $name)
                        <option value="{{ $uuid }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label class="gt-field" style="width:11rem">
            <span>Código</span>
            <x-filament::input.wrapper>
                <x-filament::input type="search" wire:model.live.debounce.400ms="code" placeholder="ex.: 000123-1" />
            </x-filament::input.wrapper>
        </label>
        <label class="gt-field">
            <span>De</span>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="from" />
            </x-filament::input.wrapper>
        </label>
        <label class="gt-field">
            <span>Até</span>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="to" />
            </x-filament::input.wrapper>
        </label>
        <label class="gt-field" style="min-width:14rem">
            <span>Ordenar por</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="sort">
                    @foreach (\App\Filament\Pages\Gallery::SORTS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        @if ($this->hasFilters())
            <x-filament::button color="gray" size="sm" icon="heroicon-m-x-mark" wire:click="clearFilters" style="margin-bottom:.2rem">
                Limpar filtros
            </x-filament::button>
        @endif
    </div>

    <div style="font-size:.875rem;opacity:.75" wire:loading.class="opacity-50">
        {{ number_format($totals['photos'], 0, ',', '.') }} {{ $totals['photos'] === 1 ? 'fotografia' : 'fotografias' }}
        de {{ number_format($totals['records'], 0, ',', '.') }} {{ $totals['records'] === 1 ? 'registo' : 'registos' }}
    </div>

    @if (empty($items))
        <div class="gt-empty">
            {{ $this->hasFilters() ? 'Nenhuma fotografia com estes filtros.' : 'Este projeto ainda não tem fotografias.' }}
        </div>
    @else
        {{-- wire:key muda com a página e os filtros: o Alpine recomeça com a nova lista --}}
        <div wire:key="gallery-{{ md5(json_encode([$this->project, $this->technician, $this->code, $this->from, $this->to, $this->sort, $this->perPage, $photos->currentPage()])) }}"
             x-data="{
                items: @js($items),
                open: null,
                show(i) { this.open = i; document.body.style.overflow = 'hidden'; },
                close() { this.open = null; document.body.style.overflow = ''; },
                prev() { if (this.open > 0) this.open--; },
                next() { if (this.open < this.items.length - 1) this.open++; },
                get current() { return this.open === null ? null : this.items[this.open]; },
             }"
             @keydown.window.escape="close()"
             @keydown.window.arrow-left="open !== null && prev()"
             @keydown.window.arrow-right="open !== null && next()">

            <div class="gt-grid">
                @foreach ($items as $i => $photo)
                    <button type="button" class="gt-tile" @click="show({{ $i }})"
                            title="{{ $photo['code'] }} · {{ $photo['technician'] }} · {{ $photo['date'] }}">
                        <img class="gt-thumb" src="{{ $photo['thumb'] }}" alt="Fotografia {{ $photo['code'] }}" loading="lazy" decoding="async">
                        <span class="gt-caption">{{ $photo['code'] }}</span>
                    </button>
                @endforeach
            </div>

            <template x-teleport="body">
                <div class="gt-box" x-show="open !== null" x-transition.opacity x-cloak @click.self="close()"
                     role="dialog" aria-modal="true" :aria-label="current ? 'Fotografia do registo ' + current.code : ''">
                    <button type="button" class="gt-box-btn" style="top:1rem;right:1rem" @click="close()" aria-label="Fechar">&times;</button>
                    <button type="button" class="gt-box-btn gt-prev" style="left:1rem;top:50%" @click="prev()" :disabled="open === 0" aria-label="Anterior">&#8249;</button>
                    <button type="button" class="gt-box-btn gt-next" style="right:1rem;top:50%" @click="next()" :disabled="open === items.length - 1" aria-label="Seguinte">&#8250;</button>
                    <template x-if="current">
                        <img :src="current.full" :alt="'Fotografia do registo ' + current.code">
                    </template>
                    <template x-if="current">
                        <div class="gt-box-info">
                            <span class="gt-box-code" x-text="current.code"></span>
                            <span class="gt-box-meta" x-text="[current.technician, current.date, current.project].filter(Boolean).join(' · ')"></span>
                            <span class="gt-box-meta" x-text="(open + 1) + ' de ' + items.length + ' nesta página'"></span>
                            <span style="display:flex;gap:.5rem;flex-wrap:wrap;justify-content:center">
                                <a class="gt-box-link" :href="current.download" x-show="current.download">Descarregar</a>
                                <a class="gt-box-link" :href="current.url">Abrir registo →</a>
                            </span>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <x-filament::pagination :paginator="$photos" :page-options="\App\Filament\Pages\Gallery::PER_PAGE" current-page-option-property="perPage" />
    @endif
    @endif
</x-filament-panels::page>
