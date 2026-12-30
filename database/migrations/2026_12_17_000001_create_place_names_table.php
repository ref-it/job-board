<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The places job offers are located with, filled by the command places:import
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('place_names', function (Blueprint $table): void {
            $table->id();
            // simplified, see App\Support\Geocoder::key() - several per place
            $table->string('name', 100)->index();
            $table->double('latitude');
            $table->double('longitude');
            $table->unsignedInteger('population')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_names');
    }
};
