<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Degree programmes are not grouped by faculty
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn('faculty');
        });

        Schema::dropIfExists('faculties');
    }

    public function down(): void
    {
        Schema::create('faculties', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
        });

        Schema::table('courses', function (Blueprint $table): void {
            $table->integer('faculty')->nullable();
        });
    }
};
