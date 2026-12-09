<?php

use App\Enums\UserRole;
use App\Models\DataExport;
use App\Models\Track;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Tracks\TrackUploadService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Depois de afinar o algoritmo de percursos (docs/PERCURSOS.md): recalcula todos a partir dos pontos.
Artisan::command('tracks:recompute', function (TrackUploadService $service) {
    $changed = 0;
    Track::query()->orderBy('id')->each(function ($track) use ($service, &$changed) {
        if ($service->recompute($track)) {
            $changed++;
            $this->line("{$track->uuid}: {$track->moving_s} s em movimento, {$track->stops} paragem(ns)");
        }
    });
    $this->info("{$changed} percurso(s) alterado(s).");
})->purpose('Recalcular estatísticas e segmentos dos percursos');

// ---------------------------------------------------------------- produção (docs/GUIA-PRODUCAO.md)

/*
 * Primeira conta de administrador numa base de dados vazia (ou outra, mais tarde).
 * A palavra-passe é pedida no terminal e nunca fica escrita em ficheiros nem no histórico.
 */
Artisan::command('geotrack:create-admin {email : Email da conta} {name : Nome completo, entre aspas}', function (string $email, string $name) {
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $this->error('Email inválido.') ?? 1;
    }
    if (User::where('email', $email)->exists()) {
        return $this->error("Já existe uma conta com o email {$email}.") ?? 1;
    }

    $password = $this->secret('Palavra-passe (mínimo 12 caracteres; não aparece enquanto escreve)');
    if (mb_strlen((string) $password) < 12) {
        return $this->error('A palavra-passe tem de ter pelo menos 12 caracteres.') ?? 1;
    }
    if ($this->secret('Repita a palavra-passe') !== $password) {
        return $this->error('As palavras-passe não coincidem.') ?? 1;
    }

    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->pipe(fn ($c) => $c->count() > 1 ? $c->first().$c->last() : $c->first().'X');

    $user = User::create([
        'name' => $name, 'email' => $email, 'password' => $password,
        'role' => UserRole::Admin, 'initials' => $initials,
    ]);
    AuditLogger::log('user.created', $user, changes: ['role' => 'admin', 'via' => 'consola']);

    $this->info("Administrador criado: {$name} <{$email}>. Entre em ".rtrim(config('app.url'), '/').'/admin');
})->purpose('Criar uma conta de administrador');

/*
 * Cópia de segurança da base de dados (pg_dump, formato custom, comprimido) para o disco "backups"
 * (S3 compatível: Backblaze B2 em produção). Mantém as últimas N cópias. Agendada todos os dias.
 */
Artisan::command('geotrack:backup-db {--keep=30 : Quantas cópias manter}', function () {
    $db = config('database.connections.'.config('database.default'));
    if (($db['driver'] ?? null) !== 'pgsql') {
        return $this->error('A cópia de segurança só está preparada para PostgreSQL.') ?? 1;
    }

    $file = tempnam(sys_get_temp_dir(), 'gtdb');
    $process = Process::timeout(1800)
        ->env(['PGPASSWORD' => (string) $db['password']])
        ->run(['pg_dump', '--format=custom', '--no-owner', '--no-privileges',
            '--host='.$db['host'], '--port='.$db['port'], '--username='.$db['username'],
            '--dbname='.$db['database'], '--file='.$file]);

    if (! $process->successful()) {
        @unlink($file);
        Log::error('Cópia de segurança falhou', ['erro' => $process->errorOutput()]);

        return $this->error('pg_dump falhou: '.trim($process->errorOutput())) ?? 1;
    }

    $disk = Storage::disk('backups');
    $name = 'db/geotrack-'.now()->format('Y-m-d-His').'.dump';
    $stream = fopen($file, 'r');
    $disk->writeStream($name, $stream);
    is_resource($stream) && fclose($stream);
    $size = filesize($file);
    @unlink($file);

    $old = collect($disk->files('db'))->filter(fn ($f) => str_ends_with($f, '.dump'))->sort()->values();
    $old->slice(0, max(0, $old->count() - (int) $this->option('keep')))->each(fn ($f) => $disk->delete($f));

    $this->info("Cópia guardada: {$name} (".number_format($size / 1024, 0, ',', '.').' KB)');
})->purpose('Cópia de segurança da base de dados para o armazenamento externo');

Schedule::command('geotrack:backup-db')->dailyAt('03:15')->onOneServer()->withoutOverlapping();

// Exportações em fila (fase 5): apaga os ficheiros com mais de 7 dias; a linha fica no histórico como "Expirado".
Artisan::command('geotrack:prune-exports', function () {
    $n = 0;
    DataExport::query()
        ->where('status', DataExport::READY)
        ->where('expires_at', '<', now())
        ->each(function (DataExport $e) use (&$n) {
            if ($e->path) {
                Storage::disk('local')->deleteDirectory(dirname($e->path));
            }
            $e->update(['status' => DataExport::EXPIRED, 'path' => null]);
            $n++;
        });
    $this->info("Exportações expiradas: {$n}");
})->purpose('Apaga os ficheiros de exportação com mais de 7 dias');

Schedule::command('geotrack:prune-exports')->dailyAt('03:45')->onOneServer()->withoutOverlapping();

/*
 * Restaurar uma cópia do disco "backups" (docs/GUIA-PRODUCAO.md §15). Sem argumento, lista as cópias.
 * SUBSTITUI os dados atuais: pede confirmação escrevendo "restaurar".
 */
Artisan::command('geotrack:restore-db {file? : Caminho da cópia, ex.: db/geotrack-2026-10-01-031500.dump}', function (?string $file = null) {
    $disk = Storage::disk('backups');
    $all = collect($disk->files('db'))->filter(fn ($f) => str_ends_with($f, '.dump'))->sort()->values();

    if (! $file) {
        $this->table(['Cópias disponíveis (mais recente no fim)'], $all->map(fn ($f) => [$f])->all());

        return $all->isEmpty() ? 1 : 0;
    }
    if (! $all->contains($file)) {
        return $this->error("Cópia não encontrada: {$file}") ?? 1;
    }
    if ($this->ask('Isto SUBSTITUI todos os dados atuais pelos da cópia. Escreva "restaurar" para continuar') !== 'restaurar') {
        return $this->warn('Cancelado.') ?? 1;
    }

    $db = config('database.connections.'.config('database.default'));
    $local = tempnam(sys_get_temp_dir(), 'gtrs');
    file_put_contents($local, $disk->readStream($file));

    $process = Process::timeout(3600)
        ->env(['PGPASSWORD' => (string) $db['password']])
        ->run(['pg_restore', '--clean', '--if-exists', '--no-owner', '--no-privileges', '--single-transaction',
            '--host='.$db['host'], '--port='.$db['port'], '--username='.$db['username'], '--dbname='.$db['database'], $local]);
    @unlink($local);

    if (! $process->successful()) {
        return $this->error('pg_restore falhou: '.trim($process->errorOutput())) ?? 1;
    }

    Artisan::call('optimize:clear');
    $this->info("Base de dados restaurada a partir de {$file}. Reinicie os serviços worker e scheduler no Coolify.");
})->purpose('Restaurar uma cópia de segurança da base de dados');
