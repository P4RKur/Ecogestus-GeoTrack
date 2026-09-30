<?php

namespace App\Services\Tracks;

use App\Models\Project;
use App\Models\Track;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Recebe um percurso finalizado. Idempotente por uuid: reenviar (ex.: resposta perdida
 * em rede fraca) devolve o que já existe, sem duplicar pontos.
 */
class TrackUploadService
{
    public function __construct(private TrackAnalyzer $analyzer) {}

    /** @return array{uuid: string, status: string, reason?: string, message?: string, stats?: array} */
    public function store(User $user, array $data, ?string $deviceId): array
    {
        $project = Project::where('uuid', $data['project_uuid'])->first();
        $canCollect = $project && ($user->isAdmin() || ($user->roleIn($project)?->canCollect() ?? false));

        if (! $canCollect) {
            return ['uuid' => $data['uuid'], 'status' => 'rejected', 'reason' => 'forbidden', 'message' => 'Sem acesso a este projeto.'];
        }

        if ($existing = Track::where('uuid', $data['uuid'])->first()) {
            return $existing->user_id === $user->id
                ? ['uuid' => $existing->uuid, 'status' => 'unchanged', 'stats' => $this->stats($existing)]
                : ['uuid' => $data['uuid'], 'status' => 'rejected', 'reason' => 'forbidden', 'message' => 'Percurso de outro utilizador.'];
        }

        $startedAt = Carbon::parse($data['started_at']);
        if (! $project->acceptsRecordsCreatedAt($startedAt)) {
            return ['uuid' => $data['uuid'], 'status' => 'rejected', 'reason' => 'project_closed', 'message' => 'O projeto não aceita novos percursos.'];
        }

        $points = collect($data['points'])
            ->map(fn ($p) => [
                't' => Carbon::parse($p['t'])->getTimestamp(),
                'lat' => (float) $p['lat'],
                'lng' => (float) $p['lng'],
                'acc' => isset($p['acc']) ? (float) $p['acc'] : null,
                'alt' => isset($p['alt']) ? (float) $p['alt'] : null,
                'speed' => isset($p['speed']) ? (float) $p['speed'] : null,
            ])
            ->sortBy('t')
            ->unique('t')
            ->values();

        $result = $this->analyzer->analyze($points->all());

        $track = DB::transaction(function () use ($user, $project, $data, $deviceId, $points, $result, $startedAt) {
            $track = Track::create([
                'uuid' => $data['uuid'],
                'project_id' => $project->id,
                'user_id' => $user->id,
                'device_id' => $deviceId,
                'started_at' => $startedAt,
                'ended_at' => Carbon::parse($data['ended_at']),
                'distance_m' => $result['distance_m'],
                'duration_s' => $result['duration_s'],
                'moving_s' => $result['moving_s'],
                'stopped_s' => $result['stopped_s'],
                'stops' => $result['stops'],
                'avg_speed_kmh' => $result['avg_speed_kmh'],
                'avg_moving_speed_kmh' => $result['avg_moving_speed_kmh'],
                'points_count' => $points->count(),
                'min_lat' => $points->min('lat'),
                'min_lng' => $points->min('lng'),
                'max_lat' => $points->max('lat'),
                'max_lng' => $points->max('lng'),
            ]);

            foreach ($points->chunk(1000) as $chunk) {
                DB::table('track_points')->insert($chunk->map(fn ($p) => [
                    'track_id' => $track->id,
                    'recorded_at' => Carbon::createFromTimestamp($p['t']),
                    'latitude' => $p['lat'],
                    'longitude' => $p['lng'],
                    'accuracy' => $p['acc'],
                    'altitude' => $p['alt'],
                    'speed' => $p['speed'],
                ])->all());
            }

            $this->writeSegments($track, $result['segments']);

            AuditLogger::log('track.created', $track, $project, [
                'distance_m' => $result['distance_m'], 'duration_s' => $result['duration_s'],
            ], $user, $deviceId);

            return $track;
        });

        return ['uuid' => $track->uuid, 'status' => 'created', 'stats' => $this->stats($track)];
    }

    /**
     * Volta a calcular estatísticas e segmentos a partir dos pontos guardados
     * (depois de uma afinação do algoritmo). Devolve true se algo mudou.
     */
    public function recompute(Track $track): bool
    {
        $points = $track->points()->get()->map(fn ($p) => [
            't' => $p->recorded_at->getTimestamp(),
            'lat' => (float) $p->latitude,
            'lng' => (float) $p->longitude,
            'acc' => $p->accuracy !== null ? (float) $p->accuracy : null,
        ])->all();
        $result = $this->analyzer->analyze($points);

        $before = $this->stats($track);
        DB::transaction(function () use ($track, $result) {
            $track->update(collect($result)->only([
                'distance_m', 'duration_s', 'moving_s', 'stopped_s', 'stops', 'avg_speed_kmh', 'avg_moving_speed_kmh',
            ])->all());
            $track->segments()->delete();
            $this->writeSegments($track, $result['segments']);
        });

        return $before != $this->stats($track->refresh());
    }

    private function writeSegments(Track $track, array $segments): void
    {
        foreach ($segments as $i => $s) {
            $track->segments()->create([
                'position' => $i,
                'state' => $s['state'],
                'started_at' => Carbon::createFromTimestamp($s['start']),
                'ended_at' => Carbon::createFromTimestamp($s['end']),
                'duration_s' => $s['duration_s'],
                'distance_m' => $s['distance_m'],
                'latitude' => $s['lat'],
                'longitude' => $s['lng'],
            ]);
        }
    }

    public function stats(Track $t): array
    {
        return [
            'distance_m' => $t->distance_m,
            'duration_s' => $t->duration_s,
            'moving_s' => $t->moving_s,
            'stopped_s' => $t->stopped_s,
            'stops' => $t->stops,
            'avg_speed_kmh' => $t->avg_speed_kmh,
            'avg_moving_speed_kmh' => $t->avg_moving_speed_kmh,
        ];
    }
}
