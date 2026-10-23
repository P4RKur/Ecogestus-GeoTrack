@php
    /** @var \App\Models\Track $track */
    $track = $getRecord();
    $tz = config('geotrack.display_timezone');
    $line = $track->points()->where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', \App\Services\Tracks\TrackAnalyzer::MAX_ACCURACY_M))
        ->get(['latitude', 'longitude'])->map(fn ($p) => [$p->latitude, $p->longitude])->all();
    $runs = $track->movingRuns();
    // circuito (partido nas pausas e descargas), trajetos de descarga e pausas
    $parts = $track->routeParts();
    $stops = $track->stopSegments()->get()->map(fn ($s) => [
        'lat' => $s->latitude, 'lng' => $s->longitude,
        'label' => 'Parado '.$s->started_at->timezone($tz)->format('H:i').'–'.$s->ended_at->timezone($tz)->format('H:i')
            .' · '.\App\Models\Track::formatDuration($s->duration_s),
    ])->all();
    // percurso que passa a meia-noite: o fim leva a data
    $start = $track->started_at->timezone($tz)->format('H:i');
    $end = $track->ended_at->timezone($tz)->format($track->ended_at->timezone($tz)->isSameDay($track->started_at->timezone($tz)) ? 'H:i' : 'd/m H:i');
@endphp

@if (count($line) < 2)
    <p style="font-size:.875rem;opacity:.7">Este percurso não tem pontos GPS suficientes para desenhar a rota.</p>
@else
    <div wire:ignore
         x-data="{
            init() {
                const line = @js($line);
                const stops = @js($stops);
                const runs = @js($runs);
                const map = L.map(this.$refs.map, { scrollWheelZoom: false });
                L.tileLayer(@js(config('geotrack.map_tiles_url')), { maxZoom: 19, attribution: @js(config('geotrack.map_tiles_attribution')) }).addTo(map);
                const parts = @js($parts);
                // linha completa (invisível) só para o enquadramento; desenha-se o circuito por troços
                const route = L.polyline(line, { opacity: 0, interactive: false }).addTo(map);
                L.polyline(parts.circuit.length ? parts.circuit : [line], { color: '#1B6B4A', weight: 5, opacity: .9 }).addTo(map);
                try { if (window.GeoTrackEnds) GeoTrackEnds.addEvents(map, parts); } catch (e) { console.warn('Pausas/descargas:', e); }
                stops.forEach(s => {
                    const el = document.createElement('span'); el.textContent = s.label;
                    L.circleMarker([s.lat, s.lng], { radius: 8, color: '#FFFFFF', weight: 2, fillColor: '#C8741E', fillOpacity: 1 })
                        .bindPopup(el).addTo(map);
                });
                const fit = () => map.fitBounds(route.getBounds(), { padding: [30, 30], maxZoom: 18 });
                fit();
                // a secção ainda pode mudar de largura depois de desenhada: reenquadrar quando o tamanho
                // estabiliza, para o percurso inteiro (com início e fim) caber no ecrã
                let touched = false;
                map.on('dragstart', () => { touched = true; });
                this.$refs.map.addEventListener('wheel', () => { touched = true; }, { passive: true });
                const until = Date.now() + 3000;
                let resized = null;
                new ResizeObserver(() => {
                    clearTimeout(resized);
                    resized = setTimeout(() => {
                        map.invalidateSize();
                        if (!touched && Date.now() < until) fit();
                    }, 150);
                }).observe(this.$refs.map);
                try { if (window.GeoTrackArrows) GeoTrackArrows.add(map, runs); } catch (e) { console.warn('Setas do percurso:', e); }
                // início e fim por cima de tudo, com a hora sempre visível
                try {
                    if (window.GeoTrackEnds) GeoTrackEnds.add(map, line, { start: @js($start), end: @js($end), permanent: true });
                } catch (e) { console.warn('Início/fim do percurso:', e); }
            }
         }">
        <div x-ref="map" style="height:28rem;width:100%;border-radius:.5rem;z-index:0"></div>
        <p style="font-size:.8rem;opacity:.75;margin-top:.5rem">
            <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('start') : ''"></span> início &nbsp;
            <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('end') : ''"></span> fim &nbsp;
            <span style="color:#C8741E">●</span> paragem (toque para ver a hora e a duração) &nbsp;
            <span style="display:inline-block;transform:translateY(1px)">&#10148;</span> sentido do percurso (a cada 50 m)
            @if ($parts['pauses'])
                &nbsp; <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('pause') : ''"></span> pausa
            @endif
            @if ($parts['unloads'])
                &nbsp; <span x-data x-html="window.GeoTrackEnds ? GeoTrackEnds.legend('unload') : ''"></span> trajeto da descarga
            @endif
        </p>
    </div>
@endif
