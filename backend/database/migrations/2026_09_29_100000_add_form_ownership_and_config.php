<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bloqueio do formulário com exceção controlada (docs/FORMULARIOS.md §2):
 * - owner_id: administrador responsável (inicialmente quem criou; transferível);
 * - form_unlocked_at: o responsável desbloqueou para publicar uma nova versão.
 * Configuração por tipo de pergunta (unidade, limites, escala…) em project_form_fields.config.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->timestamp('form_unlocked_at')->nullable()->after('current_form_version_id');
        });
        DB::statement('UPDATE projects SET owner_id = created_by');

        Schema::table('project_form_fields', function (Blueprint $table) {
            $table->jsonb('config')->nullable()->after('options');
        });
    }

    public function down(): void
    {
        Schema::table('project_form_fields', fn (Blueprint $t) => $t->dropColumn('config'));
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn('form_unlocked_at');
        });
    }
};
