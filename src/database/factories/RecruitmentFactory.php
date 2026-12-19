<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * 作品・カテゴリ・都道府県は、Seeder で入れたマスタから選ぶ（先に Seeder を実行しておく）
 *
 * @extends Factory<Recruitment>
 */
class RecruitmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'work_id' => Work::inRandomOrder()->value('id'),
            'category_id' => Category::inRandomOrder()->value('id'),
            'prefecture_id' => Prefecture::inRandomOrder()->value('id'),
            'title' => fake()->randomElement([
                'コラボカフェ一緒に行きませんか',
                '聖地で写真を撮りたいです',
                'ライブ後にお茶しませんか',
                'グッズの交換をしたいです',
                'ポップアップストアに一緒に行ける方',
            ]),
            'oshi_character' => fake()->optional()->firstName(),
            'allow_same_oshi' => fake()->boolean(),
            'event_at' => fake()->dateTimeBetween('+1 day', '+2 months'),
            'capacity' => fake()->numberBetween(1, 10),
            'description' => fake()->optional()->realText(100),
        ];
    }

    /**
     * 募集を作ったら、日時（event_at）を候補1つとして作る（本物の募集と同じ形にするため。Issue #33）
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Recruitment $recruitment) {
            $recruitment->candidateDates()->create(['starts_at' => $recruitment->event_at]);
        });
    }
}
