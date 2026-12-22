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
 * プロフィールの「募集している日」カレンダーのテスト（Issue #43）
 */
class ProfileCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    /**
     * カレンダーに出る日付（'2027-01-05' のような文字列）の一覧
     *
     * @return list<string>
     */
    private function calendarDays(?User $viewer, User $owner): array
    {
        $request = $viewer ? $this->actingAs($viewer) : $this;
        $dates = $request->get(route('users.show', $owner))->assertOk()->viewData('calendarDates');

        return array_keys($dates);
    }

    public function test_future_candidate_dates_of_open_recruitments_are_shown_with_link(): void
    {
        $eventAt = now()->addDays(10)->setTime(19, 0);
        $recruitment = Recruitment::factory()->create(['event_at' => $eventAt]); // 候補の日時を1つ（event_at と同じ）作る
        $recruitment->candidateDates()->create(['starts_at' => now()->addDays(5)->setTime(13, 30)]);
        $recruitment->candidateDates()->create(['starts_at' => now()->subDay()]); // 過ぎた候補は出さない

        $dates = $this->get(route('users.show', $recruitment->user))
            ->assertOk()
            ->assertSee('募集している日')
            ->viewData('calendarDates');

        $this->assertSame([now()->addDays(5)->toDateString(), $eventAt->toDateString()], array_keys($dates));
        $this->assertSame([
            'time' => '19:00',
            'title' => $recruitment->title,
            'url' => route('recruitments.show', $recruitment),
        ], $dates[$eventAt->toDateString()][0]);
    }

    public function test_closed_and_past_recruitments_are_not_shown(): void
    {
        $owner = User::factory()->create();
        Recruitment::factory()->for($owner)->create(['closed_at' => now()]);
        Recruitment::factory()->for($owner)->create(['event_at' => now()->subDay()]);

        $this->get(route('users.show', $owner))
            ->assertOk()
            ->assertSee('募集している日はありません');
        $this->assertSame([], $this->calendarDays(null, $owner));
    }

    public function test_only_the_decided_date_is_shown_after_the_date_is_decided(): void
    {
        $eventAt = now()->addDays(10)->setTime(19, 0);
        $recruitment = Recruitment::factory()->create(['event_at' => $eventAt, 'date_decided_at' => now()]);
        $recruitment->candidateDates()->create(['starts_at' => now()->addDays(5)]); // 選ばれなかった候補は出さない

        $this->assertSame([$eventAt->toDateString()], $this->calendarDays(null, $recruitment->user));
    }

    public function test_hidden_recruitments_are_not_shown(): void
    {
        // 友達だけの募集は、友達ではない人には出さない（Issue #15）。actingAs は続くので、ログインしていない人を先に確かめる
        $friendsOnly = Recruitment::factory()->create(['friends_only' => true]);
        $this->assertSame([], $this->calendarDays(null, $friendsOnly->user));
        $this->assertSame([], $this->calendarDays(User::factory()->create(), $friendsOnly->user));

        // ブロック関係があれば、何も出さない（Issue #16）
        $recruitment = Recruitment::factory()->create();
        $blocked = User::factory()->create();
        $recruitment->user->block($blocked);
        $this->assertSame([], $this->calendarDays($blocked, $recruitment->user));
        $this->assertCount(1, $this->calendarDays(User::factory()->create(), $recruitment->user)); // ほかの人には出る
    }
}
