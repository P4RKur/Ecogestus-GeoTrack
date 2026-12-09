<?php

namespace App\Services\Tracks;

use App\Enums\FormKind;
use App\Models\Project;
use App\Models\ProjectFormVersion;
use App\Models\ProjectMemberDeparture;
use App\Models\Track;
use App\Models\TrackEvent;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Forms\FormDataValidator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Recebe um percurso finalizado. Idempotente por uuid: reenviar (ex.: resposta perdida
 * em rede fraca) devolve o que já existe, sem duplicar pontos.
 *
 * Também guarda as respostas ao formulário do percurso e as pausas/descargas marcadas na app;
 * as estatísticas do circuito deixam-nas de fora (TrackAnalyzer::analyzeWithEvents).
 */
class TrackUploadService
{
    public function __construct(private TrackAnalyzer $analyzer, private FormDataValidator $validator) {}

    /** @return array{uuid: string, status: string, reason?: string, message?: string, stats?: array} */
    public function store(User $user, array $data, ?string $deviceId): array
    {
        $project = Project::where('uuid', $data['project_uuid'])->first();
        // pode recolher agora, ou o percurso começou antes de a pessoa sair do projeto / passar a Consulta
        $canCollect = $project && ($user->isAdmin() || ($user->roleIn($project)?->canCollect() ?? false)
            || ProjectMemberDeparture::collectedBeforeLeaving($user, $project, Carbon::parse($data['started_at'])));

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

        $endedAt = Carbon::parse($data['ended_at']);
        $events = $this->events($data['events'] ?? [], $startedAt->getTimestamp(), $endedAt->getTimestamp());
        $result = $this->analyzer->analyzeWithEvents($points->all(), $events);
        [$form, $answers] = $this->answers($project, $data);

        try {
            $track = $this->insert($user, $project, $data, $deviceId, $points, $result, $startedAt, $endedAt, $events, $form, $answers);
        } catch (UniqueConstraintViolationException) {
            // O mesmo percurso chegou duas vezes ao mesmo tempo: o outro pedido gravou-o; responde como reenvio.
            return $this->store($user, $data, $deviceId);
        }

        return ['uuid' => $track->uuid, 'status' => 'created', 'stats' => $this->stats($track)];
    }

    private function insert(User $user, Project $project, array $data, ?string $deviceId, $points, array $result, Carbon $startedAt, Carbon $endedAt, array $events, $form, $answers): Track
    {
        return DB::transaction(function () use ($user, $project, $data, $deviceId, $points, $result, $startedAt, $endedAt, $events, $form, $answers) {
            $track = Track::create([
                'uuid' => $data['uuid'],
                'project_id' => $project->id,
                'user_id' => $user->id,
                'device_id' => $deviceId,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'form_version_id' => $form?->id,
                'form_data' => $answers,
                ...$this->columns($result),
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

            foreach ($events as $e) {
                $track->events()->create([
                    'type' => $e['type'],
                    'started_at' => Carbon::createFromTimestamp($e['start']),
                    'ended_at' => Carbon::createFromTimestamp($e['end']),
                    'latitude' => $e['lat'],
                    'longitude' => $e['lng'],
                    'end_latitude' => $e['end_lat'],
                    'end_longitude' => $e['end_lng'],
                ]);
            }

            $this->writeSegments($track, $result['segments']);

            AuditLogger::log('track.created', $track, $project, [
                'distance_m' => $result['distance_m'], 'duration_s' => $result['duration_s'],
            ], $user, $deviceId);

            return $track;
        });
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
        $events = $track->events()->get()->map(fn (TrackEvent $e) => $e->toAnalyzer())->all();
        $result = $this->analyzer->analyzeWithEvents($points, $events);

        $before = $this->stats($track);
        DB::transaction(function () use ($track, $result) {
            $track->update($this->columns($result));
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
            'pauses' => $t->pauses,
            'pause_s' => $t->pause_s,
            'unloads' => $t->unloads,
            'unload_s' => $t->unload_s,
            'unload_distance_m' => $t->unload_distance_m,
        ];
    }

    /** Colunas de tracks a partir do resultado do TrackAnalyzer. */
    private function columns(array $result): array
    {
        return collect($result)->only([
            'distance_m', 'duration_s', 'moving_s', 'stopped_s', 'stops', 'avg_speed_kmh', 'avg_moving_speed_kmh',
            'pauses', 'pause_s', 'unloads', 'unload_s', 'unload_distance_m',
        ])->all();
    }

    /**
     * Pausas e descargas recebidas da app, limpas: dentro do percurso, por ordem, sem sobreposições
     * (uma pausa esquecida aberta fecha no fim do percurso; a app já o faz, isto é a rede de segurança).
     *
     * @return list<array{type: string, start: int, end: int, lat: ?float, lng: ?float, end_lat: ?float, end_lng: ?float}>
     */
    private function events(array $raw, int $trackStart, int $trackEnd): array
    {
        $out = [];
        $last = $trackStart;
        $num = fn ($v) => is_numeric($v) ? (float) $v : null;
        foreach (collect($raw)->sortBy(fn ($e) => Carbon::parse($e['started_at'])->getTimestamp()) as $e) {
            if (! in_array($e['type'] ?? null, TrackEvent::TYPES, true)) {
                continue;
            }
            $start = max(Carbon::parse($e['started_at'])->getTimestamp(), $last, $trackStart);
            $end = min(isset($e['ended_at']) ? Carbon::parse($e['ended_at'])->getTimestamp() : $trackEnd, $trackEnd);
            if ($end <= $start) {
                continue;
            }
            $out[] = [
                'type' => $e['type'], 'start' => $start, 'end' => $end,
                'lat' => $num($e['lat'] ?? null), 'lng' => $num($e['lng'] ?? null),
                'end_lat' => $num($e['end_lat'] ?? null), 'end_lng' => $num($e['end_lng'] ?? null),
            ];
            $last = $end;
        }

        return $out;
    }

    /**
     * Respostas ao formulário do percurso, validadas com a versão com que foram preenchidas.
     * Nunca se recusa um percurso por causa do formulário (o GPS perdia-se): se algo não validar,
     * guarda-se o que veio, tal como veio.
     *
     * @return array{0: ?ProjectFormVersion, 1: ?array}
     */
    private function answers(Project $project, array $data): array
    {
        if (! isset($data['form_data']) || ! is_array($data['form_data'])) {
            return [null, null];
        }
        $form = isset($data['form_version'])
            ? $project->formVersionsOf(FormKind::Track)->where('version', (int) $data['form_version'])->first()
            : null;
        $form ??= $project->currentTrackFormVersion;
        if (! $form) {
            return [null, $data['form_data']];
        }
        $result = $this->validator->validate($form, $data['form_data'], requireComplete: true);

        return [$form, $result['errors'] ? $data['form_data'] : $result['data']];
    }
}
