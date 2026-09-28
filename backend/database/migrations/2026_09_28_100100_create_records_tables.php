<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');

        // Cursor monotónico para o pull incremental (ver docs/ARQUITETURA.md §6.1).
        // O advisory lock de transação garante que a ordem de sync_seq coincide com a
        // ordem de commit, para que um cliente nunca salte uma linha ainda não visível.
        DB::unprepared(<<<'SQL'
            CREATE SEQUENCE IF NOT EXISTS geotrack_sync_seq;

            CREATE OR REPLACE FUNCTION geotrack_touch_sync_seq() RETURNS trigger AS $$
            BEGIN
                PERFORM pg_advisory_xact_lock(7412001);
                NEW.sync_seq := nextval('geotrack_sync_seq');
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        Schema::create('records', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('code', 32)->nullable();
            $table->foreignId('form_version_id')->nullable()->constrained('project_form_versions')->nullOnDelete();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->float('gps_accuracy')->nullable();
            $table->float('altitude')->nullable();
            $table->timestampTz('location_timestamp')->nullable();
            $table->string('location_source', 16)->default('gps');

            $table->jsonb('form_data')->default('{}');

            $table->string('status', 16)->default('complete');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('has_conflict')->default(false);
            $table->string('device_id', 64)->nullable();
            $table->timestampTz('client_created_at')->nullable();
            $table->timestampTz('client_updated_at')->nullable();
            $table->timestampTz('synced_at')->nullable();
            $table->bigInteger('sync_seq')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'code']);
            $table->index(['project_id', 'sync_seq']);
            $table->index(['project_id', 'created_at']);
            $table->index(['project_id', 'user_id']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE records ADD COLUMN geom geography(Point, 4326)
            GENERATED ALWAYS AS (
                CASE WHEN latitude IS NOT NULL AND longitude IS NOT NULL
                THEN ST_SetSRID(ST_MakePoint(longitude::float8, latitude::float8), 4326)::geography END
            ) STORED
        SQL);
        DB::statement('CREATE INDEX records_geom_gist ON records USING GIST (geom)');
        DB::statement('CREATE INDEX records_form_data_gin ON records USING GIN (form_data jsonb_path_ops)');

        Schema::create('record_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('version');
            $table->unsignedInteger('base_version')->nullable();
            $table->string('kind', 16); // update | conflict
            $table->jsonb('form_data');
            $table->jsonb('location')->nullable();
            $table->string('device_id', 64)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution', 16)->nullable(); // accepted | rejected
            $table->timestamp('created_at')->useCurrent();

            $table->index(['record_id', 'kind']);
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('storage_key')->nullable();
            $table->string('thumb_key')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->string('field_key', 64)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestampTz('captured_at')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('mime_type', 64)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->char('sha256', 64)->nullable();
            $table->timestampTz('uploaded_at')->nullable();
            $table->bigInteger('sync_seq')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['record_id', 'position']);
            $table->index(['project_id', 'sync_seq']);
        });

        foreach (['records', 'photos'] as $t) {
            DB::unprepared("CREATE TRIGGER {$t}_sync_seq BEFORE INSERT OR UPDATE ON {$t}
                FOR EACH ROW EXECUTE FUNCTION geotrack_touch_sync_seq()");
        }

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('device_id', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['project_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('photos');
        Schema::dropIfExists('record_revisions');
        Schema::dropIfExists('records');
        DB::unprepared('DROP FUNCTION IF EXISTS geotrack_touch_sync_seq(); DROP SEQUENCE IF EXISTS geotrack_sync_seq;');
    }
};
