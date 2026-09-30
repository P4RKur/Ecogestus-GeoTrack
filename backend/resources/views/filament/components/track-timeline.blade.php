@php
    /** @var \App\Models\Track $track */
    $track = $getRecord();
    $tz = config('geotrack.display_timezone');
    $segments = $track->segments()->get();
@endphp

@if ($segments->isEmpty())
    <p style="font-size:.875rem;opacity:.7">Sem segmentos.</p>
@else
    <table style="width:100%;font-size:.875rem;border-collapse:collapse">
        <thead>
            <tr style="text-align:left;opacity:.7">
                <th style="padding:.4rem .5rem">Estado</th>
                <th style="padding:.4rem .5rem">Início</th>
                <th style="padding:.4rem .5rem">Fim</th>
                <th style="padding:.4rem .5rem">Duração</th>
                <th style="padding:.4rem .5rem;text-align:right">Distância</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($segments as $s)
                <tr style="border-top:1px solid rgba(127,127,127,.2)">
                    <td style="padding:.4rem .5rem;font-weight:600;color:{{ $s->isStop() ? '#C8741E' : '#1E8E3E' }}">
                        {{ $s->isStop() ? '■ Parado' : '▶ Em movimento' }}
                    </td>
                    <td style="padding:.4rem .5rem">{{ $s->started_at->timezone($tz)->format('H:i:s') }}</td>
                    <td style="padding:.4rem .5rem">{{ $s->ended_at->timezone($tz)->format('H:i:s') }}</td>
                    <td style="padding:.4rem .5rem">{{ \App\Models\Track::formatDuration($s->duration_s) }}</td>
                    <td style="padding:.4rem .5rem;text-align:right">{{ $s->isStop() ? '—' : \App\Models\Track::formatDistance($s->distance_m) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
