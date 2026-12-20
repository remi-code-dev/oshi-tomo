<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\MemberLeft;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 参加をやめるテスト（Issue #16）
 */
class RecruitmentLeaveTest extends TestCase
{
    use RefreshDatabase;

    private Recruitment $recruitment;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $this->recruitment = Recruitment::factory()->create(['title' => 'コラボカフェ', 'event_at' => now()->addDays(5), 'capacity' => 3]);
    }

    private function wantedUser(string $status): User
    {
        $user = User::factory()->create();
        $this->recruitment->wantedUsers()->attach($user, ['status' => $status]);

        return $user;
    }

    private function leave(User $user): TestResponse
    {
        return $this->actingAs($user)->post(route('recruitments.leave', $this->recruitment));
    }

    public function test_approved_user_can_leave_even_after_closed_and_owner_is_notified(): void
    {
        $this->recruitment->forceFill(['closed_at' => now()])->save();
        $user = $this->wantedUser('approved');
        $this->wantedUser('approved'); // 残る人

        $this->leave($user)->assertRedirect(route('recruitments.show', $this->recruitment));
        $this->leave($user)->assertForbidden(); // もうやめているので、2回目は何も起きない

        $notification = $this->recruitment->user->notifications()->sole();
        $this->assertSame(MemberLeft::class, $notification->type);
        $this->assertSame(1, $this->recruitment->approvedUsers()->count());

        $this->actingAs($this->recruitment->user)->get(route('notifications.index'))
            ->assertSee($user->name.'さんが「コラボカフェ」への参加をやめました（参加する人：1／3人）');
    }

    public function test_others_cannot_leave(): void
    {
        $this->post(route('recruitments.leave', $this->recruitment))->assertRedirect(route('login'));

        $this->leave($this->wantedUser('pending'))->assertForbidden();
        $this->leave($this->wantedUser('declined'))->assertForbidden();
        $this->leave(User::factory()->create())->assertForbidden();
        $this->leave($this->recruitment->user)->assertForbidden(); // 募集した本人

        $this->assertDatabaseCount('recruitment_user', 2);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_answers_are_removed_but_messages_remain(): void
    {
        $user = $this->wantedUser('approved');
        $this->recruitment->candidateDates()->firstOrFail()->answeredUsers()->attach($user, ['is_available' => true]);
        Message::factory()->for($this->recruitment)->for($user)->create(['body' => 'よろしくお願いします']);
        $room = route('recruitments.messages.show', $this->recruitment);

        $this->actingAs($user)->get($room)->assertOk()->assertSee('参加をやめる');
        $this->leave($user);

        $this->assertDatabaseCount('candidate_date_user', 0);
        $this->get($room)->assertForbidden();
        $this->actingAs($this->recruitment->user)->get($room)->assertSee('よろしくお願いします')->assertDontSee('参加をやめる');
    }

    public function test_owner_is_notified_when_approved_user_cancels_want(): void
    {
        $approved = $this->wantedUser('approved');
        $pending = $this->wantedUser('pending');
        $want = route('recruitments.want', $this->recruitment);

        // 返事待ちの人が取り消しても、知らせない
        $this->actingAs($pending)->postJson($want)->assertJson(['wanted' => false]);
        $this->assertDatabaseCount('notifications', 0);

        $this->actingAs($approved)->postJson($want)->assertJson(['wanted' => false]);
        $notification = $this->recruitment->user->notifications()->sole();
        $this->assertSame(MemberLeft::class, $notification->type);
        $this->assertSame(0, $notification->data['approved_count']);
    }
}
