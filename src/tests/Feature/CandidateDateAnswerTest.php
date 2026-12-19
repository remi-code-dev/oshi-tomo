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
 * 候補の日時への 〇× のテスト（Issue #33）
 */
class CandidateDateAnswerTest extends TestCase
{
    use RefreshDatabase;

    private Recruitment $recruitment;

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        // 候補が2つある募集（Factory で1つ、ここでもう1つ）
        $this->recruitment = Recruitment::factory()->create(['event_at' => now()->addDays(10)]);
        $this->recruitment->candidateDates()->create(['starts_at' => now()->addDays(5)]);
    }

    /**
     * @return array{0: int, 1: int} 早い順の候補の ID
     */
    private function candidateIds(): array
    {
        /** @var array{0: int, 1: int} $ids */
        $ids = $this->recruitment->candidateDates()->pluck('id')->all();

        return $ids;
    }

    private function wantedUser(string $status = 'pending'): User
    {
        $user = User::factory()->create();
        $this->recruitment->wantedUsers()->attach($user, ['status' => $status]);

        return $user;
    }

    public function test_wanted_user_can_answer_and_change(): void
    {
        [$first, $second] = $this->candidateIds();
        $user = $this->wantedUser();
        $url = route('recruitments.answers.update', $this->recruitment);

        // 1つ目だけ 〇 を付ける（2つ目は答えない）
        $this->actingAs($user)->put($url, ['answers' => [$first => '1']])
            ->assertRedirect(route('recruitments.show', $this->recruitment))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('candidate_date_user', ['candidate_date_id' => $first, 'user_id' => $user->id, 'is_available' => true]);
        $this->assertDatabaseMissing('candidate_date_user', ['candidate_date_id' => $second]);

        // 1つ目を × に変えて、2つ目に 〇 を付ける
        $this->actingAs($user)->put($url, ['answers' => [$first => '0', $second => '1']]);
        $this->assertDatabaseHas('candidate_date_user', ['candidate_date_id' => $first, 'user_id' => $user->id, 'is_available' => false]);
        $this->assertDatabaseHas('candidate_date_user', ['candidate_date_id' => $second, 'user_id' => $user->id, 'is_available' => true]);
        $this->assertDatabaseCount('candidate_date_user', 2);
    }

    public function test_only_wanted_and_not_declined_users_can_answer(): void
    {
        [$first] = $this->candidateIds();
        $url = route('recruitments.answers.update', $this->recruitment);
        $data = ['answers' => [$first => '1']];

        // ログインしていない人は、ログイン画面へ
        $this->put($url, $data)->assertRedirect(route('login'));

        // 押していない人・募集した本人・見送りになった人は 403
        $this->actingAs(User::factory()->create())->put($url, $data)->assertForbidden();
        $this->actingAs($this->recruitment->user)->put($url, $data)->assertForbidden();
        $this->actingAs($this->wantedUser('declined'))->put($url, $data)->assertForbidden();

        // 承認された人は答えられる
        $this->actingAs($this->wantedUser('approved'))->put($url, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('candidate_date_user', 1);
    }

    public function test_cannot_answer_after_date_is_decided(): void
    {
        [$first] = $this->candidateIds();
        $user = $this->wantedUser('approved');
        $this->recruitment->forceFill(['date_decided_at' => now()])->save();

        $this->actingAs($user)
            ->put(route('recruitments.answers.update', $this->recruitment), ['answers' => [$first => '1']])
            ->assertForbidden();
    }

    public function test_cannot_answer_other_recruitments_dates_or_invalid_values(): void
    {
        [$first] = $this->candidateIds();
        $otherDate = Recruitment::factory()->create()->candidateDates()->sole();
        $user = $this->wantedUser();
        $url = route('recruitments.answers.update', $this->recruitment);

        $this->actingAs($user)->put($url, ['answers' => [$otherDate->id => '1']])->assertSessionHasErrors('answers');
        $this->actingAs($user)->put($url, ['answers' => [$first => 'maybe']])->assertSessionHasErrors('answers.'.$first);
        $this->actingAs($user)->put($url, [])->assertSessionHasErrors('answers');

        $this->assertDatabaseCount('candidate_date_user', 0);
    }

    public function test_answers_are_deleted_when_want_is_cancelled(): void
    {
        [$first, $second] = $this->candidateIds();
        $user = $this->wantedUser();
        $other = $this->wantedUser();
        $this->actingAs($user)->put(route('recruitments.answers.update', $this->recruitment), ['answers' => [$first => '1', $second => '0']]);
        $this->actingAs($other)->put(route('recruitments.answers.update', $this->recruitment), ['answers' => [$first => '1']]);

        // 「行きたい！」を取り消す → 自分の 〇× だけ消える
        $this->actingAs($user)->postJson(route('recruitments.want', $this->recruitment))->assertJson(['wanted' => false]);

        $this->assertDatabaseMissing('candidate_date_user', ['user_id' => $user->id]);
        $this->assertDatabaseHas('candidate_date_user', ['user_id' => $other->id]);
    }

    public function test_answer_form_is_shown_with_previous_answers(): void
    {
        [$first] = $this->candidateIds();
        $user = $this->wantedUser();
        $this->actingAs($user)->put(route('recruitments.answers.update', $this->recruitment), ['answers' => [$first => '1']]);

        $this->actingAs($user)->get(route('recruitments.show', $this->recruitment))
            ->assertSee('行ける日に〇を付けてください')
            ->assertSee('name="answers['.$first.']" value="1" checked', false) // 前に付けた 〇 が選ばれている
            ->assertDontSee('name="answers['.$first.']" value="0" checked', false);

        // 見送りになった人には出さない
        $this->actingAs($this->wantedUser('declined'))->get(route('recruitments.show', $this->recruitment))
            ->assertDontSee('行ける日に〇を付けてください');
    }

    public function test_only_owner_sees_everyones_answers(): void
    {
        [$first, $second] = $this->candidateIds();
        $sakura = User::factory()->create(['name' => 'さくら']);
        $this->recruitment->wantedUsers()->attach($sakura);
        $this->actingAs($sakura)->put(route('recruitments.answers.update', $this->recruitment), ['answers' => [$first => '1', $second => '0']]);
        $this->wantedUser(); // まだ答えていない人
        [$firstDate, $secondDate] = $this->recruitment->candidateDates()->get()->all();

        // 募集した本人には、〇 の人数と、一人ひとりの 〇× が見える
        $this->actingAs($this->recruitment->user)->get(route('recruitments.show', $this->recruitment))
            ->assertSee($firstDate->starts_at->isoFormat('M/D').' 〇1人')
            ->assertSee($secondDate->starts_at->isoFormat('M/D').' 〇0人')
            ->assertSee($firstDate->starts_at->isoFormat('M/D').'〇')
            ->assertSee($secondDate->starts_at->isoFormat('M/D').'×')
            ->assertSee('まだ答えていません');

        // ほかの「行きたい！」を押した人には、ほかの人の 〇× は見えない
        $this->actingAs($this->wantedUser())->get(route('recruitments.show', $this->recruitment))
            ->assertDontSee('さくら')
            ->assertDontSee('〇1人');
    }
}
