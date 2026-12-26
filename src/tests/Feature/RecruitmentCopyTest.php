<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 前の募集をコピーして、新しい募集を作るテスト（Issue #60）
 */
class RecruitmentCopyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    public function test_owner_can_open_create_form_filled_with_copy(): void
    {
        $recruitment = Recruitment::factory()->create([
            'title' => '毎月のコラボカフェ',
            'description' => 'ゆっくりお茶できる方を探しています',
            'image_path' => 'recruitments/old-photo.jpg',
            'closed_at' => now(), // 締め切った募集でもコピーできる
        ]);

        $this->actingAs($recruitment->user)
            ->get(route('recruitments.create', ['copy' => $recruitment->id]))
            ->assertOk()
            ->assertSee('前の募集をコピーしました')
            ->assertSee('value="毎月のコラボカフェ"', false)
            ->assertSee('ゆっくりお茶できる方を探しています')
            ->assertDontSee('old-photo.jpg'); // 写真はコピーしない

        // 保存するまでは作られない
        $this->assertDatabaseCount('recruitments', 1);
    }

    public function test_candidate_dates_are_not_copied(): void
    {
        $recruitment = Recruitment::factory()->create();
        $date = $recruitment->candidateDates()->create(['starts_at' => now()->addDays(3)->setTime(14, 0)]);

        $this->actingAs($recruitment->user)
            ->get(route('recruitments.create', ['copy' => $recruitment->id]))
            ->assertOk()
            ->assertDontSee($date->starts_at->format('Y-m-d\TH:i'));
    }

    public function test_others_recruitment_is_not_copied(): void
    {
        $recruitment = Recruitment::factory()->create(['title' => 'ほかの人の募集']);

        // 他の人の募集・ない番号は、空の作成画面になる
        $this->actingAs(User::factory()->create())
            ->get(route('recruitments.create', ['copy' => $recruitment->id]))
            ->assertOk()
            ->assertDontSee('前の募集をコピーしました')
            ->assertDontSee('ほかの人の募集');

        $this->actingAs(User::factory()->create())
            ->get(route('recruitments.create', ['copy' => 9999]))
            ->assertOk()
            ->assertDontSee('前の募集をコピーしました');
    }

    public function test_copy_link_is_shown_only_to_owner(): void
    {
        $recruitment = Recruitment::factory()->create();
        $copyUrl = route('recruitments.create', ['copy' => $recruitment->id]);

        $this->actingAs($recruitment->user)
            ->get(route('recruitments.show', $recruitment))
            ->assertSee($copyUrl, false);

        $this->actingAs(User::factory()->create())
            ->get(route('recruitments.show', $recruitment))
            ->assertDontSee($copyUrl, false);
    }
}
