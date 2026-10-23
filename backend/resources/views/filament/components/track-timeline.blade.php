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
                {{-- pausas e descargas (marcadas pelo técnico) com fundo, para se distinguirem do que o GPS calculou --}}
                <tr style="border-top:1px solid rgba(127,127,127,.2){{ in_array($s->state, ['pause', 'unload'], true) ? ';background:'.$s->color().'14' : '' }}">
                    <td style="padding:.4rem .5rem;font-weight:600;color:{{ $s->color() }}">
                        {{ $s->symbol() }} {{ $s->label() }}
                    </td>
                    <td style="padding:.4rem .5rem">{{ $s->started_at->timezone($tz)->format('H:i:s') }}</td>
                    <td style="padding:.4rem .5rem">{{ $s->ended_at->timezone($tz)->format('H:i:s') }}</td>
                    <td style="padding:.4rem .5rem">{{ \App\Models\Track::formatDuration($s->duration_s) }}</td>
                    <td style="padding:.4rem .5rem;text-align:right">{{ $s->hasDistance() ? \App\Models\Track::formatDistance($s->distance_m) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($track->pauses || $track->unloads)
        <p style="font-size:.8rem;opacity:.75;margin-top:.5rem">
            O tempo das pausas e das descargas e a distância das descargas não entram nas contas do circuito
            (distância, tempos em movimento e parado, velocidades).
        </p>
    @endif
@endif
