<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('faculties', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
        });

        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->integer('faculty');
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
        });

        Schema::create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->json('description');
            $table->string('place');
            $table->boolean('remote');
            $table->integer('category');
            $table->json('courses');
            $table->string('link');
            $table->string('salary');
            $table->string('contact_person');
            $table->string('contact_email');
            $table->string('contact_phone');
            $table->boolean('contact_public');
            $table->string('company_name');
            $table->json('company_description');
            $table->string('company_logo');
            $table->string('company_website');
            $table->string('company_linkedin');
            $table->string('company_xing');
            $table->string('company_instagram');
            $table->string('company_facebook');
            $table->string('company_mastodon');
            $table->string('company_youtube');
            $table->date('published_from');
            $table->date('published_until');
            $table->boolean('approved');
            $table->string('approved_by');
            $table->date('approved_at');
            $table->boolean('featured');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('jobs');
    }
};
