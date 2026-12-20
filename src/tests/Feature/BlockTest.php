<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\NewMessage;
use App\Notifications\RecruitmentWanted;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ブロックのテスト（Issue #16）
 */
class BlockTest extends TestCase
{
    use RefreshDatabase;

    private User $blocker; // ブロックする人

    private User $blocked; // ブロックされる人

    private User $owner; // 別の募集をした人

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $this->blocker = User::factory()->create(['name' => 'ブロックする人']);
        $this->blocked = User::factory()->create(['name' => 'ブロックされる人']);
        $this->owner = User::factory()->create(['name' => '募集した人']);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function recruitmentOf(User $user, string $title, array $attributes = []): Recruitment
    {
        return Recruitment::factory()->for($user)->create(['title' => $title, 'event_at' => now()->addDays(5)] + $attributes);
    }

    /**
     * 「行きたい！」を押した状態を作る（〇× と、両方に届いた通知も）
     */
    private function want(Recruitment $recruitment, User $user, string $status = 'approved'): void
    {
        $recruitment->wantedUsers()->attach($user, ['status' => $status]);
        $recruitment->candidateDates()->firstOrFail()->answeredUsers()->attach($user, ['is_available' => true]);
        $recruitment->user->notify(new RecruitmentWanted($recruitment, $user));
        $user->notify(new NewMessage($recruitment));
    }

    private function block(): void
    {
        $this->actingAs($this->blocker)->post(route('users.block', $this->blocked))
            ->assertRedirect(route('users.show', $this->blocked));
    }

    public function test_guest_and_self_cannot_block(): void
    {
        $this->post(route('users.block', $this->blocked))->assertRedirect(route('login'));
        $this->get(route('blocks.index'))->assertRedirect(route('login'));

        $this->actingAs($this->blocker)->post(route('users.block', $this->blocker))->assertForbidden();

        $this->assertDatabaseCount('blocks', 0);
    }

    public function test_recruitments_are_hidden_from_each_other(): void
    {
        $blockerRecruitment = $this->recruitmentOf($this->blocker, 'した人の募集');
        $blockedRecruitment = $this->recruitmentOf($this->blocked, 'された人の募集');
        $this->recruitmentOf($this->owner, '関係のない募集');

        $this->block();
        $this->block(); // 2回押しても1件だけ
        $this->assertDatabaseCount('blocks', 1);

        foreach ([[$this->blocker, $blockedRecruitment], [$this->blocked, $blockerRecruitment]] as [$user, $hidden]) {
            $this->actingAs($user);
            $this->get(route('recruitments.index'))->assertOk()->assertDontSee($hidden->title)->assertSee('関係のない募集');
            $this->get(route('users.show', $hidden->user))->assertOk()->assertDontSee($hidden->title);
            $this->get(route('recruitments.show', $hidden))->assertNotFound();
            $this->postJson(route('recruitments.want', $hidden))->assertForbidden(); // 「行きたい！」も押せない
        }

        // ブロックしていることは、ブロックした本人の画面にだけ出る
        $this->actingAs($this->blocker)->get(route('users.show', $this->blocked))->assertSee('この人をブロックしています');
        $this->actingAs($this->blocked)->get(route('users.show', $this->blocker))->assertDontSee('ブロックしています');
    }

    public function test_connections_are_removed_only_between_the_two(): void
    {
        // お互いの募集（片方は締め切ってある）
        $this->want($this->recruitmentOf($this->blocker, 'した人の募集'), $this->blocked);
        $this->want($this->recruitmentOf($this->blocked, 'された人の募集', ['closed_at' => now()]), $this->blocker);

        // 別の人の募集では、2人とも残る
        $other = $this->recruitmentOf($this->owner, '別の人の募集');
        $this->want($other, $this->blocker);
        $this->want($other, $this->blocked);

        $this->block();

        $this->assertDatabaseCount('recruitment_user', 2);
        $this->assertSame(2, $other->approvedUsers()->count());
        $this->assertDatabaseCount('candidate_date_user', 2);

        // 残る通知は、別の人の募集のものだけ（ブロックされた人に「ブロックされた」という通知も届かない）
        $this->assertSame(2, $this->owner->notifications()->count());
        $this->assertSame($other->id, $this->blocker->notifications()->sole()->data['recruitment_id']);
        $this->assertSame($other->id, $this->blocked->notifications()->sole()->data['recruitment_id']);
    }

    public function test_only_the_blocker_can_unblock(): void
    {
        $recruitment = $this->recruitmentOf($this->blocked, 'された人の募集');
        $this->want($recruitment, $this->blocker);
        $this->block();

        // ブロックされた人が解除しようとしても、何も変わらない
        $this->actingAs($this->blocked)->delete(route('users.unblock', $this->blocker));
        $this->assertDatabaseCount('blocks', 1);

        $this->actingAs($this->blocker)->delete(route('users.unblock', $this->blocked));
        $this->assertDatabaseCount('blocks', 0);

        $this->get(route('recruitments.show', $recruitment))->assertOk();
        $this->assertDatabaseCount('recruitment_user', 0); // 消えた承認は元に戻らない
    }

    public function test_message_of_blocked_user_is_collapsed_but_readable(): void
    {
        $recruitment = $this->recruitmentOf($this->owner, '別の人の募集');
        $recruitment->wantedUsers()->attach([$this->blocker->id, $this->blocked->id], ['status' => 'approved']);
        $this->block();

        $room = route('recruitments.messages.show', $recruitment);
        $this->actingAs($this->blocked)->post(route('recruitments.messages.store', $recruitment), ['body' => '南口に変わりました']);

        // 集合場所の変更などに気づけるように、ブロックした人にも通知が届く
        $this->assertSame(NewMessage::class, $this->blocker->notifications()->sole()->type);

        // 一覧では隠す。部屋では、決まった文の下の「表示する」から読める
        $this->actingAs($this->blocker)->get(route('messages.index'))->assertSee(Message::HIDDEN_BODY)->assertDontSee('南口に変わりました');
        $this->get($room)->assertSeeInOrder([Message::HIDDEN_BODY, '南口に変わりました', '表示する</button>'], false);

        // ほかの人の画面は変わらない
        foreach ([$this->owner, $this->blocked] as $user) {
            $this->actingAs($user)->get($room)->assertSee('南口に変わりました')->assertDontSee(Message::HIDDEN_BODY);
        }
    }

    public function test_warning_is_shown_only_to_the_blocker_after_both_are_approved(): void
    {
        $warning = 'ブロックした人が参加しています';
        $recruitment = $this->recruitmentOf($this->owner, '別の人の募集');
        $show = route('recruitments.show', $recruitment);
        $this->block();

        $recruitment->wantedUsers()->attach($this->blocker, ['status' => 'approved']);
        $recruitment->wantedUsers()->attach($this->blocked, ['status' => 'pending']);

        // 相手がまだ承認されていないときは出さない（相手がどこへ行くか分かってしまうため）
        $this->actingAs($this->blocker)->get($show)->assertOk()->assertDontSee($warning);

        // 自分がまだ承認されていないときも出さない
        $recruitment->wantedUsers()->updateExistingPivot($this->blocker->id, ['status' => 'pending']);
        $recruitment->wantedUsers()->updateExistingPivot($this->blocked->id, ['status' => 'approved']);
        $this->get($show)->assertDontSee($warning);

        $recruitment->wantedUsers()->updateExistingPivot($this->blocker->id, ['status' => 'approved']);
        $this->get($show)->assertSee($warning);
        $this->get(route('recruitments.messages.show', $recruitment))->assertSee($warning);

        foreach ([$this->blocked, $this->owner] as $user) {
            $this->actingAs($user)->get($show)->assertOk()->assertDontSee($warning);
            $this->get(route('recruitments.messages.show', $recruitment))->assertOk()->assertDontSee($warning);
        }
    }

    public function test_confirm_dialog_warns_when_both_join_the_same_recruitment(): void
    {
        $profile = route('users.show', $this->blocked);
        $recruitment = $this->recruitmentOf($this->owner, '別の人の募集');

        $this->get($profile)->assertOk()->assertDontSee('この人をブロックする'); // ログインしていない人
        $this->actingAs($this->blocker)->get($profile)->assertSee('この人をブロックする')->assertDontSee('当日会う可能性');

        $recruitment->wantedUsers()->attach([$this->blocker->id, $this->blocked->id], ['status' => 'approved']);
        $this->get($profile)->assertSee('当日会う可能性');

        // もう終わった募集なら出さない
        $recruitment->forceFill(['event_at' => now()->subDay()])->save();
        $this->get($profile)->assertDontSee('当日会う可能性');
    }

    public function test_index_shows_only_users_i_blocked(): void
    {
        $this->block();

        $this->actingAs($this->blocker)->get(route('blocks.index'))->assertOk()->assertSee('ブロックされる人')->assertDontSee('募集した人');
        $this->actingAs($this->blocked)->get(route('blocks.index'))->assertOk()->assertDontSee('ブロックする人')->assertSee('ブロックした人はいません');
    }
}
