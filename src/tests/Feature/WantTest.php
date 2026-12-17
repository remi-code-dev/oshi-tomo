<?php

namespace Tests\Feature;

use App\Enums\WantStatus;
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

    public function test_owner_can_approve_decline_and_undo(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();
        $recruitment->wantedUsers()->attach($user);

        // 承認 → 見送り → 返事待ちに戻す、の順に変えられる
        foreach ([WantStatus::Approved, WantStatus::Declined, WantStatus::Pending] as $status) {
            $this->actingAs($recruitment->user)
                ->patch(route('recruitments.wants.update', [$recruitment, $user]), ['status' => $status->value])
                ->assertRedirect(route('recruitments.show', $recruitment))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('recruitment_user', [
                'recruitment_id' => $recruitment->id,
                'user_id' => $user->id,
                'status' => $status->value,
            ]);
        }
    }

    public function test_only_owner_can_select_member(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();
        $recruitment->wantedUsers()->attach($user);
        $url = route('recruitments.wants.update', [$recruitment, $user]);

        // ログインしていない人は、ログイン画面へ
        $this->patch($url, ['status' => 'approved'])->assertRedirect(route('login'));

        // 「行きたい！」を押した人が、自分で自分を承認することはできない
        $this->actingAs($user)->patch($url, ['status' => 'approved'])->assertForbidden();

        $this->assertDatabaseHas('recruitment_user', ['user_id' => $user->id, 'status' => 'pending']);
    }

    public function test_cannot_select_user_who_did_not_want(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($recruitment->user)
            ->patch(route('recruitments.wants.update', [$recruitment, $user]), ['status' => 'approved'])
            ->assertNotFound();

        $this->assertDatabaseCount('recruitment_user', 0);
    }

    public function test_cannot_approve_more_than_capacity(): void
    {
        // 募集人数 2人 ＝ 自分のほかに2人まで承認できる
        $recruitment = Recruitment::factory()->create(['capacity' => 2]);
        [$first, $second, $third] = User::factory()->count(3)->create()->all();
        $recruitment->wantedUsers()->attach([$first->id, $second->id, $third->id]);
        $this->actingAs($recruitment->user);

        foreach ([$first, $second] as $user) {
            $this->patch(route('recruitments.wants.update', [$recruitment, $user]), ['status' => 'approved'])
                ->assertSessionHasNoErrors();
        }

        // 3人目は承認できない
        $this->patch(route('recruitments.wants.update', [$recruitment, $third]), ['status' => 'approved'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('recruitment_user', ['user_id' => $third->id, 'status' => 'pending']);

        // 1人目を見送りにすると、3人目を承認できる
        $this->patch(route('recruitments.wants.update', [$recruitment, $first]), ['status' => 'declined']);
        $this->patch(route('recruitments.wants.update', [$recruitment, $third]), ['status' => 'approved'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('recruitment_user', ['user_id' => $third->id, 'status' => 'approved']);
    }

    public function test_rejects_invalid_status(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();
        $recruitment->wantedUsers()->attach($user);

        $this->actingAs($recruitment->user)
            ->patch(route('recruitments.wants.update', [$recruitment, $user]), ['status' => 'unknown'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('recruitment_user', ['user_id' => $user->id, 'status' => 'pending']);
    }

    public function test_only_owner_sees_wanted_users(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create(['name' => '行きたい花子']);
        $recruitment->wantedUsers()->attach($user);
        $url = route('recruitments.show', $recruitment);

        // ログインしていない人・ほかの人には、誰が押したか見えない
        $this->get($url)->assertDontSee('行きたい花子');
        $this->actingAs(User::factory()->create())->get($url)->assertDontSee('行きたい花子');

        // 募集した本人には、名前・プロフィールへのリンク・ボタンが見える
        $this->actingAs($recruitment->user)->get($url)
            ->assertSee('行きたい花子')
            ->assertSee(route('users.show', $user))
            ->assertSee('承認</button>', false)
            ->assertSee('見送り</button>', false);
    }

    public function test_reply_is_shown_only_to_the_user(): void
    {
        $recruitment = Recruitment::factory()->create();
        [$approved, $declined, $other] = User::factory()->count(3)->create()->all();
        $recruitment->wantedUsers()->attach($approved, ['status' => 'approved']);
        $recruitment->wantedUsers()->attach($declined, ['status' => 'declined']);
        $url = route('recruitments.show', $recruitment);

        $this->actingAs($approved)->get($url)
            ->assertSee('一緒に行く人に選ばれました')
            ->assertDontSee('ご縁がありませんでした');

        $this->actingAs($declined)->get($url)
            ->assertSee('ご縁がありませんでした')
            ->assertDontSee('一緒に行く人に選ばれました');

        $this->actingAs($other)->get($url)
            ->assertDontSee('ご縁がありませんでした')
            ->assertDontSee('一緒に行く人に選ばれました');
    }
}
