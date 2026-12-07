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
 * 「行きたい！」（Ajax で押す・取り消す）のテスト
 */
class WantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    public function test_user_can_want_and_cancel(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();

        // 1回目：押す → JSON で wanted: true、count: 1 が返り、中間テーブルに保存される
        // postJson は Ajax と同じく Accept: application/json を付けて送る
        $this->actingAs($user)
            ->postJson(route('recruitments.want', $recruitment))
            ->assertOk()
            ->assertExactJson(['wanted' => true, 'count' => 1]);

        $this->assertDatabaseHas('recruitment_user', [
            'recruitment_id' => $recruitment->id,
            'user_id' => $user->id,
        ]);

        // 2回目：もう一度押す → 取り消される
        $this->actingAs($user)
            ->postJson(route('recruitments.want', $recruitment))
            ->assertOk()
            ->assertExactJson(['wanted' => false, 'count' => 0]);

        $this->assertDatabaseMissing('recruitment_user', [
            'recruitment_id' => $recruitment->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_owner_cannot_want_own_recruitment(): void
    {
        $recruitment = Recruitment::factory()->create();

        $this->actingAs($recruitment->user)
            ->postJson(route('recruitments.want', $recruitment))
            ->assertForbidden();

        $this->assertDatabaseCount('recruitment_user', 0);
    }

    public function test_guest_cannot_want(): void
    {
        $recruitment = Recruitment::factory()->create();

        // JSON のリクエストなので、ログイン画面へ移動せずに 401 が返る
        $this->postJson(route('recruitments.want', $recruitment))
            ->assertUnauthorized();

        $this->assertDatabaseCount('recruitment_user', 0);
    }
}
