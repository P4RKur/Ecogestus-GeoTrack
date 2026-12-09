<?php

namespace App\Models;

use App\Enums\ProjectRole;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;

class ProjectUser extends Pivot
{
    protected $table = 'project_users';

    public $incrementing = true;

    protected function casts(): array
    {
        return ['role' => ProjectRole::class];
    }

    /**
     * - Removido do projeto, ou passado a Consulta: fica registado quando, para o servidor aceitar o que a pessoa
     *   recolheu antes (dados ainda por enviar no telemóvel).
     * - Mudança de papel: muda o que a pessoa vê (gestor vê toda a equipa) → a app volta a descarregar o projeto.
     */
    protected static function booted(): void
    {
        static::deleting(function (ProjectUser $pivot) {
            // ao remover pela relação o pivot vem só com as chaves: o papel lê-se da tabela
            $role = ProjectRole::tryFrom((string) DB::table('project_users')
                ->where('project_id', $pivot->project_id)
                ->where('user_id', $pivot->user_id)
                ->value('role'));

            if ($role?->canCollect()) {
                self::departed($pivot, $role);
            }
        });

        static::updated(function (ProjectUser $pivot) {
            if (! $pivot->wasChanged('role')) {
                return;
            }

            $before = ProjectRole::tryFrom((string) $pivot->getRawOriginal('role'));
            if ($before?->canCollect() && ! $pivot->role?->canCollect()) {
                self::departed($pivot, $before);
            }

            Project::whereKey($pivot->project_id)->increment('sync_epoch');
        });
    }

    private static function departed(ProjectUser $pivot, ProjectRole $role): void
    {
        ProjectMemberDeparture::create([
            'project_id' => $pivot->project_id,
            'user_id' => $pivot->user_id,
            'previous_role' => $role->value,
            'left_at' => now(),
        ]);
    }
}
