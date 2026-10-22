<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulário do percurso (opcional, preenchido ao iniciar) e pausas/descargas dos percursos
 * (docs/PERCURSOS.md §Pausas e descargas, docs/FORMULARIOS.md §Formulário do percurso).
 */
return new class extends Migration
{
    public function up(): void
    {
        // As perguntas e as versões passam a indicar a que formulário pertencem (registo | percurso).
        Schema::table('project_form_fields', function (Blueprint $table) {
            $table->string('form', 16)->default('record')->after('project_id');
            $table->dropUnique(['project_id', 'field_key']);
            $table->unique(['project_id', 'form', 'field_key']);
        });
        Schema::table('project_form_versions', function (Blueprint $table) {
            $table->string('form', 16)->default('record')->after('project_id');
            $table->dropUnique(['project_id', 'version']);
            $table->unique(['project_id', 'form', 'version']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('current_track_form_version_id')->nullable()->after('form_unlocked_at')
                ->constrained('project_form_versions')->nullOnDelete();
            $table->timestamp('track_form_unlocked_at')->nullable()->after('current_track_form_version_id');
        });

        Schema::table('tracks', function (Blueprint $table) {
            // respostas ao formulário do percurso (se o projeto o tiver)
            $table->foreignId('form_version_id')->nullable()->after('device_id')
                ->constrained('project_form_versions')->nullOnDelete();
            $table->jsonb('form_data')->nullable()->after('form_version_id');

            // pausas (sem GPS) e descargas (trajeto à parte): fora das estatísticas do circuito
            $table->unsignedInteger('pauses')->default(0)->after('stops');
            $table->unsignedInteger('pause_s')->default(0)->after('pauses');
            $table->unsignedInteger('unloads')->default(0)->after('pause_s');
            $table->unsignedInteger('unload_s')->default(0)->after('unloads');
            $table->double('unload_distance_m')->default(0)->after('unload_s');
        });

        // O que o técnico marcou com os botões; os segmentos pause/unload derivam daqui.
        Schema::create('track_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16); // pause | unload
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at');
            $table->decimal('latitude', 10, 7)->nullable();      // onde começou
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('end_latitude', 10, 7)->nullable();  // onde terminou
            $table->decimal('end_longitude', 10, 7)->nullable();

            $table->index(['track_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('track_events');
        Schema::table('tracks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('form_version_id');
            $table->dropColumn(['form_data', 'pauses', 'pause_s', 'unloads', 'unload_s', 'unload_distance_m']);
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_track_form_version_id');
            $table->dropColumn('track_form_unlocked_at');
        });
        Schema::table('project_form_versions', function (Blueprint $table) {
            $table->dropUnique(['project_id', 'form', 'version']);
            $table->unique(['project_id', 'version']);
            $table->dropColumn('form');
        });
        Schema::table('project_form_fields', function (Blueprint $table) {
            $table->dropUnique(['project_id', 'form', 'field_key']);
            $table->unique(['project_id', 'field_key']);
            $table->dropColumn('form');
        });
    }
};
