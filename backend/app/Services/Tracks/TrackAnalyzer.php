<?php

namespace App\Services\Tracks;

/**
 * Estatísticas de um percurso: distância, tempos em movimento/parado e segmentos.
 *
 * ATENÇÃO: espelho de mobile/lib/core/tracking/track_analyzer.dart — ambos testados com
 * docs/fixtures/tracks.json. O algoritmo está descrito em docs/PERCURSOS.md; alterar um
 * implica alterar o outro.
 */
class TrackAnalyzer
{
    public const MAX_ACCURACY_M = 50;

    public const ANCHOR_MIN_M = 5;

    public const WINDOW_S = 30;

    public const MIN_HISTORY_S = 20;

    public const MIN_DISPLACEMENT_M = 15;

    public const MIN_SPEED_MS = 0.5;

    public const MIN_STOP_S = 60;

    public const MIN_MOVE_BETWEEN_STOPS_S = 30;

    /** Suavização: média ponderada (1/precisão²) dos pontos até SMOOTH_HALF_WINDOW_S antes e depois. */
    public const SMOOTH_HALF_WINDOW_S = 10;

    /** Precisão mínima atribuída a um ponto suavizado (o GPS nunca é melhor do que isto). */
    public const SMOOTH_MIN_ACCURACY_M = 3.0;

    /**
     * Percurso com pausas e descargas marcadas pelo técnico (docs/PERCURSOS.md §Pausas e descargas).
     *
     * O circuito são os pontos fora dos eventos, analisados troço a troço (entre eventos) com analyze();
     * os eventos entram nos segmentos com o estado "pause" ou "unload". Pausa: sem pontos, o tempo não
     * conta. Descarga: os pontos lá dentro medem a distância da descarga, fora das contas do circuito.
     * Sem eventos, o resultado é igual ao de analyze().
     *
     * @param  list<array{t: int, lat: float, lng: float, acc?: float|null}>  $points
     * @param  list<array{type: string, start: int, end: int, lat?: float|null, lng?: float|null}>  $events
     */
    public function analyzeWithEvents(array $points, array $events): array
    {
        usort($events, fn ($a, $b) => $a['start'] <=> $b['start']);
        $extra = ['pauses' => 0, 'pause_s' => 0, 'unloads' => 0, 'unload_s' => 0, 'unload_distance_m' => 0.0];

        if ($events === []) {
            return $this->analyze($points) + $extra;
        }

        $segments = [];
        $used = 0;
        $after = PHP_INT_MIN; // o troço seguinte começa depois do fim do último evento
        foreach ($events as $e) {
            $piece = $this->analyze(array_values(array_filter($points, fn ($x) => $x['t'] > $after && $x['t'] < $e['start'])));
            array_push($segments, ...$piece['segments']);
            $used += $piece['points_used'];

            $distance = 0.0;
            if ($e['type'] === 'unload') {
                $distance = $this->analyze(array_values(array_filter($points, fn ($x) => $x['t'] >= $e['start'] && $x['t'] <= $e['end'])))['distance_m'];
                $extra['unloads']++;
                $extra['unload_s'] += $e['end'] - $e['start'];
                $extra['unload_distance_m'] += $distance;
            } else {
                $extra['pauses']++;
                $extra['pause_s'] += $e['end'] - $e['start'];
            }

            $segments[] = [
                'state' => $e['type'],
                'start' => $e['start'],
                'end' => $e['end'],
                'duration_s' => $e['end'] - $e['start'],
                'distance_m' => round($distance, 1),
                'lat' => isset($e['lat']) ? round((float) $e['lat'], 7) : null,
                'lng' => isset($e['lng']) ? round((float) $e['lng'], 7) : null,
            ];
            $after = max($after, $e['end']);
        }

        $piece = $this->analyze(array_values(array_filter($points, fn ($x) => $x['t'] > $after)));
        array_push($segments, ...$piece['segments']);
        $used += $piece['points_used'];

        $extra['unload_distance_m'] = round($extra['unload_distance_m'], 1);

        return $this->totals($segments, $used) + $extra;
    }

    /**
     * @param  list<array{t: int, lat: float, lng: float, acc?: float|null}>  $points  t em segundos (epoch)
     * @return array{distance_m: float, duration_s: int, moving_s: int, stopped_s: int, stops: int,
     *               avg_speed_kmh: float, avg_moving_speed_kmh: float, points_used: int,
     *               segments: list<array{state: string, start: int, end: int, duration_s: int, distance_m: float, lat: ?float, lng: ?float}>}
     */
    public function analyze(array $points): array
    {
        usort($points, fn ($a, $b) => $a['t'] <=> $b['t']);
        $p = array_values(array_filter($points, fn ($x) => ($x['acc'] ?? 0) <= self::MAX_ACCURACY_M));
        $n = count($p);

        if ($n < 2) {
            return $this->totals([], $n);
        }

        // 0. suavização: tira o tremor do GPS (andar devagar com ±10–25 m passa a ser detetado)
        $p = $this->smooth($p);

        // 1. distância entre âncoras (contra o tremor do GPS)
        $d = array_fill(0, $n, 0.0);
        $anchor = $p[0];
        for ($i = 1; $i < $n; $i++) {
            $dist = self::haversine($anchor, $p[$i]);
            if ($dist > max(self::ANCHOR_MIN_M, (float) ($anchor['acc'] ?? 0))) {
                $d[$i] = $dist;
                $anchor = $p[$i];
            }
        }

        // 2. estado de cada ponto (janela de WINDOW_S)
        $state = array_fill(0, $n, null);
        $j = -1;
        for ($i = 1; $i < $n; $i++) {
            while ($j + 1 < $i && $p[$j + 1]['t'] <= $p[$i]['t'] - self::WINDOW_S) {
                $j++;
            }
            $ref = $j >= 0 ? $j : ($p[$i]['t'] - $p[0]['t'] >= self::MIN_HISTORY_S ? 0 : null);
            if ($ref === null) {
                continue;
            }
            $disp = self::haversine($p[$ref], $p[$i]);
            $dt = max(1, $p[$i]['t'] - $p[$ref]['t']);
            $threshold = max(self::MIN_DISPLACEMENT_M, 2 * max((float) ($p[$ref]['acc'] ?? 0), (float) ($p[$i]['acc'] ?? 0)));
            $state[$i] = ($disp >= $threshold && $disp / $dt >= self::MIN_SPEED_MS) ? 'moving' : 'stopped';
        }

        // estados por decidir herdam o seguinte (ou o anterior, no fim)
        $next = null;
        for ($i = $n - 1; $i >= 1; $i--) {
            $state[$i] ??= $next;
            $next = $state[$i];
        }
        $prev = null;
        for ($i = 1; $i < $n; $i++) {
            $state[$i] ??= $prev ?? 'stopped';
            $prev = $state[$i];
        }

        // 3. intervalos → segmentos
        $runs = [];
        for ($i = 1; $i < $n; $i++) {
            $runs[] = ['state' => $state[$i], 'start' => $p[$i - 1]['t'], 'end' => $p[$i]['t'], 'dist' => $d[$i], 'pts' => [$i]];
        }
        $runs = $this->coalesce($runs);

        // 4. limpeza: paragens curtas → movimento (só se o percurso tiver movimento: um percurso
        // curto sem sair do sítio é uma paragem); movimentos curtos entre paragens → paragem
        $hasMoving = in_array('moving', array_column($runs, 'state'), true);
        foreach ($runs as &$r) {
            if ($hasMoving && $r['state'] === 'stopped' && $r['end'] - $r['start'] < self::MIN_STOP_S) {
                $r['state'] = 'moving';
            }
        }
        unset($r);
        $runs = $this->coalesce($runs);

        for ($k = 1; $k < count($runs) - 1; $k++) {
            if ($runs[$k]['state'] === 'moving' && $runs[$k]['end'] - $runs[$k]['start'] < self::MIN_MOVE_BETWEEN_STOPS_S
                && $runs[$k - 1]['state'] === 'stopped' && $runs[$k + 1]['state'] === 'stopped') {
                $runs[$k]['state'] = 'stopped';
            }
        }
        $runs = $this->coalesce($runs);

        // 5. segmentos finais
        $segments = array_map(function ($r) use ($p) {
            $stopped = $r['state'] === 'stopped';
            $lat = $lng = null;
            if ($stopped) {
                $lat = array_sum(array_map(fn ($i) => $p[$i]['lat'], $r['pts'])) / count($r['pts']);
                $lng = array_sum(array_map(fn ($i) => $p[$i]['lng'], $r['pts'])) / count($r['pts']);
            }

            return [
                'state' => $r['state'],
                'start' => $r['start'],
                'end' => $r['end'],
                'duration_s' => $r['end'] - $r['start'],
                'distance_m' => $stopped ? 0.0 : round($r['dist'], 1),
                'lat' => $lat !== null ? round($lat, 7) : null,
                'lng' => $lng !== null ? round($lng, 7) : null,
            ];
        }, $runs);

        return $this->totals($segments, $n);
    }

    /**
     * Cada ponto passa a ser a média ponderada (peso 1/precisão²) dos pontos a menos de
     * SMOOTH_HALF_WINDOW_S segundos; a sua precisão passa a max(3 m, metade da original,
     * 1/√Σpeso). Espelho exato em mobile/lib/core/tracking/track_analyzer.dart.
     */
    private function smooth(array $p): array
    {
        $n = count($p);
        $out = [];
        $lo = 0;
        for ($i = 0; $i < $n; $i++) {
            while ($p[$lo]['t'] < $p[$i]['t'] - self::SMOOTH_HALF_WINDOW_S) {
                $lo++;
            }
            $sw = 0.0;
            $sLat = 0.0;
            $sLng = 0.0;
            for ($k = $lo; $k < $n && $p[$k]['t'] <= $p[$i]['t'] + self::SMOOTH_HALF_WINDOW_S; $k++) {
                $a = max(1.0, (float) ($p[$k]['acc'] ?? 10.0));
                $w = 1.0 / ($a * $a);
                $sw += $w;
                $sLat += $w * $p[$k]['lat'];
                $sLng += $w * $p[$k]['lng'];
            }
            $out[] = [
                't' => $p[$i]['t'],
                'lat' => $sLat / $sw,
                'lng' => $sLng / $sw,
                'acc' => max(self::SMOOTH_MIN_ACCURACY_M, 0.5 * (float) ($p[$i]['acc'] ?? 0), 1.0 / sqrt($sw)),
            ];
        }

        return $out;
    }

    private function coalesce(array $runs): array
    {
        $out = [];
        foreach ($runs as $r) {
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last]['state'] === $r['state']) {
                $out[$last]['end'] = $r['end'];
                $out[$last]['dist'] += $r['dist'];
                array_push($out[$last]['pts'], ...$r['pts']);
            } else {
                $out[] = $r;
            }
        }

        return $out;
    }

    private function totals(array $segments, int $used): array
    {
        $moving = array_sum(array_map(fn ($s) => $s['state'] === 'moving' ? $s['duration_s'] : 0, $segments));
        $stopped = array_sum(array_map(fn ($s) => $s['state'] === 'stopped' ? $s['duration_s'] : 0, $segments));
        // só o circuito: a distância das descargas é contada à parte (analyzeWithEvents)
        $circuit = array_filter($segments, fn ($s) => $s['state'] === 'moving' || $s['state'] === 'stopped');
        $distance = round(array_sum(array_column($circuit, 'distance_m')), 1);
        $duration = $moving + $stopped;

        return [
            'distance_m' => $distance,
            'duration_s' => $duration,
            'moving_s' => $moving,
            'stopped_s' => $stopped,
            'stops' => count(array_filter($segments, fn ($s) => $s['state'] === 'stopped')),
            'avg_speed_kmh' => $duration > 0 ? round($distance / $duration * 3.6, 2) : 0.0,
            'avg_moving_speed_kmh' => $moving > 0 ? round($distance / $moving * 3.6, 2) : 0.0,
            'points_used' => $used,
            'segments' => $segments,
        ];
    }

    public static function haversine(array $a, array $b): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }
}
