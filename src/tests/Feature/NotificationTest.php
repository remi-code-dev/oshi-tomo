<?php

namespace Tests\Feature;

use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\RecruitmentWanted;
use App\Notifications\WantReplied;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * アプリ内の通知のテスト（Issue #32）
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    public function test_owner_is_notified_when_wanted_and_it_disappears_when_cancelled(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();

        // 押す → 募集した人にだけ届く
        $this->actingAs($user)->postJson(route('recruitments.want', $recruitment))->assertOk();

        $this->assertDatabaseCount('notifications', 1);
        $notification = $recruitment->user->notifications()->sole();
        $this->assertSame(RecruitmentWanted::class, $notification->type);
        $this->assertSame($recruitment->id, $notification->data['recruitment_id']);
        $this->assertSame($user->name, $notification->data['user_name']);

        // 取り消す → 通知も消える
        $this->actingAs($user)->postJson(route('recruitments.want', $recruitment))->assertOk();
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_cancel_does_not_delete_other_users_notification(): void
    {
        $recruitment = Recruitment::factory()->create();
        [$user, $other] = User::factory()->count(2)->create()->all();

        $this->actingAs($user)->postJson(route('recruitments.want', $recruitment));
        $this->actingAs($other)->postJson(route('recruitments.want', $recruitment));
        $this->actingAs($user)->postJson(route('recruitments.want', $recruitment)); // user だけ取り消す

        $this->assertSame($other->id, $recruitment->user->notifications()->sole()->data['user_id']);
    }

    public function test_user_is_notified_of_reply(): void
    {
        $recruitment = Recruitment::factory()->create();
        $user = User::factory()->create();
        $recruitment->wantedUsers()->attach($user);
        $url = route('recruitments.wants.update', [$recruitment, $user]);
        $this->actingAs($recruitment->user);

        // 承認 → 届く。同じ返事をもう一度送っても、増えない
        $this->patch($url, ['status' => 'approved']);
        $first = $user->notifications()->sole();
        $this->assertSame(WantReplied::class, $first->type);
        $this->assertSame('approved', $first->data['status']);
        $this->patch($url, ['status' => 'approved']);
        $this->assertSame($first->id, $user->notifications()->sole()->id);

        // 見送りに変える → 前の通知は消えて、新しい通知だけになる
        $this->patch($url, ['status' => 'declined']);
        $this->assertSame('declined', $user->notifications()->sole()->data['status']);

        // 返事待ちに戻す → 通知も消える
        $this->patch($url, ['status' => 'pending']);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_notifications_are_deleted_with_recruitment(): void
    {
        $recruitment = Recruitment::factory()->create();
        $another = Recruitment::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->postJson(route('recruitments.want', $recruitment));
        $this->actingAs($user)->postJson(route('recruitments.want', $another));

        $this->actingAs($recruitment->user)->delete(route('recruitments.destroy', $recruitment));

        // 消した募集の通知だけが消える
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, $another->user->notifications()->count());
    }

    public function test_notifications_are_deleted_with_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = Recruitment::factory()->for($user)->create();
        $others = Recruitment::factory()->for($other)->create();

        $this->actingAs($user)->postJson(route('recruitments.want', $others)); // other に届く（user の名前入り）
        $this->actingAs($other)->postJson(route('recruitments.want', $mine)); // user に届く
        $this->actingAs($user)->patch(route('recruitments.wants.update', [$mine, $other]), ['status' => 'approved']); // other に届く
        $this->assertDatabaseCount('notifications', 3);

        // Factory のパスワードは password
        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('notifications', 0);
    }
}
