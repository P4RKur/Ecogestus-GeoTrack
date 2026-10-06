<?php

namespace App\Console\Commands;

use App\Models\Photo;
use App\Models\Project;
use App\Models\User;
use App\Services\Forms\FormDataTranslator;
use App\Services\Sync\PushService;
use App\Services\Tracks\TrackUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Importa um ficheiro de geotrack:export-fieldwork para um projeto deste servidor. Passa pelo mesmo
 * caminho da sincronização da app (validação do formulário, códigos atribuídos por este servidor,
 * auditoria) e é idempotente por uuid: correr duas vezes não duplica nada.
 */
class ImportFieldworkBundle extends Command
{
    protected $signature = 'geotrack:import-fieldwork
        {source : Ficheiro .json ou endereço https de onde o descarregar}
        {project : Id ou uuid do projeto de destino}
        {--user=* : Conta de destino quando o email é diferente: email-origem=email-destino}
        {--field=* : Pergunta de destino quando a correspondência automática falha: chave-origem=chave-destino (ou =- para descartar)}
        {--set=* : Resposta para uma pergunta de destino que a origem não tem: chave=valor (só se vier vazia)}
        {--dry-run : Só verificar; não grava nada}';

    protected $description = 'Importar registos, fotografias e percursos exportados de outro servidor';

    public function handle(PushService $push, TrackUploadService $tracks): int
    {
        $project = Project::with('currentFormVersion')
            ->where(ctype_digit((string) $this->argument('project')) ? 'id' : 'uuid', $this->argument('project'))->first();

        if (! $project || ! $project->currentFormVersion) {
            $this->error('Projeto de destino não encontrado ou sem formulário publicado.');

            return self::FAILURE;
        }

        $this->line('A ler o ficheiro…');
        $bundle = $this->load($this->argument('source'));
        $dry = (bool) $this->option('dry-run');

        $this->info(($dry ? '[VERIFICAÇÃO] ' : '')."Origem: {$bundle['source']['project']} → destino: {$project->name}");

        // utilizadores: pelo email (ou pelo --user origem=destino); têm de existir e ser membros do projeto
        $map = collect($this->option('user'))->mapWithKeys(function ($pair) {
            [$from, $to] = array_pad(explode('=', $pair, 2), 2, '');

            return [mb_strtolower(trim($from)) => trim($to)];
        });
        $sources = collect($bundle['records'])->merge($bundle['tracks'])
            ->mapWithKeys(fn ($x) => [$x['user_email'] => $x['user_name'] ?? $x['user_email']]);
        $users = $sources->map(fn ($name, $email) => User::where('email', $map[mb_strtolower($email)] ?? $email)->first());

        $this->table(['Técnico na origem', 'Email na origem', 'Conta de destino'], $sources->map(fn ($name, $email) => [
            $name, $email, $users[$email] ? "{$users[$email]->name} <{$users[$email]->email}>" : '— NÃO ENCONTRADA —',
        ])->values()->all());

        if ($users->contains(null)) {
            $this->error('Há técnicos sem conta de destino. Indique-a com --user="email-origem=email-destino" (uma por técnico).');

            return self::FAILURE;
        }

        // respostas: das perguntas do formulário de origem para as do destino (docs: FormDataTranslator)
        $manual = $this->pairs($this->option('field'));
        $translators = collect($bundle['forms'] ?? [])->map(fn ($schema) => new FormDataTranslator($schema, $project->currentFormVersion->schema, $manual));
        $sets = $this->pairs($this->option('set'));

        foreach ($translators as $version => $t) {
            $this->line("Perguntas (formulário de origem v{$version} → destino v{$project->currentFormVersion->version}):");
            $this->table(['Pergunta na origem', 'Pergunta no destino', 'Correspondência'], $t->mapping());
            if ($left = $t->unfilledTargets()) {
                $this->line('Perguntas do destino sem resposta na origem: '.implode(', ', $left));
            }
        }

        $rows = [];
        $ok = true;

        DB::beginTransaction();
        try {
            foreach ($bundle['records'] as $r) {
                $translated = isset($translators[$r['form_version']])
                    ? $translators[$r['form_version']]->translate($r['form_data'])
                    : ['data' => $r['form_data'], 'problems' => []];
                foreach ($sets as $key => $text) {
                    $current = $translated['data'][$key] ?? null;
                    if ($current === null || $current === '' || $current === []) {
                        $value = isset($translators[$r['form_version']]) ? $translators[$r['form_version']]->targetValue($key, $text) : $this->scalar($text);
                        $value === FormDataTranslator::NO_MATCH
                            ? $translated['problems'][] = "--set {$key}: \"{$text}\" não é uma resposta possível"
                            : $translated['data'][$key] = $value;
                    }
                }

                if ($translated['problems']) {
                    $ok = false;
                    $rows[] = ['Registo', $r['source_code'], '—', $users[$r['user_email']]->name, 'rejected', implode('; ', $translated['problems'])];

                    continue;
                }

                $item = [
                    ...collect($r)->except(['user_email', 'user_name', 'source_code', 'photos'])->all(),
                    'form_data' => $translated['data'],
                    'project_uuid' => $project->uuid,
                    'form_version' => $project->currentFormVersion->version,
                    'photos' => collect($r['photos'])->map(fn ($p) => collect($p)->except('content_base64')->all())->all(),
                ];
                $user = $users[$r['user_email']];
                $res = $push->push($user, [$item], $r['device_id'] ?? null)[0];

                $photos = 0;
                if ($res['status'] !== 'rejected') {
                    foreach ($r['photos'] as $p) {
                        $photos += $this->storePhoto($p, $dry) ? 1 : 0;
                    }
                }

                $ok = $ok && $res['status'] !== 'rejected';
                $rows[] = ['Registo', $r['source_code'], $res['code'] ?? '—', $user->name, $res['status'].($photos ? " (+{$photos} foto)" : ''),
                    $res['status'] === 'rejected' ? ($res['message'].' '.json_encode($res['errors'] ?? [], JSON_UNESCAPED_UNICODE)) : ''];
            }

            foreach ($bundle['tracks'] as $t) {
                $user = $users[$t['user_email']];
                $res = $tracks->store($user, [...collect($t)->except('user_email')->all(), 'project_uuid' => $project->uuid], $t['device_id'] ?? null);
                $ok = $ok && $res['status'] !== 'rejected';
                $rows[] = ['Percurso', substr($t['uuid'], 0, 8), '', $user->name, $res['status'], $res['message'] ?? ''];
            }

            $dry ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->table(['Tipo', 'Código origem', 'Código novo', 'Técnico', 'Resultado', 'Motivo'], $rows);
        $this->line('created = importado · unchanged = já existia · rejected = recusado (ver motivo)');

        if ($dry) {
            $this->warn('Verificação apenas: nada foi gravado. Corra de novo sem --dry-run para importar.');
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** @return array<string, string> "a=b" → [a => b] */
    private function pairs(array $options): array
    {
        return collect($options)->mapWithKeys(function ($pair) {
            [$from, $to] = array_pad(explode('=', $pair, 2), 2, '');

            return [trim($from) => trim($to)];
        })->all();
    }

    /** "3" → 3, "true"/"false" → bool, resto texto. */
    private function scalar(string $v): mixed
    {
        return match (true) {
            $v === 'true' => true,
            $v === 'false' => false,
            is_numeric($v) => $v + 0,
            default => $v,
        };
    }

    /** Grava o ficheiro de uma fotografia cujos metadados chegaram no push (como POST /photos/{uuid}/file). */
    private function storePhoto(array $p, bool $dry): bool
    {
        if (empty($p['content_base64'])) {
            return false;
        }
        $photo = Photo::with('record', 'project')->where('uuid', $p['uuid'])->first();
        $content = base64_decode($p['content_base64']);
        $sha = hash('sha256', $content);

        if (! $photo || ($photo->isUploaded() && $photo->sha256 === $sha)) {
            return false;
        }
        if ($dry) {
            return true;
        }

        $ext = match ($p['mime_type'] ?? 'image/jpeg') {
            'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', default => 'jpg',
        };
        $key = Photo::storageKeyFor($photo->project, $photo->record, $photo->uuid, $ext);
        Photo::disk()->put($key, $content);

        $photo->forceFill([
            'storage_key' => $key,
            'sha256' => $sha,
            'file_size' => strlen($content),
            'uploaded_at' => now(),
        ])->save();

        return true;
    }

    private function load(string $source): array
    {
        $json = str_starts_with($source, 'https://') || str_starts_with($source, 'http://')
            ? Http::timeout(1800)->get($source)->throw()->body() // ficheiros grandes por ligações lentas
            : (is_file($source) ? file_get_contents($source) : throw new RuntimeException("Ficheiro não encontrado: {$source}"));

        $bundle = json_decode($json, true);
        if (($bundle['format'] ?? null) !== 'geotrack-fieldwork-1') {
            throw new RuntimeException('Não é um ficheiro de geotrack:export-fieldwork.');
        }

        return $bundle;
    }
}
