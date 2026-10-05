@php
    /** @var \App\Models\Track $track */
    $track = $getRecord();
    $tz = config('geotrack.display_timezone');
    $line = $track->points()->where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', \App\Services\Tracks\TrackAnalyzer::MAX_ACCURACY_M))
        ->get(['latitude', 'longitude'])->map(fn ($p) => [$p->latitude, $p->longitude])->all();
    $runs = $track->movingRuns();
    $stops = $track->stopSegments()->get()->map(fn ($s) => [
        'lat' => $s->latitude, 'lng' => $s->longitude,
        'label' => 'Parado '.$s->started_at->timezone($tz)->format('H:i').'–'.$s->ended_at->timezone($tz)->format('H:i')
            .' · '.\App\Models\Track::formatDuration($s->duration_s),
    ])->all();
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
                const route = L.polyline(line, { color: '#1B6B4A', weight: 5, opacity: .9 }).addTo(map);
                L.circleMarker(line[0], { radius: 9, color: '#FFFFFF', weight: 3, fillColor: '#1E8E3E', fillOpacity: 1 })
                    .bindTooltip('Início').addTo(map);
                L.circleMarker(line[line.length - 1], { radius: 9, color: '#FFFFFF', weight: 3, fillColor: '#14231C', fillOpacity: 1 })
                    .bindTooltip('Fim').addTo(map);
                stops.forEach(s => {
                    const el = document.createElement('span'); el.textContent = s.label;
                    L.circleMarker([s.lat, s.lng], { radius: 8, color: '#FFFFFF', weight: 2, fillColor: '#C8741E', fillOpacity: 1 })
                        .bindPopup(el).addTo(map);
                });
                map.fitBounds(route.getBounds(), { padding: [30, 30], maxZoom: 18 });
                try { if (window.GeoTrackArrows) GeoTrackArrows.add(map, runs); } catch (e) { console.warn('Setas do percurso:', e); }
            }
         }">
        <div x-ref="map" style="height:28rem;width:100%;border-radius:.5rem;z-index:0"></div>
        <p style="font-size:.8rem;opacity:.75;margin-top:.5rem">
            <span style="color:#1E8E3E">●</span> início &nbsp; <span style="color:#14231C">●</span> fim &nbsp;
            <span style="color:#C8741E">●</span> paragem (toque para ver a hora e a duração) &nbsp;
            <span style="display:inline-block;transform:translateY(1px)">&#10148;</span> sentido do percurso (a cada 50 m)
        </p>
    </div>
@endif
