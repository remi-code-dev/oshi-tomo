<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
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
            'user_id' => User::factory(),
            'body' => fake()->realText(50),
        ];
    }
}
