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
        <label style="display:flex;flex-direction:column;gap:.25rem">
            <span style="font-size:.875rem;font-weight:500">De</span>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="from" />
            </x-filament::input.wrapper>
        </label>
        <label style="display:flex;flex-direction:column;gap:.25rem">
            <span style="font-size:.875rem;font-weight:500">Até</span>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="to" />
            </x-filament::input.wrapper>
        </label>
        <div style="display:flex;flex-wrap:wrap;gap:.35rem;padding-bottom:.3rem">
            <x-filament::button size="xs" color="gray" wire:click="setPeriod('hoje')">Hoje</x-filament::button>
            <x-filament::button size="xs" color="gray" wire:click="setPeriod('ontem')">Ontem</x-filament::button>
            <x-filament::button size="xs" color="gray" wire:click="setPeriod('7dias')">Últimos 7 dias</x-filament::button>
            <x-filament::button size="xs" color="gray" wire:click="setPeriod('mes')">Este mês</x-filament::button>
            @if ($from !== '' || $to !== '')
                <x-filament::button size="xs" color="gray" icon="heroicon-m-x-mark" wire:click="clearDates">Todas as datas</x-filament::button>
            @endif
        </div>
        <label style="display:flex;align-items:center;gap:.5rem;padding-bottom:.55rem;cursor:pointer">
            <x-filament::input.checkbox wire:model.live="showTracks" />
            <span style="font-size:.875rem;font-weight:500">Mostrar percursos</span>
        </label>
        @php $count = count($this->points()); @endphp
        <span style="font-size:.875rem;opacity:.75;padding-bottom:.5rem">
            {{ number_format($count, 0, ',', '.') }} registos com localização{{ $this->periodLabel() ? ' '.$this->periodLabel() : '' }}
            @if ($count >= \App\Filament\Pages\ProjectMap::MAX_POINTS)
                (mostrados os {{ \App\Filament\Pages\ProjectMap::MAX_POINTS }} mais recentes — filtre por técnico)
            @endif
        </span>
    </div>

    <div wire:ignore
         x-data="{
            // Mapa e camadas do Leaflet guardados FORA dos dados reativos do Alpine (em this.$refs.map._gt):
            // embrulhados num proxy, o Leaflet não desliga as marcas antigas ao redesenhar e as que ficam
            // deixam de acompanhar o zoom (marcas de início/fim fora da linha).
            gt() { return this.$refs.map._gt; },
            renderTracks(tracks) {
                const { map, tracksLayer } = this.gt();
                tracksLayer.clearLayers();
                this.gt().arrows.forEach(a => a.remove());
                this.gt().arrows = [];
                tracks.forEach(t => {
                    const label = document.createElement('div');
                    const title = document.createElement('div'); title.textContent = t.label; label.appendChild(title);
                    const a = document.createElement('a'); a.href = t.url; a.textContent = 'Abrir percurso →'; a.style.fontWeight = '600';
                    label.appendChild(a);
                    L.polyline(t.circuit, { color: '#1B6B4A', weight: 4, opacity: .8 }).bindPopup(label).addTo(tracksLayer);
                    try { if (window.GeoTrackEnds) GeoTrackEnds.addEvents(map, t, { layer: tracksLayer }); } catch (e) { console.warn('Pausas/descargas:', e); }
                    // as setas são um extra: se o script não carregou, o resto do mapa continua
                    try { if (window.GeoTrackArrows) this.gt().arrows.push(GeoTrackArrows.add(map, t.runs)); } catch (e) { console.warn('Setas dos percursos:', e); }
                    try { if (window.GeoTrackEnds) GeoTrackEnds.add(map, t.line, { start: t.start, end: t.end, layer: tracksLayer }); } catch (e) { console.warn('Início/fim dos percursos:', e); }
                    t.stops.forEach(s => {
                        const el = document.createElement('span'); el.textContent = s.label;
                        L.circleMarker([s.lat, s.lng], { radius: 7, color: '#FFFFFF', weight: 2, fillColor: '#C8741E', fillOpacity: 1 })
                            .bindPopup(el).addTo(tracksLayer);
                    });
                });
            },
            render(points, tracks = []) {
                const { map, layer, tracksLayer } = this.gt();
                layer.clearLayers();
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
                layer.addLayers(markers);
                // percursos depois dos pontos: um erro aqui nunca deixa o mapa sem os registos
                try { this.renderTracks(tracks); } catch (e) { console.error('Percursos no mapa:', e); }
                const bounds = L.latLngBounds([]);
                if (markers.length) bounds.extend(layer.getBounds());
                if (tracks.length) bounds.extend(tracksLayer.getBounds());
                if (bounds.isValid()) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 18 });
            },
            init() {
                const map = L.map(this.$refs.map).setView([32.80, -17.04], 12); // São Vicente (Madeira), enquanto não há pontos
                L.tileLayer(@js(config('geotrack.map_tiles_url')), { maxZoom: 19, attribution: @js(config('geotrack.map_tiles_attribution')) }).addTo(map);
                const tracksLayer = L.featureGroup().addTo(map);
                const layer = L.markerClusterGroup({ maxClusterRadius: 50 });
                map.addLayer(layer);
                this.$refs.map._gt = { map, layer, tracksLayer, arrows: [] };
                this.render(@js($this->points()), @js($this->tracks()));
                Livewire.on('map-data', ({ points, tracks }) => this.render(points, tracks));
            }
         }">
        <div x-ref="map" style="height:70vh;min-height:24rem;width:100%;border-radius:.75rem;z-index:0"></div>
    </div>
    @if ($showTracks)
        <p style="font-size:.8rem;opacity:.75;margin-top:-.5rem">
            <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('start') : ''"></span> início &nbsp;
            <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('end') : ''"></span> fim &nbsp;
            <span style="color:#C8741E">●</span> paragem &nbsp;
            <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('pause') : ''"></span> pausa &nbsp;
            <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('unload') : ''"></span> descarga &nbsp;
            <span style="display:inline-block;transform:translateY(1px)">&#10148;</span> sentido do percurso
            — passe o rato (ou toque) nas marcas para ver o técnico e a hora
        </p>
    @endif
</x-filament-panels::page>
