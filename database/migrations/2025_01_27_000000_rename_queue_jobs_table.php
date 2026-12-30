<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The queue table used to be called "jobs", which collides with the job
 * postings table. Fresh installs create "queue_jobs" directly; this migration
 * renames the old queue table in databases that were migrated before.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jobs')
            || ! Schema::hasColumn('jobs', 'payload')
            || Schema::hasTable('queue_jobs')) {
            return;
        }

        Schema::rename('jobs', 'queue_jobs');

        Schema::table('queue_jobs', function (Blueprint $table): void {
            $table->renameIndex('jobs_queue_index', 'queue_jobs_queue_index');
        });

        // PostgreSQL keeps the primary key constraint and the sequence under
        // their old names, which would clash with the new "jobs" table.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table queue_jobs rename constraint jobs_pkey to queue_jobs_pkey');
            DB::statement('alter sequence jobs_id_seq rename to queue_jobs_id_seq');
        }
    }

    public function down(): void
    {
        // Nothing to do: rolling back 0001_01_01_000002 drops "queue_jobs".
    }
};
