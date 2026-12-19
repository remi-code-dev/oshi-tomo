<?php

namespace Tests\Feature;

use App\Models\CandidateDate;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\DateDecided;
use App\Notifications\RecruitmentClosed;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 募集の締め切りのテスト（Issue #34）
 */
class RecruitmentCloseTest extends TestCase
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

    private function close(?User $user = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user ?? $this->recruitment->user)->post(route('recruitments.close', $this->recruitment));
    }

    public function test_owner_can_close_and_pending_and_approved_users_are_notified(): void
    {
        $pending = $this->wantedUser('pending');
        $approved = $this->wantedUser('approved');
        $declined = $this->wantedUser('declined');

        $this->close()->assertRedirect(route('recruitments.show', $this->recruitment))->assertSessionHasNoErrors();

        $this->assertNotNull($this->recruitment->fresh()->closed_at);
        $this->assertSame(RecruitmentClosed::class, $pending->notifications()->sole()->type);
        $this->assertSame(RecruitmentClosed::class, $approved->notifications()->sole()->type);
        $this->assertSame(0, $declined->notifications()->count()); // 見送りの人には送らない

        $this->actingAs($pending)->get(route('notifications.index'))->assertSee('「コラボカフェ」の募集は締め切られました');
    }

    public function test_only_owner_can_close_once(): void
    {
        $pending = $this->wantedUser('pending');

        $this->post(route('recruitments.close', $this->recruitment))->assertRedirect(route('login'));
        $this->close($pending)->assertForbidden();

        // 1回締め切ったら、もう締め切れない（再開もできない）
        $this->close()->assertSessionHasNoErrors();
        $this->close()->assertForbidden();
        $this->assertSame(1, $pending->notifications()->count());
    }

    public function test_deciding_date_closes_recruitment_automatically(): void
    {
        $date = $this->recruitment->candidateDates()->sole();
        $approved = $this->wantedUser('approved');
        $pending = $this->wantedUser('pending');
        $declined = $this->wantedUser('declined');
        $date->answeredUsers()->attach($approved, ['is_available' => true]);

        $this->actingAs($this->recruitment->user)
            ->post(route('recruitments.date.decide', $this->recruitment), ['candidate_date_id' => $date->id])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($this->recruitment->fresh()->closed_at);
        // 承認した人には「日程が決まった」だけ、返事待ちの人には「締め切られた」、見送りの人には何も送らない
        $this->assertSame(DateDecided::class, $approved->notifications()->sole()->type);
        $this->assertSame(RecruitmentClosed::class, $pending->notifications()->sole()->type);
        $this->assertSame(0, $declined->notifications()->count());
    }

    public function test_closed_recruitment_cannot_be_wanted_answered_selected_or_decided(): void
    {
        $date = $this->recruitment->candidateDates()->sole();
        $pending = $this->wantedUser('pending');
        $this->close();

        // 「行きたい！」は、押すことも取り消すこともできない
        $this->actingAs(User::factory()->create())->postJson(route('recruitments.want', $this->recruitment))->assertForbidden();
        $this->actingAs($pending)->postJson(route('recruitments.want', $this->recruitment))->assertForbidden();
        $this->assertDatabaseHas('recruitment_user', ['user_id' => $pending->id]);

        // 〇× も付けられない
        $this->actingAs($pending)
            ->put(route('recruitments.answers.update', $this->recruitment), ['answers' => [$date->id => '1']])
            ->assertForbidden();

        // 承認も、日程を決めることもできない
        $this->actingAs($this->recruitment->user)
            ->patch(route('recruitments.wants.update', [$this->recruitment, $pending]), ['status' => 'approved'])
            ->assertForbidden();
        $this->actingAs($this->recruitment->user)
            ->post(route('recruitments.date.decide', $this->recruitment), ['candidate_date_id' => $date->id])
            ->assertSessionHasErrors('candidate_date_id');

        $this->assertDatabaseHas('recruitment_user', ['user_id' => $pending->id, 'status' => 'pending']);
        $this->assertNull($this->recruitment->fresh()->date_decided_at);
    }

    public function test_past_recruitment_is_treated_as_closed(): void
    {
        $past = Recruitment::factory()->create(['event_at' => now()->subDay()]);

        $this->actingAs(User::factory()->create())->postJson(route('recruitments.want', $past))->assertForbidden();
        $this->actingAs($past->user)->post(route('recruitments.close', $past))->assertForbidden();
    }

    public function test_closed_label_and_buttons_are_shown(): void
    {
        $pending = $this->wantedUser('pending');
        $url = route('recruitments.show', $this->recruitment);

        // 締め切る前：募集した本人には「募集を締め切る」が出る
        $this->actingAs($this->recruitment->user)->get($url)->assertSee('募集を締め切る');
        $this->actingAs($pending)->get($url)->assertDontSee('募集を締め切る');

        $this->close();

        // 一覧からは消えず、「締め切り」の印が付く
        $this->get(route('recruitments.index'))->assertSee('コラボカフェ')->assertSee('締め切り');

        // 詳細：ボタンの代わりに「締め切りました」。〇×の欄・承認ボタン・締め切るボタンは出ない
        auth()->logout();
        $this->get($url)->assertSee('この募集は締め切りました'); // ログインしていない人
        $this->actingAs($pending)->get($url)
            ->assertSee('この募集は締め切りました')
            ->assertDontSee('募集した人の返事を待っています')
            ->assertDontSee('行ける日に〇を付けてください');
        $this->actingAs($this->recruitment->user)->get($url)
            ->assertSee('この募集は締め切りました')
            ->assertDontSee('募集を締め切る')
            ->assertDontSee('承認</button>', false)
            ->assertDontSee('日程を決める');
    }

    public function test_approved_user_still_sees_selected_message_after_closing(): void
    {
        $approved = $this->wantedUser('approved');
        $this->close();

        $this->actingAs($approved)->get(route('recruitments.show', $this->recruitment))
            ->assertSee('一緒に行く人に選ばれました');
        $this->assertInstanceOf(CandidateDate::class, $this->recruitment->candidateDates()->first());
    }
}
