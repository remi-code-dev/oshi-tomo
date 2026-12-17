<?php

namespace Tests\Feature;

use App\Enums\WantStatus;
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

    public function test_bell_shows_unread_count_and_list_marks_as_read(): void
    {
        $recruitment = Recruitment::factory()->create(['title' => 'コラボカフェに行こう']);
        $owner = $recruitment->user;
        $user = User::factory()->create(['name' => '行きたい花子']);

        // 通知がなくても 🔔 は出る（数は出ない）
        $this->actingAs($owner)->get(route('recruitments.index'))
            ->assertSee('🔔')
            ->assertDontSee('まだ見ていない通知');

        $this->actingAs($user)->postJson(route('recruitments.want', $recruitment));

        // 届いたら、まだ見ていない数が出る
        $this->actingAs($owner->fresh())->get(route('recruitments.index'))->assertSee('まだ見ていない通知 1件');

        // 一覧を開くと、色が付いて表示され、募集へのリンクがある。開いたら「見た」になる
        $this->get(route('notifications.index'))
            ->assertSee('行きたい花子さんが「コラボカフェに行こう」に「行きたい！」を押しました')
            ->assertSee(route('recruitments.show', $recruitment))
            ->assertSee('bg-pink-50')
            ->assertDontSee('まだ見ていない通知');
        $this->assertSame(0, $owner->unreadNotifications()->count());

        // もう一度開いても、過去の通知として残っている（色は付かない）
        $this->get(route('notifications.index'))
            ->assertSee('行きたい花子さん')
            ->assertDontSee('bg-pink-50');
    }

    public function test_reply_messages_are_shown_in_list(): void
    {
        $user = User::factory()->create();
        $approved = Recruitment::factory()->create(['title' => '選ばれた募集']);
        $declined = Recruitment::factory()->create(['title' => '見送りの募集']);
        $user->notify(new WantReplied($approved, WantStatus::Approved));
        $user->notify(new WantReplied($declined, WantStatus::Declined));

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertSee('「選ばれた募集」で、一緒に行く人に選ばれました！')
            ->assertSee('「見送りの募集」は、今回はご縁がありませんでした');
    }

    public function test_only_own_notifications_are_shown(): void
    {
        $user = User::factory()->create();
        $user->notify(new WantReplied(Recruitment::factory()->create(['title' => 'ひみつの募集']), WantStatus::Approved));

        // ログインしていない人は、ログイン画面へ
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        // ほかの人には見えず、「見た」にもならない
        $this->actingAs(User::factory()->create())->get(route('notifications.index'))
            ->assertDontSee('ひみつの募集')
            ->assertSee('まだ通知はありません。');
        $this->assertSame(1, $user->unreadNotifications()->count());
    }
}
