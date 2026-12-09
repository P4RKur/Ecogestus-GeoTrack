<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Momento em que alguém deixou de poder recolher num projeto (ver ProjectUser::booted). */
class ProjectMemberDeparture extends Model
{
    protected $fillable = ['project_id', 'user_id', 'previous_role', 'left_at'];

    protected function casts(): array
    {
        return ['left_at' => 'datetime'];
    }

    /** O que esta pessoa recolheu antes de sair do projeto continua a ser aceite (registos e percursos offline). */
    public static function collectedBeforeLeaving(User $user, Project $project, ?Carbon $collectedAt): bool
    {
        return $collectedAt !== null && static::query()
            ->where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->where('left_at', '>', $collectedAt)
            ->exists();
    }
}
