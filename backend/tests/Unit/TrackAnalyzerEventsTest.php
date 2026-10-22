<?php

namespace Tests\Unit;

use App\Services\Tracks\TrackAnalyzer;
use PHPUnit\Framework\TestCase;

/** Pausas e descargas (docs/PERCURSOS.md §Pausas e descargas). */
class TrackAnalyzerEventsTest extends TestCase
{
    private const T0 = 1_791_000_000;

    /**
     * 0–300 s a pé para norte (1,2 m/s); 300–600 s pausa (sem pontos); 600–900 s a pé;
     * 900–1200 s descarga de carro para leste (5 m/s); 1200–1500 s a pé.
     */
    private function points(): array
    {
        $out = [];
        $lat = 32.8;
        $lng = -17.04;
        $add = function (int $from, int $to, float $dLat, float $dLng) use (&$out, &$lat, &$lng) {
            for ($t = $from; $t <= $to; $t += 5) {
                $out[] = ['t' => self::T0 + $t, 'lat' => $lat, 'lng' => $lng, 'acc' => 5.0];
                $lat += $dLat;
                $lng += $dLng;
            }
        };
        $walk = 6 / 111_320;                         // 6 m a cada 5 s
        $drive = 25 / (111_320 * cos(deg2rad(32.8))); // 25 m a cada 5 s, para leste
        $add(0, 300, $walk, 0);
        $add(600, 900, $walk, 0);
        $add(905, 1200, 0, $drive);
        $add(1205, 1500, $walk, 0);

        return $out;
    }

    private function events(): array
    {
        return [
            ['type' => 'pause', 'start' => self::T0 + 300, 'end' => self::T0 + 600, 'lat' => 32.8, 'lng' => -17.04],
            ['type' => 'unload', 'start' => self::T0 + 900, 'end' => self::T0 + 1200, 'lat' => 32.81, 'lng' => -17.04],
        ];
    }

    public function test_without_events_is_the_same_as_analyze(): void
    {
        $a = new TrackAnalyzer;
        $plain = $a->analyze($this->points());
        $with = $a->analyzeWithEvents($this->points(), []);

        $this->assertSame($plain['distance_m'], $with['distance_m']);
        $this->assertSame($plain['segments'], $with['segments']);
        $this->assertSame(0, $with['pauses']);
        $this->assertSame(0.0, $with['unload_distance_m']);
    }

    public function test_pause_and_unload_stay_out_of_the_circuit(): void
    {
        $r = (new TrackAnalyzer)->analyzeWithEvents($this->points(), $this->events());

        // circuito: só os três troços a pé (~360 m cada); a descarga (~1,5 km) fica à parte
        $this->assertEqualsWithDelta(1080, $r['distance_m'], 120);
        $this->assertEqualsWithDelta(1475, $r['unload_distance_m'], 150);
        $this->assertSame(1, $r['pauses']);
        $this->assertSame(300, $r['pause_s']);
        $this->assertSame(1, $r['unloads']);
        $this->assertSame(300, $r['unload_s']);

        // tempo do circuito sem a pausa nem a descarga
        $this->assertLessThanOrEqual(900, $r['duration_s']);
        $this->assertGreaterThan(800, $r['duration_s']);
        // a velocidade média é a de quem anda a pé, não a do carro da descarga
        $this->assertEqualsWithDelta(4.3, $r['avg_speed_kmh'], 0.8);

        // linha temporal: … pausa … descarga …, por ordem
        $states = array_column($r['segments'], 'state');
        $this->assertSame(['moving', 'pause', 'moving', 'unload', 'moving'], $states);
        $pause = $r['segments'][1];
        $this->assertSame([self::T0 + 300, self::T0 + 600, 300], [$pause['start'], $pause['end'], $pause['duration_s']]);
        $this->assertSame(32.8, $pause['lat']);
        $this->assertSame(0.0, $pause['distance_m']);
        $this->assertEqualsWithDelta(1475, $r['segments'][3]['distance_m'], 150);
    }
}
