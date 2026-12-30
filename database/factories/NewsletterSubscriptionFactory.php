<?php

namespace Database\Factories;

use App\Models\NewsletterSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscription>
 */
class NewsletterSubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'locale' => 'de',
            'frequency' => NewsletterSubscription::DAILY,
            'categories' => [],
            'courses' => [],
            'languages' => [],
        ];
    }

    /**
     * Confirmed, with newly published offers sent from the given day on
     */
    public function confirmed(?string $sentUntil = null): static
    {
        return $this->state(fn (): array => [])->afterMaking(function (NewsletterSubscription $subscription) use ($sentUntil): void {
            $subscription->forceFill([
                'confirmed_at' => now(),
                'sent_until' => $sentUntil ?? today()->toDateString(),
            ]);
        });
    }

    public function weekly(): static
    {
        return $this->state(fn (): array => ['frequency' => NewsletterSubscription::WEEKLY]);
    }
}
