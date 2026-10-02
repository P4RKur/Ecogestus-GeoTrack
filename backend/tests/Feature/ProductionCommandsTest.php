<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_admin_asks_for_password_twice(): void
    {
        $this->artisan('geotrack:create-admin', ['email' => 'carlos.neto@example.test', 'name' => 'Carlos Neto'])
            ->expectsQuestion('Palavra-passe (mínimo 12 caracteres; não aparece enquanto escreve)', 'uma-frase-longa-segura')
            ->expectsQuestion('Repita a palavra-passe', 'uma-frase-longa-segura')
            ->expectsOutputToContain('Administrador criado')
            ->assertSuccessful();

        $user = User::where('email', 'carlos.neto@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('CN', $user->initials);
        $this->assertTrue(Hash::check('uma-frase-longa-segura', $user->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created']);
    }

    public function test_create_admin_refuses_short_or_mismatched_password_and_duplicates(): void
    {
        $this->artisan('geotrack:create-admin', ['email' => 'a@example.test', 'name' => 'Ana'])
            ->expectsQuestion('Palavra-passe (mínimo 12 caracteres; não aparece enquanto escreve)', 'curta')
            ->assertFailed();

        $this->artisan('geotrack:create-admin', ['email' => 'a@example.test', 'name' => 'Ana'])
            ->expectsQuestion('Palavra-passe (mínimo 12 caracteres; não aparece enquanto escreve)', 'uma-frase-longa-segura')
            ->expectsQuestion('Repita a palavra-passe', 'outra-frase-longa-segura')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);

        User::factory()->create(['email' => 'a@example.test']);
        $this->artisan('geotrack:create-admin', ['email' => 'a@example.test', 'name' => 'Ana'])
            ->expectsOutputToContain('Já existe')
            ->assertFailed();
    }

    public function test_backup_runs_pg_dump_uploads_and_keeps_the_last_copies(): void
    {
        Storage::fake('backups');
        foreach (range(1, 4) as $i) {
            Storage::disk('backups')->put("db/geotrack-2026-01-0{$i}-030000.dump", 'antiga');
        }

        Process::fake(function ($process) {
            $file = collect($process->command)->first(fn ($a) => str_starts_with($a, '--file='));
            file_put_contents(substr($file, 7), 'PGDMP conteúdo');

            return Process::result();
        });

        $this->artisan('geotrack:backup-db', ['--keep' => 3])->expectsOutputToContain('Cópia guardada')->assertSuccessful();

        Process::assertRan(fn ($p) => $p->command[0] === 'pg_dump' && in_array('--format=custom', $p->command, true));
        $files = Storage::disk('backups')->files('db');
        $this->assertCount(3, $files);
        $this->assertNotContains('db/geotrack-2026-01-01-030000.dump', $files);
        $this->assertNotContains('db/geotrack-2026-01-02-030000.dump', $files);
        $newest = collect($files)->sort()->last();
        $this->assertSame('PGDMP conteúdo', Storage::disk('backups')->get($newest));
    }

    public function test_backup_failure_is_reported(): void
    {
        Storage::fake('backups');
        Process::fake(fn () => Process::result(errorOutput: 'ligação recusada', exitCode: 1));

        $this->artisan('geotrack:backup-db')->expectsOutputToContain('pg_dump falhou')->assertFailed();
        $this->assertEmpty(Storage::disk('backups')->allFiles());
    }

    public function test_backup_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('geotrack:backup-db')->assertSuccessful();
    }

    public function test_restore_lists_copies_and_requires_confirmation(): void
    {
        Storage::fake('backups');
        Storage::disk('backups')->put('db/geotrack-2026-10-01-031500.dump', 'PGDMP');
        Process::fake();

        $this->artisan('geotrack:restore-db')->expectsOutputToContain('db/geotrack-2026-10-01-031500.dump')->assertSuccessful();

        $this->artisan('geotrack:restore-db', ['file' => 'db/nao-existe.dump'])->expectsOutputToContain('não encontrada')->assertFailed();

        $this->artisan('geotrack:restore-db', ['file' => 'db/geotrack-2026-10-01-031500.dump'])
            ->expectsQuestion('Isto SUBSTITUI todos os dados atuais pelos da cópia. Escreva "restaurar" para continuar', 'não')
            ->assertFailed();
        Process::assertNothingRan();

        $this->artisan('geotrack:restore-db', ['file' => 'db/geotrack-2026-10-01-031500.dump'])
            ->expectsQuestion('Isto SUBSTITUI todos os dados atuais pelos da cópia. Escreva "restaurar" para continuar', 'restaurar')
            ->expectsOutputToContain('restaurada')
            ->assertSuccessful();
        Process::assertRan(fn ($p) => $p->command[0] === 'pg_restore' && in_array('--single-transaction', $p->command, true));
    }
}
