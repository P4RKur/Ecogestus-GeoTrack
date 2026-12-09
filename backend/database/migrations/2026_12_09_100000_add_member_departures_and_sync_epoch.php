<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Só acrescenta (não altera dados existentes):
 * - project_member_departures: quando alguém deixa de poder recolher num projeto (removido ou passado a Consulta),
 *   para o servidor continuar a aceitar o que essa pessoa recolheu ANTES da alteração;
 * - projects.sync_epoch: sobe quando muda o que a app deve ter do projeto (visibilidade, papéis, registos movidos);
 *   a app atualizada volta então a descarregar esse projeto. Valor por omissão 0 = nada muda até haver alteração.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_member_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('previous_role', 16);
            $table->timestampTz('left_at');
            $table->timestamps();

            $table->index(['project_id', 'user_id', 'left_at']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedInteger('sync_epoch')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('sync_epoch'));
        Schema::dropIfExists('project_member_departures');
    }
};
