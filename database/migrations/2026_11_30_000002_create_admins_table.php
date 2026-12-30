<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Administrators, logged in through OpenID Connect - kept apart from
        // the local accounts of organisations
        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            // the stable identifier of the person at the OpenID Connect provider
            $table->string('sub')->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->json('groups')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // Which Laravel session belongs to which session at the provider, so
        // that a back-channel logout can end it
        Schema::create('oidc_sessions', function (Blueprint $table): void {
            $table->string('sid')->primary();
            $table->string('session_id')->index();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oidc_sessions');
        Schema::dropIfExists('admins');
    }
};
