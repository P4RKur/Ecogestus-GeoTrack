@php
    /** @var \App\Models\Record $record */
    $record = $getRecord();
    $point = ['lat' => $record->latitude, 'lng' => $record->longitude, 'acc' => $record->gps_accuracy];
@endphp

<div wire:ignore
     x-data="{
        init() {
            const p = @js($point);
            const map = L.map(this.$refs.map, { scrollWheelZoom: false }).setView([p.lat, p.lng], 18);
            L.tileLayer(@js(config('geotrack.map_tiles_url')), {
                maxZoom: 19, attribution: @js(config('geotrack.map_tiles_attribution'))
            }).addTo(map);
            if (p.acc) L.circle([p.lat, p.lng], { radius: p.acc, color: '#1B6B4A', weight: 1, fillOpacity: .12 }).addTo(map);
            L.marker([p.lat, p.lng]).addTo(map);
        }
     }">
    <div x-ref="map" style="height:18rem;width:100%;border-radius:.5rem;z-index:0"></div>
</div>
