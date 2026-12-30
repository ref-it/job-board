<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The administrator who approved a job offer, instead of a free text: it was
 * never written, so nothing is lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropColumn('approved_by');
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->foreignId('approved_by')->nullable()->after('approved')->constrained('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('approved_by')->nullable();
        });
    }
};
