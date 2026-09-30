<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Percursos (docs/PERCURSOS.md): um percurso finalizado, os seus pontos e os segmentos movimento/parado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('device_id', 64)->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at');

            // Estatísticas calculadas no servidor a partir dos pontos (TrackAnalyzer)
            $table->double('distance_m')->default(0);
            $table->unsignedInteger('duration_s')->default(0);
            $table->unsignedInteger('moving_s')->default(0);
            $table->unsignedInteger('stopped_s')->default(0);
            $table->unsignedInteger('stops')->default(0);
            $table->double('avg_speed_kmh')->default(0);
            $table->double('avg_moving_speed_kmh')->default(0);
            $table->unsignedInteger('points_count')->default(0);

            // Caixa envolvente, para o mapa e filtros por área
            $table->decimal('min_lat', 10, 7)->nullable();
            $table->decimal('min_lng', 10, 7)->nullable();
            $table->decimal('max_lat', 10, 7)->nullable();
            $table->decimal('max_lng', 10, 7)->nullable();

            $table->timestamps();

            $table->index(['project_id', 'started_at']);
            $table->index(['user_id', 'started_at']);
        });

        Schema::create('track_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('recorded_at');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->float('accuracy')->nullable();
            $table->float('altitude')->nullable();
            $table->float('speed')->nullable();

            $table->index(['track_id', 'recorded_at']);
        });

        Schema::create('track_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('state', 16); // moving | stopped
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at');
            $table->unsignedInteger('duration_s');
            $table->double('distance_m')->default(0);
            $table->decimal('latitude', 10, 7)->nullable();  // paragens: posição média
            $table->decimal('longitude', 10, 7)->nullable();

            $table->index(['track_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('track_segments');
        Schema::dropIfExists('track_points');
        Schema::dropIfExists('tracks');
    }
};
