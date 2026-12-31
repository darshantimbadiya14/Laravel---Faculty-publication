<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Publication>
 */
class PublicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'faculty_id' => Faculty::factory(),
            'title' => fake()->unique()->sentence(6),
            'publication_type' => 'Journal Article',
            'venue' => fake()->company().' Journal',
            'publication_date' => fake()->dateTimeBetween('-5 years', '-1 day')->format('Y-m-d'),
            'indexing' => 'Scopus',
            'citations' => 0,
            'status' => 'Published',
            'approval_status' => 'approved',
        ];
    }

    public function pending(): static
    {
        return $this->state(['approval_status' => 'pending']);
    }
}
