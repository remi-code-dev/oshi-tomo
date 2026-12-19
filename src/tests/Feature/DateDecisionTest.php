<?php

namespace Tests\Feature;

use App\Models\CandidateDate;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use App\Notifications\DateDecided;
use App\Notifications\RecruitmentClosed;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 日程を決めるテスト（Issue #33）
 */
class DateDecisionTest extends TestCase
{
    use RefreshDatabase;

    private Recruitment $recruitment;

    private CandidateDate $early;

    private CandidateDate $late;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        // 候補が2つある募集（5日後と10日後）
        $this->recruitment = Recruitment::factory()->create(['title' => 'コラボカフェ', 'event_at' => now()->addDays(10)]);
        $this->late = $this->recruitment->candidateDates()->sole();
        $this->early = $this->recruitment->candidateDates()->create(['starts_at' => now()->addDays(5)]);
    }

    /**
     * 「行きたい！」を押して、候補に 〇× を付けた人を作る
     *
     * @param  array<int, bool>  $answers  [候補の ID => 〇なら true]
     */
    private function member(string $status, array $answers): User
    {
        $user = User::factory()->create();
        $this->recruitment->wantedUsers()->attach($user, ['status' => $status]);
        foreach ($answers as $candidateDateId => $isAvailable) {
            CandidateDate::find($candidateDateId)->answeredUsers()->attach($user, ['is_available' => $isAvailable]);
        }

        return $user;
    }

    private function decide(CandidateDate $candidateDate, ?User $user = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user ?? $this->recruitment->user)
            ->post(route('recruitments.date.decide', $this->recruitment), ['candidate_date_id' => $candidateDate->id]);
    }

    public function test_owner_can_decide_a_date_when_all_approved_users_are_available(): void
    {
        $a = $this->member('approved', [$this->early->id => true, $this->late->id => false]);
        $b = $this->member('approved', [$this->early->id => true]);
        $pending = $this->member('pending', [$this->early->id => false]); // 返事待ちの人の × は関係ない

        $this->decide($this->early)
            ->assertRedirect(route('recruitments.show', $this->recruitment))
            ->assertSessionHasNoErrors();

        $recruitment = $this->recruitment->fresh();
        $this->assertNotNull($recruitment->date_decided_at);
        $this->assertSame($this->early->starts_at->toDateTimeString(), $recruitment->event_at->toDateTimeString());

        // 承認した人には「日程が決まった」、返事待ちの人には「締め切られた」が届く（#34）
        $this->assertSame(DateDecided::class, $a->notifications()->sole()->type);
        $this->assertSame(1, $b->notifications()->count());
        $this->assertSame(RecruitmentClosed::class, $pending->notifications()->sole()->type);

        // 通知の一覧に、決まった日時が出る
        $this->actingAs($a)->get(route('notifications.index'))
            ->assertSee('「コラボカフェ」の日程が '.$this->early->starts_at->isoFormat('M/D(ddd) HH:mm').' に決まりました');
    }

    public function test_cannot_decide_unless_all_approved_users_are_available(): void
    {
        // 承認した人がいない
        $this->decide($this->early)->assertSessionHasErrors('candidate_date_id');

        // 1人が × ・もう1人が答えていない
        $this->member('approved', [$this->early->id => true, $this->late->id => false]);
        $this->member('approved', [$this->early->id => true]);
        $this->decide($this->late)->assertSessionHasErrors('candidate_date_id');

        $this->assertNull($this->recruitment->fresh()->date_decided_at);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_only_owner_can_decide_once(): void
    {
        $member = $this->member('approved', [$this->early->id => true, $this->late->id => true]);

        // ログインしていない人はログイン画面へ、募集した本人以外は 403
        $this->post(route('recruitments.date.decide', $this->recruitment), ['candidate_date_id' => $this->early->id])
            ->assertRedirect(route('login'));
        $this->decide($this->early, $member)->assertForbidden();

        // ほかの募集の候補は 404
        $otherDate = Recruitment::factory()->create()->candidateDates()->sole();
        $this->decide($otherDate)->assertNotFound();

        // 1回決めたら、もう決められない
        $this->decide($this->early)->assertSessionHasNoErrors();
        $this->decide($this->late)->assertSessionHasErrors('candidate_date_id');
        $this->assertSame($this->early->starts_at->toDateTimeString(), $this->recruitment->fresh()->event_at->toDateTimeString());
        $this->assertSame(1, $member->notifications()->count());
    }

    public function test_decided_date_is_shown_and_cannot_be_edited(): void
    {
        $member = $this->member('approved', [$this->early->id => true]);
        $this->decide($this->early);
        $decided = $this->early->starts_at->isoFormat('M/D(ddd) HH:mm');

        // 詳細：決まった日時だけが出て、〇×の欄・決めるボタンは出ない
        $this->actingAs($member)->get(route('recruitments.show', $this->recruitment))
            ->assertSee('決定')
            ->assertDontSee($this->late->starts_at->isoFormat('M/D(ddd) HH:mm'))
            ->assertDontSee('行ける日に〇を付けてください');
        $this->actingAs($this->recruitment->user)->get(route('recruitments.show', $this->recruitment))
            ->assertDontSee('この日に決める');

        // カード：決まった日時に「（決定）」が付く
        $this->get(route('recruitments.index'))->assertSee($decided.'（決定）');

        // 編集：日時は変えられない（候補の日時を送っても無視される）
        $this->actingAs($this->recruitment->user)->get(route('recruitments.edit', $this->recruitment))
            ->assertSee('日程が決まったので、日時は変えられません');
        $this->actingAs($this->recruitment->user)->put(route('recruitments.update', $this->recruitment), [
            'title' => '新しいタイトル',
            'work_id' => Work::first()->id,
            'allow_same_oshi' => '1',
            'category_id' => Category::first()->id,
            'prefecture_id' => Prefecture::first()->id,
            'capacity' => 2,
            'candidate_dates' => [now()->addDays(30)->format('Y-m-d\TH:i')],
        ])->assertSessionHasNoErrors();

        $recruitment = $this->recruitment->fresh();
        $this->assertSame('新しいタイトル', $recruitment->title);
        $this->assertSame($this->early->starts_at->toDateTimeString(), $recruitment->event_at->toDateTimeString());
        $this->assertSame(2, $recruitment->candidateDates()->count());
    }

    public function test_decide_button_is_shown_only_for_dates_everyone_can_attend(): void
    {
        $this->member('approved', [$this->early->id => true, $this->late->id => false]);

        $this->actingAs($this->recruitment->user)->get(route('recruitments.show', $this->recruitment))
            ->assertSee('承認した人の〇 1/1人')
            ->assertSee('承認した人の〇 0/1人')
            ->assertSee('name="candidate_date_id" value="'.$this->early->id.'"', false)
            ->assertDontSee('name="candidate_date_id" value="'.$this->late->id.'"', false);
    }
}
