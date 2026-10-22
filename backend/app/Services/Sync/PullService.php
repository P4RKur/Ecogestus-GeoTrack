<?php

namespace App\Services\Sync;

use App\Enums\ProjectRole;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\RecordResource;
use App\Models\Project;
use App\Models\ProjectFormVersion;
use App\Models\Record;
use App\Models\User;

/**
 * Devolve ao dispositivo o estado de que precisa para trabalhar offline.
 *
 * - projetos e formulários: lista completa (são poucos) — o que não vier deve ser
 *   removido do dispositivo, depois de sincronizados os registos locais;
 * - registos: incrementais por projeto, com cursor = sync_seq (ver trigger na migração).
 *   Cursor por projeto para que, ao entrar num projeto novo, o técnico receba o histórico.
 */
class PullService
{
    /**
     * @param  array<string, int>  $cursors  project_uuid => último sync_seq recebido
     * @param  string[]  $knownForms  uuids de versões de formulário que o dispositivo já tem
     */
    public function pull(User $user, array $cursors, array $knownForms = []): array
    {
        $projects = Project::query()
            ->visibleTo($user)
            ->notArchived()
            ->where('status', '!=', 'draft')
            ->with(['currentFormVersion', 'currentTrackFormVersion'])
            ->withCount(['records' => fn ($q) => $q->where('user_id', $user->id)])
            ->get();

        $roles = $user->projects()->pluck('project_users.role', 'projects.id');

        // formulários do registo e do percurso que o dispositivo ainda não tem
        $forms = $projects->pluck('currentFormVersion')->merge($projects->pluck('currentTrackFormVersion'))->filter()
            ->reject(fn (ProjectFormVersion $f) => in_array($f->uuid, $knownForms, true))
            ->map(fn (ProjectFormVersion $f) => [
                'uuid' => $f->uuid,
                'project_uuid' => $projects->firstWhere('id', $f->project_id)->uuid,
                'form' => $f->form->value,
                'version' => $f->version,
                'schema' => $f->schema,
            ])->values();

        $budget = config('geotrack.sync.pull_page_size');
        $records = [];
        $nextCursors = [];
        $hasMore = false;

        foreach ($projects as $project) {
            $cursor = (int) ($cursors[$project->uuid] ?? 0);
            $nextCursors[$project->uuid] = $cursor;

            if ($budget <= 0) {
                $hasMore = true;

                continue;
            }

            $query = Record::withTrashed()
                ->where('project_id', $project->id)
                ->where('sync_seq', '>', $cursor)
                ->orderBy('sync_seq')
                ->with(['photos', 'user:id,uuid,name', 'formVersion:id,version'])
                ->limit($budget + 1);

            // Gestores do projeto veem sempre a equipa toda (revêem e corrigem registos no terreno).
            $seesAll = $user->isAdmin()
                || ($roles[$project->id] ?? null) === ProjectRole::Manager->value
                || $project->setting('technicians_see_all_records');

            if (! $seesAll) {
                $query->where('user_id', $user->id);
            }

            $page = $query->get();

            if ($page->count() > $budget) {
                $page = $page->take($budget);
                $hasMore = true;
            }

            $budget -= $page->count();

            if ($page->isNotEmpty()) {
                $page->each->setRelation('project', $project);
                $nextCursors[$project->uuid] = $page->last()->sync_seq;
                array_push($records, ...RecordResource::collection($page)->resolve());
            }
        }

        $user->forceFill(['last_seen_at' => now()])->saveQuietly();

        return [
            'server_time' => now()->toIso8601String(),
            'projects' => $projects->map(fn ($p) => (new ProjectResource($p))
                ->withRole($roles[$p->id] ?? ($user->isAdmin() ? 'manager' : null))
                ->resolve())->values(),
            'forms' => $forms,
            'records' => $records,
            'cursors' => $nextCursors,
            'has_more' => $hasMore,
        ];
    }
}
