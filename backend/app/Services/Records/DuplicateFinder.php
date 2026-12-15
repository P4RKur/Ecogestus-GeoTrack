<?php

namespace App\Services\Records;

use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Possíveis duplicados: pares de registos do mesmo projeto a menos da distância definida no projeto
 * (settings.duplicate_radius_m; 0 = desligado), sem os pares já marcados como "não é duplicado".
 * Só lê: nunca apaga nem junta registos — é o administrador que decide, registo a registo.
 */
class DuplicateFinder
{
    /** @return Collection<int, object{a_id: int, b_id: int, project_id: int, distance: float}> */
    public function pairs(?int $projectId = null): Collection
    {
        $default = (int) Project::DEFAULT_SETTINGS['duplicate_radius_m'];

        return collect(DB::select(<<<SQL
            with radius as (
                select id, coalesce(nullif(settings::jsonb ->> 'duplicate_radius_m', '')::numeric, {$default}) as m
                from projects
            )
            select a.id as a_id, b.id as b_id, a.project_id, round(ST_Distance(a.geom, b.geom)::numeric, 1)::float as distance
            from records a
            join radius r on r.id = a.project_id and r.m > 0
            join records b on b.project_id = a.project_id and b.id > a.id and b.deleted_at is null
                and b.geom is not null and ST_DWithin(a.geom, b.geom, r.m)
            where a.deleted_at is null and a.geom is not null
              and (cast(? as bigint) is null or a.project_id = ?)
              and not exists (select 1 from duplicate_dismissals x where x.record_a_id = a.id and x.record_b_id = b.id)
            order by distance, a.id, b.id
            SQL, [$projectId, $projectId]));
    }
}
