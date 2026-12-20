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
 * 会う前の注意のテスト（Issue #36）
 */
class SafetyNoticeTest extends TestCase
{
    use RefreshDatabase;

    private const NOTICE = '人の多い、公共の場所で会いましょう';

    private const LEAVE = '不安なときは、参加をやめても大丈夫です';

    private Recruitment $recruitment;

    private User $approved;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $this->recruitment = Recruitment::factory()->create(['event_at' => now()->addDays(5)]);
        $this->approved = User::factory()->create();
        $this->recruitment->wantedUsers()->attach($this->approved, ['status' => 'approved']);
    }

    private function decideDate(): void
    {
        $this->recruitment->forceFill(['date_decided_at' => now(), 'closed_at' => now()])->save();
    }

    /**
     * 募集の詳細と、メッセージの部屋
     *
     * @return list<string>
     */
    private function pages(): array
    {
        return [
            route('recruitments.show', $this->recruitment),
            route('recruitments.messages.show', $this->recruitment),
        ];
    }

    public function test_notice_is_shown_to_members_after_date_is_decided(): void
    {
        $this->decideDate();

        foreach ($this->pages() as $page) {
            $this->actingAs($this->approved)->get($page)->assertOk()->assertSee(self::NOTICE)->assertSee(self::LEAVE);
            // 募集した人には「参加をやめる」ボタンがないので、その行は出さない
            $this->actingAs($this->recruitment->user)->get($page)->assertOk()->assertSee(self::NOTICE)->assertDontSee(self::LEAVE);
        }
    }

    public function test_notice_is_not_shown_before_decision_or_after_the_event(): void
    {
        $this->actingAs($this->approved);

        foreach ($this->pages() as $page) {
            $this->get($page)->assertOk()->assertDontSee(self::NOTICE);
        }

        $this->decideDate();
        $this->travelTo($this->recruitment->event_at->addMinute());

        foreach ($this->pages() as $page) {
            $this->get($page)->assertOk()->assertDontSee(self::NOTICE);
        }
    }

    public function test_notice_is_not_shown_to_others(): void
    {
        $this->decideDate();
        $show = route('recruitments.show', $this->recruitment);
        $pending = User::factory()->create();
        $this->recruitment->wantedUsers()->attach($pending, ['status' => 'pending']);

        $this->get($show)->assertOk()->assertDontSee(self::NOTICE); // ログインしていない人
        $this->actingAs($pending)->get($show)->assertOk()->assertDontSee(self::NOTICE);
        $this->actingAs(User::factory()->create())->get($show)->assertOk()->assertDontSee(self::NOTICE);
    }
}
