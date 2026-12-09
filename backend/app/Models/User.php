<?php

namespace App\Models;

use App\Enums\ProjectRole;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $attributes = [
        'role' => 'technician',
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'initials',
        'phone',
        'is_active',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Sessões das apps (tokens Sanctum) terminam quando a palavra-passe muda — por qualquer via: app, painel,
     * email de recuperação ou administrador — e quando a conta é desativada. Quem muda a própria palavra-passe
     * na app mantém a sessão desse telemóvel. Os dados por enviar ficam no telemóvel até novo login (docs/API.md).
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            $deactivated = $user->wasChanged('is_active') && ! $user->is_active;

            if (! $deactivated && ! $user->wasChanged('password')) {
                return;
            }

            $tokens = $user->tokens();
            $current = request()->user()?->is($user) ? request()->user()->currentAccessToken() : null;

            if (! $deactivated && $current instanceof PersonalAccessToken) {
                $tokens->whereKeyNot($current->getKey());
            }

            $tokens->delete();
        });
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_users')
            ->using(ProjectUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function records(): HasMany
    {
        return $this->hasMany(Record::class);
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function roleIn(Project $project): ?ProjectRole
    {
        $role = $this->projects()->whereKey($project->getKey())->first()?->pivot->role;

        return $role instanceof ProjectRole ? $role : ProjectRole::tryFrom((string) $role);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->isAdmin();
    }

    /** Iniciais usadas no código provisório offline (ex: "CN"). */
    public function resolvedInitials(): string
    {
        if ($this->initials) {
            return strtoupper($this->initials);
        }

        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->pipe(fn ($c) => $c->first().($c->count() > 1 ? $c->last() : ''));
    }
}
