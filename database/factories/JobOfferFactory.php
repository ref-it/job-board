<?php

namespace Database\Factories;

use App\Models\JobOffer;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobOffer>
 */
class JobOfferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'title' => fake()->jobTitle(),
            'description' => '<p>'.fake()->paragraph(8).'</p>',
            'place' => fake()->city(),
            'published_from' => today(),
            'published_until' => today()->addMonth(),
            'contact_person' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => ['approved' => true, 'approved_at' => today()]);
    }
}
