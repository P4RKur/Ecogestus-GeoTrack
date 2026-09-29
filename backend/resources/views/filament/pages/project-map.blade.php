<x-filament-panels::page>
    <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:end">
        <label style="display:flex;flex-direction:column;gap:.25rem;min-width:18rem">
            <span style="font-size:.875rem;font-weight:500">Projeto</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="project">
                    @foreach ($this->getProjectOptions() as $uuid => $name)
                        <option value="{{ $uuid }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label style="display:flex;flex-direction:column;gap:.25rem;min-width:14rem">
            <span style="font-size:.875rem;font-weight:500">Técnico</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="technician">
                    <option value="">Todos</option>
                    @foreach ($this->getTechnicianOptions() as $uuid => $name)
                        <option value="{{ $uuid }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        @php $count = count($this->points()); @endphp
        <span style="font-size:.875rem;opacity:.75;padding-bottom:.5rem">
            {{ number_format($count, 0, ',', '.') }} registos com localização
            @if ($count >= \App\Filament\Pages\ProjectMap::MAX_POINTS)
                (mostrados os {{ \App\Filament\Pages\ProjectMap::MAX_POINTS }} mais recentes — filtre por técnico)
            @endif
        </span>
    </div>

    <div wire:ignore
         x-data="{
            map: null,
            layer: null,
            render(points) {
                this.layer.clearLayers();
                const markers = points.map(p => {
                    const m = L.marker([p.lat, p.lng], p.conflict ? { opacity: .75 } : {});
                    // Popup construído com nós DOM (textContent) — dados do terreno nunca viram HTML.
                    const box = document.createElement('div');
                    const line = (text, tag = 'div') => { const el = document.createElement(tag); el.textContent = text; box.appendChild(el); };
                    line(p.code ?? '—', 'strong');
                    line(p.title);
                    line(`${p.user} · ${p.date}`);
                    if (p.conflict) line('Conflito por resolver', 'em');
                    const a = document.createElement('a');
                    a.href = p.url; a.textContent = 'Abrir registo →'; a.style.fontWeight = '600';
                    box.appendChild(a);
                    m.bindPopup(box);
                    return m;
                });
                this.layer.addLayers(markers);
                if (markers.length) this.map.fitBounds(this.layer.getBounds(), { padding: [30, 30], maxZoom: 18 });
            },
            init() {
                this.map = L.map(this.$refs.map).setView([16.88, -24.99], 12);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(this.map);
                this.layer = L.markerClusterGroup({ maxClusterRadius: 50 });
                this.map.addLayer(this.layer);
                this.render(@js($this->points()));
                Livewire.on('map-data', ({ points }) => this.render(points));
            }
         }">
        <div x-ref="map" style="height:70vh;min-height:24rem;width:100%;border-radius:.75rem;z-index:0"></div>
    </div>
</x-filament-panels::page>
