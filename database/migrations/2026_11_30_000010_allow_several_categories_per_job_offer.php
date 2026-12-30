<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A job offer can be in several categories (like in several degree
 * programmes): the single category becomes a list of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->json('categories')->nullable()->after('language');
        });

        foreach (DB::table('jobs')->whereNotNull('category')->get(['id', 'category']) as $row) {
            DB::table('jobs')->where('id', $row->id)->update(['categories' => json_encode([(int) $row->category])]);
        }

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->integer('category')->nullable()->after('language');
        });

        // only the first category fits back
        foreach (DB::table('jobs')->whereNotNull('categories')->get(['id', 'categories']) as $row) {
            $categories = json_decode((string) $row->categories, true);
            DB::table('jobs')->where('id', $row->id)->update(['category' => is_array($categories) ? ($categories[0] ?? null) : null]);
        }

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropColumn('categories');
        });
    }
};
