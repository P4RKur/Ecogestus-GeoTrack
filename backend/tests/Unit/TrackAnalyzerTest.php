<?php

namespace Tests\Unit;

use App\Services\Tracks\TrackAnalyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Os mesmos casos correm no mobile (Dart) — ver docs/fixtures/tracks.json e docs/PERCURSOS.md. */
class TrackAnalyzerTest extends TestCase
{
    public static function cases(): array
    {
        $cases = json_decode(file_get_contents(__DIR__.'/../../../docs/fixtures/tracks.json'), true);

        return collect($cases)->mapWithKeys(fn ($c) => [$c['name'] => [$c['points'], $c['expect']]])->all();
    }

    #[DataProvider('cases')]
    public function test_fixture(array $points, array $expect): void
    {
        $points = array_map(fn ($p) => ['t' => strtotime($p['t'])] + $p, $points);
        $r = (new TrackAnalyzer)->analyze($points);

        $this->assertSame($expect['segments'], array_column($r['segments'], 'state'), 'segmentos');

        foreach (['distance_m', 'stopped_s', 'moving_s', 'avg_moving_speed_kmh'] as $k) {
            if (isset($expect[$k])) {
                [$min, $max] = $expect[$k];
                $this->assertGreaterThanOrEqual($min, $r[$k], $k);
                $this->assertLessThanOrEqual($max, $r[$k], $k);
            }
        }
        if (isset($expect['stops'])) {
            $this->assertSame($expect['stops'], $r['stops']);
        }

        // invariantes: sem buracos, durações somam o total, distância só em movimento
        $this->assertSame($r['duration_s'], $r['moving_s'] + $r['stopped_s']);
        for ($i = 1; $i < count($r['segments']); $i++) {
            $this->assertSame($r['segments'][$i - 1]['end'], $r['segments'][$i]['start']);
        }
        foreach ($r['segments'] as $s) {
            if ($s['state'] === 'stopped') {
                $this->assertSame(0.0, $s['distance_m']);
                $this->assertNotNull($s['lat']);
            }
        }
    }

    public function test_too_few_points(): void
    {
        $r = (new TrackAnalyzer)->analyze([['t' => 0, 'lat' => 16.88, 'lng' => -24.98, 'acc' => 5]]);
        $this->assertSame(0, $r['duration_s']);
        $this->assertSame([], $r['segments']);
    }
}
