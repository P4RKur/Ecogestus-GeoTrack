<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5: exportações em fila. Só tabela nova (nada existente é alterado).
 * O ficheiro fica em storage/app/private/exports e é apagado ao fim de 7 dias (geotrack:prune-exports);
 * a linha fica como histórico.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('queued'); // queued | running | ready | failed | expired
            $table->string('format', 16);
            $table->jsonb('params');                          // projetos, período, técnico, etiquetas
            $table->string('label');                          // "São Vicente…" ou "3 projetos"
            $table->string('file_name')->nullable();
            $table->string('path')->nullable();               // no disco "local"
            $table->unsignedInteger('records')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_exports');
    }
};
