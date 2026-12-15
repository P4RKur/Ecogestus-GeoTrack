<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Possíveis duplicados (registos do mesmo projeto muito próximos): pares que um administrador marcou como
 * "não é duplicado", para não voltarem a aparecer. Só acrescenta uma tabela; não toca nos registos.
 * record_a_id é sempre o menor dos dois ids.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duplicate_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('record_a_id')->constrained('records')->cascadeOnDelete();
            $table->foreignId('record_b_id')->constrained('records')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['record_a_id', 'record_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duplicate_dismissals');
    }
};
