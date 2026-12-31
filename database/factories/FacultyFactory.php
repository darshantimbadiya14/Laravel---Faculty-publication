<?php

namespace Database\Factories;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faculty>
 */
class FacultyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_code' => fake()->unique()->numerify('MU-####'),
            'name' => fake()->firstName().' '.fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'department' => fake()->randomElement(Faculty::DEPARTMENTS),
            'designation' => fake()->randomElement(Faculty::DESIGNATIONS),
            'phone' => fake()->numerify('98########'),
        ];
    }
}
