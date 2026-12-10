<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Código de cada fotografia = código do registo + número da foto (SV-2026-000040-1, -2…).
 *
 * Só acrescenta: a coluna photos.number e o seu valor para as fotos que já existem, pela ordem em que foram
 * tiradas (hora da fotografia; sem hora, a de chegada ao servidor; empate: posição no registo). Nenhum valor
 * existente é alterado. O número fica fixo: apagar uma foto não renumera as outras.
 * As fotos apagadas também recebem número, para o manterem se forem repostas.
 * Sobe o sync_epoch dos projetos com fotos, para as apps voltarem a descarregar os registos já com os números.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->unsignedSmallInteger('number')->nullable();
            $table->unique(['record_id', 'number']);
        });

        DB::statement(<<<'SQL'
            update photos set number = n.number
            from (
                select id, row_number() over (
                    partition by record_id
                    order by coalesce(captured_at, created_at), position, id
                ) as number
                from photos
            ) n
            where photos.id = n.id
        SQL);

        DB::table('projects')->whereIn('id', DB::table('photos')->select('project_id'))->increment('sync_epoch');
    }

    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropUnique(['record_id', 'number']);
            $table->dropColumn('number');
        });
    }
};
