<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The company data belongs to the account of the organisation instead of
 * every job offer: asked once, kept up to date in one place. Organisations
 * take the data of their newest offer.
 */
return new class extends Migration
{
    private const array FIELDS = ['description', 'website', 'linkedin', 'xing', 'instagram', 'mastodon'];

    private const array JOB_COLUMNS = [
        'company_name', 'company_description', 'company_website', 'company_linkedin', 'company_xing',
        'company_instagram', 'company_facebook', 'company_mastodon', 'company_youtube',
    ];

    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('email');
            $table->string('website')->nullable()->after('description');
            $table->string('linkedin')->nullable()->after('website');
            $table->string('xing')->nullable()->after('linkedin');
            $table->string('instagram')->nullable()->after('xing');
            $table->string('mastodon')->nullable()->after('instagram');
        });

        foreach (DB::table('organizations')->pluck('id') as $id) {
            $newest = DB::table('jobs')->where('organization_id', $id)->orderByDesc('id')->first();
            if ($newest !== null) {
                DB::table('organizations')->where('id', $id)->update(
                    collect(self::FIELDS)->mapWithKeys(fn (string $field): array => [$field => $newest->{'company_'.$field}])->all()
                );
            }
        }

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropColumn(self::JOB_COLUMNS);
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('company_name')->nullable();
            $table->text('company_description')->nullable();
            foreach (['website', 'linkedin', 'xing', 'instagram', 'facebook', 'mastodon', 'youtube'] as $field) {
                $table->string('company_'.$field)->nullable();
            }
        });

        foreach (DB::table('organizations')->get() as $organization) {
            DB::table('jobs')->where('organization_id', $organization->id)->update([
                'company_name' => $organization->name,
                ...collect(self::FIELDS)->mapWithKeys(fn (string $field): array => ['company_'.$field => $organization->{$field}])->all(),
            ]);
        }

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn(self::FIELDS);
        });
    }
};
