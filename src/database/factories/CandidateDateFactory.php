<?php

namespace Database\Factories;

use App\Models\CandidateDate;
use App\Models\Recruitment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateDate>
 */
class CandidateDateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recruitment_id' => Recruitment::factory(),
            'starts_at' => fake()->dateTimeBetween('+1 day', '+2 months'),
        ];
    }
}
