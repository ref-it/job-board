<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The logo belongs to the account of an organisation and is shown at all of
 * its job offers - the never used logo per job offer goes away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            // file name of the square logo on the local disk, see App\Support\Logo
            $table->string('logo')->nullable()->after('email');
        });

        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropColumn('company_logo');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('company_logo')->nullable();
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn('logo');
        });
    }
};
