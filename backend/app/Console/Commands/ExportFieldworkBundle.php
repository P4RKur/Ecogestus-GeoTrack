<?php

namespace App\Console\Commands;

use App\Models\Photo;
use App\Models\Project;
use App\Models\Record;
use App\Models\Track;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Exporta o trabalho de campo de um projeto (registos com fotografias e percursos) para um único
 * ficheiro JSON, para ser importado noutro servidor com geotrack:import-fieldwork.
 * Usado para trazer para produção dados recolhidos com uma app de teste ligada a outro servidor.
 */
class ExportFieldworkBundle extends Command
{
    protected $signature = 'geotrack:export-fieldwork
        {project : Id ou uuid do projeto de origem}
        {file : Ficheiro de saída (.json)}
        {--date= : Só um dia (AAAA-MM-DD, na hora de Lisboa), pela data de criação no telemóvel}
        {--user=* : Só destes utilizadores (email)}';

    protected $description = 'Exportar registos, fotografias e percursos de um projeto para importar noutro servidor';

    public function handle(): int
    {
        $project = Project::where(ctype_digit((string) $this->argument('project')) ? 'id' : 'uuid', $this->argument('project'))->first();

        if (! $project) {
            $this->error('Projeto não encontrado.');

            return self::FAILURE;
        }

        [$from, $to] = $this->period();

        $records = Record::with(['user', 'formVersion', 'photos'])
            ->where('project_id', $project->id)
            ->when($from, fn ($q) => $q->whereBetween('client_created_at', [$from, $to]))
            ->when($this->option('user'), fn ($q, $emails) => $q->whereHas('user', fn ($u) => $u->whereIn('email', $emails)))
            ->orderBy('client_created_at')
            ->get();

        $tracks = Track::with(['user', 'points'])
            ->where('project_id', $project->id)
            ->when($from, fn ($q) => $q->whereBetween('started_at', [$from, $to]))
            ->when($this->option('user'), fn ($q, $emails) => $q->whereHas('user', fn ($u) => $u->whereIn('email', $emails)))
            ->orderBy('started_at')
            ->get();

        $missing = 0;
        $bundle = [
            'format' => 'geotrack-fieldwork-1',
            'exported_at' => now()->toIso8601String(),
            'source' => ['app_url' => config('app.url'), 'project' => $project->name, 'project_uuid' => $project->uuid],
            // formulários de origem: o destino traduz as respostas pelas perguntas com o mesmo texto
            'forms' => $records->pluck('formVersion')->filter()->unique('id')
                ->mapWithKeys(fn ($v) => [$v->version => $v->schema])->all(),
            'records' => $records->map(function (Record $r) use (&$missing) {
                return [
                    'uuid' => $r->uuid,
                    'user_email' => $r->user->email,
                    'user_name' => $r->user->name,
                    'source_code' => $r->code,
                    'form_version' => $r->formVersion?->version,
                    'status' => $r->status,
                    'form_data' => $r->form_data,
                    'latitude' => $r->latitude,
                    'longitude' => $r->longitude,
                    'gps_accuracy' => $r->gps_accuracy,
                    'altitude' => $r->altitude,
                    'location_timestamp' => $r->location_timestamp?->toIso8601String(),
                    'location_source' => $r->location_source,
                    'device_id' => $r->device_id,
                    'client_created_at' => $r->client_created_at?->toIso8601String(),
                    'client_updated_at' => $r->client_updated_at?->toIso8601String(),
                    'photos' => $r->photos->map(function (Photo $p) use (&$missing) {
                        $content = $p->isUploaded() && Photo::disk()->exists($p->storage_key)
                            ? Photo::disk()->get($p->storage_key) : null;
                        $missing += $content === null ? 1 : 0;

                        return [
                            'uuid' => $p->uuid,
                            'position' => $p->position,
                            'is_primary' => $p->is_primary,
                            'field_key' => $p->field_key,
                            'latitude' => $p->latitude,
                            'longitude' => $p->longitude,
                            'captured_at' => $p->captured_at?->toIso8601String(),
                            'sha256' => $p->sha256,
                            'mime_type' => $p->mime_type,
                            'width' => $p->width,
                            'height' => $p->height,
                            'content_base64' => $content === null ? null : base64_encode($content),
                        ];
                    })->all(),
                ];
            })->all(),
            'tracks' => $tracks->map(fn (Track $t) => [
                'uuid' => $t->uuid,
                'user_email' => $t->user->email,
                'user_name' => $t->user->name,
                'device_id' => $t->device_id,
                'started_at' => $t->started_at->toIso8601String(),
                'ended_at' => $t->ended_at->toIso8601String(),
                'points' => $t->points->map(fn ($p) => [
                    't' => $p->recorded_at->toIso8601String(),
                    'lat' => $p->latitude,
                    'lng' => $p->longitude,
                    'acc' => $p->accuracy,
                    'alt' => $p->altitude,
                    'speed' => $p->speed,
                ])->all(),
            ])->all(),
        ];

        file_put_contents($this->argument('file'), json_encode($bundle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $photos = $records->sum(fn ($r) => $r->photos->count());
        $this->table(['Utilizador', 'Registos', 'Percursos'], $records->groupBy('user.name')->keys()
            ->merge($tracks->groupBy('user.name')->keys())->unique()->map(fn ($name) => [
                $name, $records->where('user.name', $name)->count(), $tracks->where('user.name', $name)->count(),
            ])->all());
        $this->info("Exportado: {$records->count()} registo(s), {$photos} fotografia(s), {$tracks->count()} percurso(s) → ".$this->argument('file')
            .' ('.number_format(filesize($this->argument('file')) / 1048576, 1, ',', '.').' MB)');

        if ($missing) {
            $this->warn("{$missing} fotografia(s) ainda sem ficheiro no servidor (o telemóvel ainda não as enviou).");
        }

        return self::SUCCESS;
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function period(): array
    {
        if (! $date = $this->option('date')) {
            return [null, null];
        }
        $day = Carbon::parse($date, config('geotrack.display_timezone'));

        return [$day->copy()->startOfDay()->utc(), $day->copy()->endOfDay()->utc()];
    }
}
