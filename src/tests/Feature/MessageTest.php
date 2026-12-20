<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\NewMessage;
use App\Notifications\RecruitmentClosed;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 募集ごとのメッセージのテスト（Issue #35）
 */
class MessageTest extends TestCase
{
    use RefreshDatabase;

    private Recruitment $recruitment;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $this->recruitment = Recruitment::factory()->create(['title' => 'コラボカフェ', 'event_at' => now()->addDays(5)]);
    }

    private function wantedUser(string $status): User
    {
        $user = User::factory()->create();
        $this->recruitment->wantedUsers()->attach($user, ['status' => $status]);

        return $user;
    }

    private function open(User $user): TestResponse
    {
        return $this->actingAs($user)->get(route('recruitments.messages.show', $this->recruitment));
    }

    private function send(User $user, string $body = '改札で待っています'): TestResponse
    {
        return $this->actingAs($user)->post(route('recruitments.messages.store', $this->recruitment), ['body' => $body]);
    }

    public function test_owner_and_approved_user_can_open_the_room(): void
    {
        $approved = $this->wantedUser('approved');
        Message::factory()->for($this->recruitment)->for($approved)->create(['body' => 'よろしくお願いします']);

        $this->open($this->recruitment->user)->assertOk()->assertSee('よろしくお願いします');
        $this->open($approved)->assertOk()->assertSee('よろしくお願いします');
    }

    public function test_others_cannot_open_the_room(): void
    {
        // ログインしていない人は、ログイン画面へ（actingAs が残るので最初に確かめる）
        $this->get(route('recruitments.messages.show', $this->recruitment))->assertRedirect(route('login'));
        $this->get(route('messages.index'))->assertRedirect(route('login'));

        $this->open($this->wantedUser('pending'))->assertForbidden();
        $this->open($this->wantedUser('declined'))->assertForbidden();
        $this->open(User::factory()->create())->assertForbidden();
    }

    public function test_user_loses_access_when_approval_is_cancelled(): void
    {
        $user = $this->wantedUser('approved');
        $this->open($user)->assertOk();

        $this->recruitment->wantedUsers()->updateExistingPivot($user->id, ['status' => 'pending']);

        $this->open($user)->assertForbidden();
        $this->send($user)->assertForbidden();
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_only_members_can_send(): void
    {
        // ログインしていない人
        $this->post(route('recruitments.messages.store', $this->recruitment), ['body' => 'こんにちは'])->assertRedirect(route('login'));

        $this->send($this->wantedUser('pending'))->assertForbidden();
        $this->send($this->wantedUser('declined'))->assertForbidden();
        $this->send(User::factory()->create())->assertForbidden();
        $this->assertDatabaseCount('messages', 0);

        $approved = $this->wantedUser('approved');
        $this->send($approved, '承認された人です')->assertRedirect(route('recruitments.messages.show', $this->recruitment));
        $this->send($this->recruitment->user, '募集した人です')->assertRedirect(route('recruitments.messages.show', $this->recruitment));

        $this->assertDatabaseHas('messages', ['recruitment_id' => $this->recruitment->id, 'user_id' => $approved->id, 'body' => '承認された人です']);
        $this->assertDatabaseHas('messages', ['recruitment_id' => $this->recruitment->id, 'user_id' => $this->recruitment->user_id, 'body' => '募集した人です']);
    }

    public function test_body_is_required_and_up_to_1000_characters(): void
    {
        $approved = $this->wantedUser('approved');

        $this->send($approved, '')->assertSessionHasErrors('body');
        $this->send($approved, '   ')->assertSessionHasErrors('body'); // 空白だけ
        $this->send($approved, str_repeat('あ', 1001))->assertSessionHasErrors('body');
        $this->assertDatabaseCount('messages', 0);

        $this->send($approved, str_repeat('あ', 1000))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_members_can_send_after_the_recruitment_is_closed_or_past(): void
    {
        $approved = $this->wantedUser('approved');

        // 締め切ったあと
        $this->recruitment->forceFill(['closed_at' => now()])->save();
        $this->send($approved)->assertSessionHasNoErrors()->assertRedirect();

        // 日時が過ぎたあと
        $this->recruitment->forceFill(['event_at' => now()->subDay()])->save();
        $this->send($approved)->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('messages', 2);
    }

    public function test_other_members_are_notified(): void
    {
        $sender = $this->wantedUser('approved');
        $approved = $this->wantedUser('approved');
        $pending = $this->wantedUser('pending');

        $this->send($sender);

        foreach ([$this->recruitment->user, $approved] as $receiver) {
            $notification = $receiver->notifications()->sole();
            $this->assertSame(NewMessage::class, $notification->type);
            $this->assertSame($this->recruitment->id, $notification->data['recruitment_id']);
        }
        $this->assertSame(0, $sender->notifications()->count()); // 自分には送らない
        $this->assertSame(0, $pending->notifications()->count()); // メンバーではない人には送らない

        // 通知の一覧から、部屋へ行ける
        $this->actingAs($approved)->get(route('notifications.index'))
            ->assertSee('「コラボカフェ」に新しいメッセージがあります')
            ->assertSee(route('recruitments.messages.show', $this->recruitment));
    }

    public function test_notification_is_not_added_while_unread(): void
    {
        $approved = $this->wantedUser('approved');
        $owner = $this->recruitment->user;

        $this->send($owner, '1通目');
        $this->send($owner, '2通目');
        $this->assertSame(1, $approved->notifications()->count());

        // 部屋を開いて読んだあとは、また届く
        $this->open($approved);
        $this->send($owner, '3通目');
        $this->assertSame(2, $approved->notifications()->count());
    }

    public function test_opening_the_room_marks_only_its_message_notifications_as_read(): void
    {
        $approved = $this->wantedUser('approved');
        $other = Recruitment::factory()->create(['event_at' => now()->addDays(5)]);

        $approved->notify(new NewMessage($this->recruitment));
        $approved->notify(new NewMessage($other)); // ほかの部屋のメッセージ
        $approved->notify(new RecruitmentClosed($this->recruitment)); // メッセージではない通知

        $this->open($approved)->assertOk();

        $read = $approved->readNotifications()->sole();
        $this->assertSame(NewMessage::class, $read->type);
        $this->assertSame($this->recruitment->id, $read->data['recruitment_id']);
        $this->assertSame(2, $approved->unreadNotifications()->count());
    }

    public function test_message_notifications_are_deleted_when_user_leaves_the_room(): void
    {
        $owner = $this->recruitment->user;
        $cancelled = $this->wantedUser('approved'); // 承認を取り消される人
        $left = $this->wantedUser('approved'); // 自分で「行きたい！」を取り消す人
        $stays = $this->wantedUser('approved');

        $other = Recruitment::factory()->create(['event_at' => now()->addDays(5)]);
        $cancelled->notify(new NewMessage($other)); // ほかの部屋の通知は残る
        $this->send($owner);

        $this->actingAs($owner)
            ->patch(route('recruitments.wants.update', [$this->recruitment, $cancelled]), ['status' => 'pending'])
            ->assertSessionHasNoErrors();
        $this->actingAs($left)->postJson(route('recruitments.want', $this->recruitment))->assertOk();

        $this->assertSame($other->id, $cancelled->notifications()->where('type', NewMessage::class)->sole()->data['recruitment_id']);
        $this->assertSame(0, $left->notifications()->where('type', NewMessage::class)->count());
        $this->assertSame(1, $stays->notifications()->where('type', NewMessage::class)->count());
    }

    public function test_index_shows_only_my_rooms_in_order_of_latest_message(): void
    {
        $user = $this->wantedUser('approved'); // 「コラボカフェ」に承認されている

        $mine = Recruitment::factory()->for($user)->create(['title' => '自分の募集', 'event_at' => now()->addDays(5)]);
        $mine->wantedUsers()->attach(User::factory()->create(), ['status' => 'approved']);

        // 承認した人がいない自分の募集、返事待ちの募集、関係のない募集は出ない
        Recruitment::factory()->for($user)->create(['title' => '承認なしの募集', 'event_at' => now()->addDays(5)]);
        $pending = Recruitment::factory()->create(['title' => '返事待ちの募集', 'event_at' => now()->addDays(5)]);
        $pending->wantedUsers()->attach($user, ['status' => 'pending']);
        Recruitment::factory()->create(['title' => '関係のない募集', 'event_at' => now()->addDays(5)]);

        // メッセージがある部屋が上、まだない部屋が下
        Message::factory()->for($this->recruitment)->for($user)->create(['body' => '最後のメッセージです']);

        $this->actingAs($user)->get(route('messages.index'))
            ->assertOk()
            ->assertSeeInOrder(['コラボカフェ', '最後のメッセージです', '自分の募集', 'まだメッセージはありません'])
            ->assertDontSee('承認なしの募集')
            ->assertDontSee('返事待ちの募集')
            ->assertDontSee('関係のない募集');

        // 自分の募集に新しいメッセージが来たら、上に来る
        Message::factory()->for($mine)->for($user)->create(['created_at' => now()->addMinute()]);

        $this->actingAs($user)->get(route('messages.index'))->assertSeeInOrder(['自分の募集', 'コラボカフェ']);
    }

    public function test_button_is_shown_only_when_the_room_has_members(): void
    {
        $show = route('recruitments.show', $this->recruitment);
        $pending = $this->wantedUser('pending');

        $this->get($show)->assertOk()->assertDontSee('メッセージを開く'); // ログインしていない人
        $this->actingAs($pending)->get($show)->assertDontSee('メッセージを開く');
        $this->actingAs($this->recruitment->user)->get($show)->assertDontSee('メッセージを開く'); // 承認した人がまだいない

        $approved = $this->wantedUser('approved');

        $this->actingAs($approved)->get($show)->assertSee('メッセージを開く');
        $this->actingAs($this->recruitment->user)->get($show)->assertSee('メッセージを開く');
        $this->actingAs($pending)->get($show)->assertDontSee('メッセージを開く');
    }
}
