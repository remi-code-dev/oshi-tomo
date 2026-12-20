<?php

namespace Database\Factories;

use App\Enums\ReportCategory;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reported_id' => User::factory(),
            'reported_email' => fn (array $attributes) => User::findOrFail($attributes['reported_id'])->email,
            'category' => ReportCategory::Harassment,
            'reason' => null,
        ];
    }
}
