<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Texts administrators edit: the introduction on the start page and the legal
 * pages. They start with the texts in database/data/texts, if there are any
 * (instance-specific, not part of the repository), and empty otherwise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_texts', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->longText('de')->nullable();
            $table->longText('en')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        foreach (['start', 'imprint', 'privacy', 'accessibility'] as $key) {
            $content = [];
            foreach (['de', 'en'] as $locale) {
                $file = database_path("data/texts/{$key}.{$locale}.html");
                $content[$locale] = is_file($file) ? trim((string) file_get_contents($file)) : null;
            }

            DB::table('page_texts')->insert(['key' => $key, ...$content, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('page_texts');
    }
};
