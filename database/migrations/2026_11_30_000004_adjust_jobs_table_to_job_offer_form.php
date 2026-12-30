<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fits the job offers table to the submission form: offers are written in
 * one language with the rich text editor (HTML instead of JSON), and only
 * the fields marked as required in the form are mandatory.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('title')->change();
            $table->text('description')->change();
            $table->text('company_description')->change();

            $table->integer('category')->nullable()->change();
            $table->json('courses')->nullable()->change();
            $table->string('place')->nullable()->change();
            $table->boolean('remote')->default(false)->change();
            $table->string('link')->nullable()->change();
            $table->string('salary')->nullable()->change();
            $table->string('contact_phone')->nullable()->change();
            $table->boolean('contact_public')->default(false)->change();

            foreach (['logo', 'website', 'linkedin', 'xing', 'instagram', 'facebook', 'mastodon', 'youtube'] as $field) {
                $table->string('company_'.$field)->nullable()->change();
            }

            $table->boolean('approved')->default(false)->change();
            $table->string('approved_by')->nullable()->change();
            $table->date('approved_at')->nullable()->change();
            $table->boolean('featured')->default(false)->change();

            $table->timestamps();
        });

        // texts kept as JSON strings (see down()) become plain text again
        $columns = ['title', 'description', 'company_description'];
        foreach (DB::table('jobs')->get(['id', ...$columns]) as $row) {
            $decoded = collect($columns)
                ->mapWithKeys(fn ($column): array => [$column => json_decode((string) $row->{$column})])
                ->filter(fn ($value): bool => is_string($value));

            if ($decoded->isNotEmpty()) {
                DB::table('jobs')->where('id', $row->id)->update($decoded->all());
            }
        }
    }

    public function down(): void
    {
        $columns = ['title', 'description', 'company_description'];

        // plain text and HTML is no valid JSON: keep it as JSON strings
        foreach (DB::table('jobs')->get(['id', ...$columns]) as $row) {
            DB::table('jobs')->where('id', $row->id)->update(
                collect($columns)->mapWithKeys(fn ($column): array => [$column => json_encode($row->{$column})])->all()
            );
        }

        Schema::table('jobs', function (Blueprint $table) use ($columns): void {
            $table->dropTimestamps();

            if (DB::getDriverName() !== 'pgsql') {
                foreach ($columns as $column) {
                    $table->json($column)->change();
                }
            }
        });

        // PostgreSQL does not convert text to json on its own
        if (DB::getDriverName() === 'pgsql') {
            foreach ($columns as $column) {
                DB::statement("alter table jobs alter column {$column} type json using {$column}::json");
            }
        }
    }
};
