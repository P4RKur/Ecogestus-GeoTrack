<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('client')->nullable();
            $table->string('country')->nullable();
            $table->string('municipality')->nullable();
            $table->string('location')->nullable();
            $table->string('code_prefix', 8);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamp('archived_at')->nullable();
            $table->jsonb('settings')->default('{}');
            $table->unsignedInteger('next_record_number')->default(1);
            $table->foreignId('duplicated_from_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'archived_at']);
        });

        Schema::create('project_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16)->default('technician');
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('project_form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('section_key', 64);
            $table->string('section_label');
            $table->string('field_key', 64);
            $table->string('label');
            $table->string('type', 32);
            $table->boolean('required')->default(false);
            $table->jsonb('options')->nullable();
            $table->jsonb('conditional_logic')->nullable();
            $table->string('help_text')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'field_key']);
        });

        Schema::create('project_form_versions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->jsonb('schema');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');

            $table->unique(['project_id', 'version']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('current_form_version_id')->nullable()
                ->constrained('project_form_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $t) => $t->dropConstrainedForeignId('current_form_version_id'));
        Schema::dropIfExists('project_form_versions');
        Schema::dropIfExists('project_form_fields');
        Schema::dropIfExists('project_users');
        Schema::dropIfExists('projects');
    }
};
