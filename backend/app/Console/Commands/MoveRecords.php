<?php

namespace App\Console\Commands;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\ProjectFormVersion;
use App\Models\Record;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Muda registos de um projeto para outro com o mesmo formulário (situação excecional, só pela consola).
 *
 * Cada registo recebe um código novo no projeto de destino (o antigo fica na auditoria); as respostas,
 * fotografias, técnico, datas e localização não mudam. Antes de mover verifica que o formulário com que
 * cada registo foi preenchido existe, igual, no destino. Os telemóveis recebem a mudança na sincronização.
 */
class MoveRecords extends Command
{
    protected $signature = 'geotrack:move-records
        {from : Id ou uuid do projeto de origem}
        {to : Id ou uuid do projeto de destino}
        {codes* : Códigos dos registos a mover (ex.: SV-2026-000001 SV-2026-000002)}
        {--add-members : Acrescentar como técnicos do destino os autores que ainda não o são}
        {--dry-run : Só verificar; não grava nada}';

    protected $description = 'Mover registos para outro projeto com o mesmo formulário (código novo)';

    public function handle(): int
    {
        $from = $this->project($this->argument('from'));
        $to = $this->project($this->argument('to'));
        if (! $from || ! $to) {
            return $this->fail2('Projeto de origem ou de destino não encontrado.');
        }
        if ($from->is($to)) {
            return $this->fail2('A origem e o destino são o mesmo projeto.');
        }
        $dry = (bool) $this->option('dry-run');
        $this->info(($dry ? '[VERIFICAÇÃO] ' : '')."{$from->name} → {$to->name}");

        // registos pedidos, e códigos que não existem na origem
        $codes = array_values(array_unique($this->argument('codes')));
        $records = Record::with(['user', 'formVersion'])->where('project_id', $from->id)->whereIn('code', $codes)->get()->keyBy('code');
        if ($missing = array_diff($codes, $records->keys()->all())) {
            return $this->fail2('Códigos que não existem (ou já foram apagados) na origem: '.implode(', ', $missing));
        }

        // 1. formulário: cada registo precisa no destino de uma versão com as mesmas perguntas
        $targetVersions = $to->formVersions()->orderByDesc('version')->get();
        $plan = [];
        $problems = [];
        foreach ($records as $code => $r) {
            $match = $this->matchingVersion($r->formVersion, $targetVersions);
            if (! $match) {
                $problems[] = "{$code}: o formulário (v{$r->formVersion?->version}) não existe igual no destino. ".$this->difference($r->formVersion, $targetVersions->first());
            }
            $plan[$code] = $match;
        }
        if ($problems) {
            $this->error('Nada foi movido. Formulário diferente:');
            foreach ($problems as $p) {
                $this->line(' - '.$p);
            }

            return self::FAILURE;
        }

        // 2. autores que não são membros do destino deixariam de ver o registo na app
        $outsiders = $records->pluck('user')->unique('id')
            ->reject(fn (User $u) => $u->isAdmin() || $u->roleIn($to) !== null)->values();
        if ($outsiders->isNotEmpty() && ! $this->option('add-members')) {
            return $this->fail2('Não são membros do projeto de destino: '.$outsiders->pluck('name')->implode(', ')
                .'. Acrescente-os na Equipa do projeto, ou corra de novo com --add-members.');
        }

        // 3. mover
        $rows = [];
        DB::beginTransaction();
        try {
            foreach ($outsiders as $u) {
                $to->members()->attach($u->id, ['role' => ProjectRole::Technician->value]);
                $rows[] = ['Equipa', $u->name, '', 'acrescentado como técnico do destino'];
            }
            foreach ($records as $code => $r) {
                // também na verificação: a transação é desfeita no fim, os números não se gastam
                $new = $to->allocateRecordCode();
                $r->forceFill([
                    'project_id' => $to->id,
                    'code' => $new,
                    'form_version_id' => $plan[$code]->id,
                ])->save();
                $r->photos()->withTrashed()->update(['project_id' => $to->id]);

                AuditLogger::log('record.moved', $r, $to, [
                    'from_project' => $from->uuid, 'from_project_name' => $from->name,
                    'old_code' => $code, 'new_code' => $new, 'via' => 'consola',
                ]);
                $rows[] = ['Registo', $code, $new, $r->user->name.' · '.$r->photos()->count().' foto(s)'];
            }
            // os telemóveis voltam a descarregar os dois projetos: o registo some da origem e aparece no destino
            // (sem isto ficava um "registo fantasma" na origem)
            if ($records->isNotEmpty()) {
                Project::whereKey([$from->id, $to->id])->increment('sync_epoch');
            }
            $dry ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->table(['', 'Código antigo', 'Código novo', ''], $rows);
        if ($dry) {
            $this->warn('Verificação apenas: nada foi gravado. Corra de novo sem --dry-run para mover.');
        } else {
            $this->info(count($records).' registo(s) movido(s).');
        }
        $this->line('Antes de mover, os técnicos devem sincronizar: alterações a estes registos ainda por enviar seriam recusadas.');

        return self::SUCCESS;
    }

    private function project(string $ref): ?Project
    {
        return Project::where(ctype_digit($ref) ? 'id' : 'uuid', $ref)->first();
    }

    /** Versão do destino com as mesmas perguntas (prefere o mesmo número de versão). */
    private function matchingVersion(?ProjectFormVersion $source, $targetVersions): ?ProjectFormVersion
    {
        if (! $source) {
            return null;
        }
        $sig = $this->signature($source);

        return $targetVersions->first(fn ($v) => $v->version === $source->version && $this->signature($v) === $sig)
            ?? $targetVersions->first(fn ($v) => $this->signature($v) === $sig);
    }

    /** Perguntas, tipos e opções (o que decide se as respostas continuam válidas); ignora textos e ordem. */
    private function signature(ProjectFormVersion $v): string
    {
        return json_encode(collect($v->fields())
            ->map(fn ($f) => [$f['type'] ?? null, collect($f['options'] ?? [])->pluck('value')->map(fn ($x) => (string) $x)->sort()->values()->all()])
            ->sortKeys()->all());
    }

    private function difference(?ProjectFormVersion $a, ?ProjectFormVersion $b): string
    {
        if (! $a || ! $b) {
            return $b ? '' : 'O destino ainda não tem formulário publicado.';
        }
        $fa = $a->fields();
        $fb = $b->fields();
        $parts = array_filter([
            ($x = array_diff(array_keys($fa), array_keys($fb))) ? 'só na origem: '.implode(', ', $x) : null,
            ($x = array_diff(array_keys($fb), array_keys($fa))) ? 'só no destino: '.implode(', ', $x) : null,
            ($x = array_keys(array_filter(array_intersect_key($fa, $fb), fn ($f, $k) => ($f['type'] ?? null) !== ($fb[$k]['type'] ?? null), ARRAY_FILTER_USE_BOTH)))
                ? 'tipo diferente: '.implode(', ', $x) : null,
        ]);

        return $parts ? '('.implode('; ', $parts).')' : '(opções diferentes)';
    }

    private function fail2(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
