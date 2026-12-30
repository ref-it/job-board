<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inactive accounts of organisations are asked whether they are still needed
 * and deleted without a login, see the command accounts:prune-inactive
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('deletion_notified_at')->nullable();
            $table->timestamp('delete_after')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn(['last_login_at', 'deletion_notified_at', 'delete_after']);
        });
    }
};
