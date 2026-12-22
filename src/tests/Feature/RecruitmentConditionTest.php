<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\WantStatus;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 募集の条件（性別・年齢）のテスト（Issue #37）
 */
class RecruitmentConditionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    /**
     * 作成・更新で送る正しい入力
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'コラボカフェに一緒に行きませんか',
            'work_id' => Work::first()->id,
            'allow_same_oshi' => '1',
            'category_id' => Category::first()->id,
            'candidate_dates' => [now()->addDays(3)->format('Y-m-d\TH:i')],
            'prefecture_id' => Prefecture::first()->id,
            'capacity' => 2,
        ], $overrides);
    }

    /**
     * 性別と年齢を決めてユーザーを作る（年齢は今日の時点でちょうどその歳）
     */
    private function userWith(Gender $gender, int $age): User
    {
        return User::factory()->create([
            'gender' => $gender,
            'birthday' => now()->subYears($age)->toDateString(),
        ]);
    }

    // ---------- 作成・編集 ----------

    public function test_user_can_create_recruitment_with_or_without_conditions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('recruitments.store'), $this->validData([
            'title' => '条件あり',
            'target_gender' => 'female',
            'min_age' => 20,
            'max_age' => 29,
        ]))->assertSessionHasNoErrors();

        // 空で送ったら「指定なし」（NULL）になる
        $this->actingAs($user)->post(route('recruitments.store'), $this->validData([
            'title' => '条件なし',
            'target_gender' => '',
            'min_age' => '',
            'max_age' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('recruitments', ['title' => '条件あり', 'target_gender' => 'female', 'min_age' => 20, 'max_age' => 29]);
        $this->assertDatabaseHas('recruitments', ['title' => '条件なし', 'target_gender' => null, 'min_age' => null, 'max_age' => null]);
    }

    public function test_conditions_are_validated(): void
    {
        $user = User::factory()->create();

        // [送る値, エラーになる項目]
        $invalid = [
            [['target_gender' => 'other'], 'target_gender'],     // 「その他」は条件にできない
            [['target_gender' => 'no_answer'], 'target_gender'], // 「答えない」も条件にできない
            [['min_age' => 17], 'min_age'],                      // 登録できない年齢
            [['max_age' => 100], 'max_age'],
            [['min_age' => 30, 'max_age' => 20], 'max_age'],     // 上限が下限より小さい
        ];

        foreach ($invalid as [$data, $field]) {
            $this->actingAs($user)
                ->post(route('recruitments.store'), $this->validData($data))
                ->assertSessionHasErrors($field);
        }

        // 上限だけ・下限と上限が同じは OK
        $this->actingAs($user)
            ->post(route('recruitments.store'), $this->validData(['max_age' => 25]))
            ->assertSessionHasNoErrors();
        $this->actingAs($user)
            ->post(route('recruitments.store'), $this->validData(['min_age' => 25, 'max_age' => 25]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('recruitments', 2);
    }

    public function test_changing_conditions_keeps_people_who_already_pressed(): void
    {
        $recruitment = Recruitment::factory()->create();
        $man = $this->userWith(Gender::Male, 25);
        $recruitment->wantedUsers()->attach($man->id, ['status' => WantStatus::Approved->value]);

        $this->actingAs($recruitment->user)
            ->put(route('recruitments.update', $recruitment), $this->validData(['target_gender' => 'female']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Gender::Female, $recruitment->fresh()->target_gender);
        // 条件に合わなくなっても、「行きたい！」と承認は消えない
        $this->assertDatabaseHas('recruitment_user', [
            'recruitment_id' => $recruitment->id,
            'user_id' => $man->id,
            'status' => WantStatus::Approved->value,
        ]);
    }

    // ---------- 「行きたい！」を押せるか ----------

    public function test_only_users_of_the_target_gender_can_press_want(): void
    {
        $recruitment = Recruitment::factory()->create(['target_gender' => Gender::Female]);

        $this->actingAs($this->userWith(Gender::Female, 25))
            ->postJson(route('recruitments.want', $recruitment))
            ->assertOk();

        // 違う性別・「その他」・「答えない」の人は押せない
        foreach ([Gender::Male, Gender::Other, Gender::NoAnswer] as $gender) {
            $this->actingAs($this->userWith($gender, 25))
                ->postJson(route('recruitments.want', $recruitment))
                ->assertForbidden();
        }

        $this->assertSame(1, $recruitment->wantedUsers()->count());
    }

    public function test_only_users_in_the_age_range_can_press_want(): void
    {
        $recruitment = Recruitment::factory()->create(['min_age' => 20, 'max_age' => 29]);

        // 範囲の端（20歳・29歳）は押せる
        foreach ([20, 29] as $age) {
            $this->actingAs($this->userWith(Gender::NoAnswer, $age))
                ->postJson(route('recruitments.want', $recruitment))
                ->assertOk();
        }

        // 範囲の外（19歳・30歳）は押せない
        foreach ([19, 30] as $age) {
            $this->actingAs($this->userWith(Gender::NoAnswer, $age))
                ->postJson(route('recruitments.want', $recruitment))
                ->assertForbidden();
        }

        $this->assertSame(2, $recruitment->wantedUsers()->count());
    }

    public function test_user_who_no_longer_matches_can_cancel_but_not_press_again(): void
    {
        $recruitment = Recruitment::factory()->create();
        $man = $this->userWith(Gender::Male, 25);

        $this->actingAs($man)->postJson(route('recruitments.want', $recruitment))->assertOk();

        // 押したあとで、条件が「女性のみ」に変わった
        $recruitment->update(['target_gender' => Gender::Female]);

        // 取り消しはできる
        $this->actingAs($man)
            ->postJson(route('recruitments.want', $recruitment))
            ->assertOk()
            ->assertJson(['wanted' => false]);

        // 取り消したあとは、もう押せない
        $this->actingAs($man)
            ->postJson(route('recruitments.want', $recruitment))
            ->assertForbidden();

        $this->assertSame(0, $recruitment->wantedUsers()->count());
    }

    // ---------- 表示 ----------

    public function test_condition_labels_are_shown_on_index_and_show(): void
    {
        $withConditions = Recruitment::factory()->create([
            'title' => '条件あり',
            'target_gender' => Gender::Female,
            'min_age' => 20,
            'max_age' => 29,
        ]);
        $minOnly = Recruitment::factory()->create(['title' => '下限だけ', 'min_age' => 25]);
        $noConditions = Recruitment::factory()->create(['title' => '条件なし']);

        $this->get(route('recruitments.index'))
            ->assertOk()
            ->assertSee('女性のみ')
            ->assertSee('20〜29歳')
            ->assertSee('25歳以上');

        $this->get(route('recruitments.show', $withConditions))
            ->assertSee('女性のみ・20〜29歳');
        $this->get(route('recruitments.show', $minOnly))
            ->assertSee('25歳以上');
        // 推しキャラにも「指定なし」が出ることがあるので、「募集人数」より後ろの「条件」の行で確かめる
        $this->get(route('recruitments.show', $noConditions))
            ->assertSeeInOrder(['募集人数', '条件', '指定なし']);
    }

    public function test_users_who_do_not_match_see_the_message_instead_of_the_button(): void
    {
        $recruitment = Recruitment::factory()->create(['target_gender' => Gender::Female]);

        // ログインしていない人には出さない（ログインのボタンを出す）
        $this->get(route('recruitments.show', $recruitment))
            ->assertDontSee('この募集の条件に合いません')
            ->assertSee('ログインして「行きたい！」を押す');

        $this->actingAs($this->userWith(Gender::Male, 25))
            ->get(route('recruitments.show', $recruitment))
            ->assertSee('この募集の条件に合いません')
            ->assertDontSee("'♡ 行きたい！'", false); // 押せるボタンは出ない

        $this->actingAs($this->userWith(Gender::Female, 25))
            ->get(route('recruitments.show', $recruitment))
            ->assertDontSee('この募集の条件に合いません');
    }
}
