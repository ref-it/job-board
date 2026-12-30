<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The newsletter: email addresses with what they want to hear about, kept
 * here instead of a mailing list. The token is the key in the links of the
 * emails (settings, unsubscribing); sent_until the day from which on newly
 * published offers have not been sent yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5);
            $table->string('frequency', 10);
            $table->json('categories')->nullable();
            $table->json('courses')->nullable();
            $table->string('token', 64)->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->date('sent_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscriptions');
    }
};
