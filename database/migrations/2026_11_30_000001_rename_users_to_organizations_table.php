<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The local accounts are the ones of organisations and companies submitting
 * job offers - administrators log in through OpenID Connect and are kept in
 * their own "admins" table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('users', 'organizations');

        Schema::table('organizations', function (Blueprint $table): void {
            $table->renameIndex('users_email_unique', 'organizations_email_unique');
        });

        // PostgreSQL keeps the primary key constraint and the sequence under
        // their old names
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table organizations rename constraint users_pkey to organizations_pkey');
            DB::statement('alter sequence users_id_seq rename to organizations_id_seq');
        }
    }

    public function down(): void
    {
        Schema::rename('organizations', 'users');

        Schema::table('users', function (Blueprint $table): void {
            $table->renameIndex('organizations_email_unique', 'users_email_unique');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table users rename constraint organizations_pkey to users_pkey');
            DB::statement('alter sequence organizations_id_seq rename to users_id_seq');
        }
    }
};
