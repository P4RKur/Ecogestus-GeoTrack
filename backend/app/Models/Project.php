<?php

namespace App\Models;

use App\Enums\FormKind;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    use HasFactory, HasUuids;

    public const DEFAULT_SETTINGS = [
        'technicians_see_all_records' => true,
        'gps_good_accuracy_m' => 10,
        'gps_max_accuracy_m' => 25,
        'max_photos' => 10,
        // Aviso de registo duplicado: outro registo do projeto a menos de X metros (0 = desligado).
        // 10 m ≈ precisão do GPS em 95% dos registos de produção (análise de dez. 2026).
        'duplicate_radius_m' => 10,
    ];

    /** Distância (m) do aviso de duplicados; 0 = desligado. */
    public function duplicateRadius(): int
    {
        return max(0, (int) (($this->settings ?? [])['duplicate_radius_m'] ?? self::DEFAULT_SETTINGS['duplicate_radius_m']));
    }

    protected $attributes = [
        'status' => 'draft',
        'settings' => '{}',
        'next_record_number' => 1,
    ];

    protected $fillable = [
        'name', 'description', 'client', 'country', 'municipality', 'location',
        'code_prefix', 'start_date', 'end_date', 'status', 'settings', 'created_by', 'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'archived_at' => 'datetime',
            'form_unlocked_at' => 'datetime',
            'track_form_unlocked_at' => 'datetime',
            'status' => ProjectStatus::class,
            'settings' => 'array',
        ];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** Mudar quem vê os registos da equipa obriga as apps a voltar a descarregar o projeto (sync_epoch). */
    protected static function booted(): void
    {
        static::saving(function (Project $project) {
            if (! $project->exists || ! $project->isDirty('settings')) {
                return;
            }

            $key = 'technicians_see_all_records';
            $before = (json_decode((string) $project->getRawOriginal('settings'), true) ?: [])[$key] ?? self::DEFAULT_SETTINGS[$key];
            $after = ($project->settings ?? [])[$key] ?? self::DEFAULT_SETTINGS[$key];

            if ((bool) $before !== (bool) $after) {
                $project->sync_epoch = (int) $project->sync_epoch + 1;
            }
        });
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_users')
            ->using(ProjectUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    // Formulário do registo (formFields/formVersions/currentFormVersion) e do percurso (track*).
    // Ao criar perguntas ou versões por estas relações, indique sempre 'form' (a coluna vale 'record' por omissão).

    public function formFields(): HasMany
    {
        return $this->formFieldsOf(FormKind::Record);
    }

    public function trackFormFields(): HasMany
    {
        return $this->formFieldsOf(FormKind::Track);
    }

    public function formFieldsOf(FormKind $kind): HasMany
    {
        return $this->hasMany(ProjectFormField::class)->where('form', $kind->value)->orderBy('order');
    }

    public function formVersions(): HasMany
    {
        return $this->formVersionsOf(FormKind::Record);
    }

    public function formVersionsOf(FormKind $kind): HasMany
    {
        return $this->hasMany(ProjectFormVersion::class)->where('form', $kind->value);
    }

    public function currentFormVersion(): BelongsTo
    {
        return $this->belongsTo(ProjectFormVersion::class, 'current_form_version_id');
    }

    public function currentTrackFormVersion(): BelongsTo
    {
        return $this->belongsTo(ProjectFormVersion::class, 'current_track_form_version_id');
    }

    public function currentFormVersionOf(FormKind $kind): ?ProjectFormVersion
    {
        return $kind === FormKind::Record ? $this->currentFormVersion : $this->currentTrackFormVersion;
    }

    /** O projeto pede um formulário ao iniciar um percurso (versão publicada com pelo menos uma pergunta)? */
    public function hasTrackForm(): bool
    {
        return ($this->currentTrackFormVersion?->fields() ?? []) !== [];
    }

    public function records(): HasMany
    {
        return $this->hasMany(Record::class);
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Administrador responsável: o único que pode abrir exceções ao bloqueio do formulário. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function scopeNotArchived(Builder $q): Builder
    {
        return $q->whereNull('archived_at');
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }

        return $q->whereHas('members', fn ($m) => $m->whereKey($user->getKey()));
    }

    public function setting(string $key): mixed
    {
        return ($this->settings ?? [])[$key] ?? self::DEFAULT_SETTINGS[$key] ?? null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * O servidor aceita um registo criado no dispositivo neste instante?
     *
     * A app só deixa criar registos em projetos ativos; aqui somos tolerantes para
     * nunca deitar fora trabalho de campo feito offline antes de o estado mudar.
     * Um projeto arquivado só aceita registos criados antes do arquivo.
     */
    public function acceptsRecordsCreatedAt(?\DateTimeInterface $clientCreatedAt): bool
    {
        if ($this->status === ProjectStatus::Draft) {
            return false;
        }

        if ($this->isArchived()) {
            return $clientCreatedAt !== null && $clientCreatedAt < $this->archived_at;
        }

        return true;
    }

    /** Aceita novos registos a partir da app (projeto ativo e não arquivado). */
    public function isOpenForCollection(): bool
    {
        return $this->status === ProjectStatus::Active && ! $this->isArchived();
    }

    /** Reserva atomicamente o próximo número sequencial e devolve o código (ex: SV-2026-000124). */
    public function allocateRecordCode(): string
    {
        $number = DB::selectOne(
            'UPDATE projects SET next_record_number = next_record_number + 1 WHERE id = ? RETURNING next_record_number - 1 AS n',
            [$this->id]
        )->n;

        $year = ($this->start_date ?? now())->format('Y');

        return sprintf('%s-%s-%06d', $this->code_prefix, $year, $number);
    }
}
