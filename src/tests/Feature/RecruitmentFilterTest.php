<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 募集の一覧の絞り込みのテスト（Issue #20）
 */
class RecruitmentFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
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

    /**
     * 候補の日時を決めて募集を作る（event_at は一番遅い候補。本物の募集と同じ形）
     *
     * @param  list<Carbon>  $dates
     * @param  array<string, mixed>  $attributes
     */
    private function recruitmentOn(array $dates, array $attributes = []): Recruitment
    {
        $recruitment = Recruitment::factory()->create([...$attributes, 'event_at' => max($dates)]);
        $recruitment->candidateDates()->delete();
        foreach ($dates as $date) {
            $recruitment->candidateDates()->create(['starts_at' => $date]);
        }

        return $recruitment;
    }

    public function test_filter_by_work_category_and_prefecture_with_keyword(): void
    {
        [$work, $otherWork] = Work::take(2)->get();
        [$category, $otherCategory] = Category::take(2)->get();
        [$prefecture, $otherPrefecture] = Prefecture::take(2)->get();
        $base = ['work_id' => $work->id, 'category_id' => $category->id, 'prefecture_id' => $prefecture->id];

        Recruitment::factory()->create([...$base, 'title' => 'ぴったりの募集']);
        Recruitment::factory()->create([...$base, 'title' => 'キーワードが違う募集']);
        Recruitment::factory()->create([...$base, 'work_id' => $otherWork->id, 'title' => '作品が違う募集']);
        Recruitment::factory()->create([...$base, 'category_id' => $otherCategory->id, 'title' => 'カテゴリが違う募集']);
        Recruitment::factory()->create([...$base, 'prefecture_id' => $otherPrefecture->id, 'title' => 'エリアが違う募集']);

        $this->get(route('recruitments.index', ['work' => $work->id, 'category' => $category->id, 'prefecture' => $prefecture->id]))
            ->assertSee('ぴったりの募集')
            ->assertSee('キーワードが違う募集')
            ->assertDontSee('作品が違う募集')
            ->assertDontSee('カテゴリが違う募集')
            ->assertDontSee('エリアが違う募集');

        // キーワードと組み合わせられる
        $this->get(route('recruitments.index', ['keyword' => 'ぴったり', 'work' => $work->id]))
            ->assertSee('ぴったりの募集')
            ->assertDontSee('キーワードが違う募集');
    }

    public function test_filter_by_period_uses_any_candidate_date_or_the_decided_date(): void
    {
        $inside = now()->addDays(10)->setTime(12, 0);
        $before = now()->addDays(3)->setTime(12, 0);
        $after = now()->addDays(20)->setTime(12, 0);

        $this->recruitmentOn([$before, $inside], ['title' => '候補の1つが期間内']);
        $this->recruitmentOn([$before, $after], ['title' => '候補がどれも期間外']);
        // 日程が決まった募集は、決まった日時だけで判断する（期間内の候補が残っていても出さない）
        $this->recruitmentOn([$inside, $after], ['title' => '期間外に決まった募集', 'date_decided_at' => now()])
            ->update(['event_at' => $after]);
        $this->recruitmentOn([$before, $inside], ['title' => '期間内に決まった募集', 'date_decided_at' => now()])
            ->update(['event_at' => $inside]);

        $period = ['from' => now()->addDays(8)->toDateString(), 'to' => now()->addDays(12)->toDateString()];

        $this->get(route('recruitments.index', $period))
            ->assertSee('候補の1つが期間内')
            ->assertSee('期間内に決まった募集')
            ->assertDontSee('候補がどれも期間外')
            ->assertDontSee('期間外に決まった募集');
    }

    public function test_period_can_have_only_from_or_only_to(): void
    {
        $this->recruitmentOn([now()->addDays(3)], ['title' => '近い募集']);
        $this->recruitmentOn([now()->addDays(20)], ['title' => '遠い募集']);
        $middle = now()->addDays(10)->toDateString();

        $this->get(route('recruitments.index', ['from' => $middle]))
            ->assertSee('遠い募集')
            ->assertDontSee('近い募集');

        $this->get(route('recruitments.index', ['to' => $middle]))
            ->assertSee('近い募集')
            ->assertDontSee('遠い募集');
    }

    public function test_filter_by_gender_of_the_owner(): void
    {
        foreach ([Gender::Female, Gender::Male, Gender::Other, Gender::NoAnswer] as $gender) {
            Recruitment::factory()->create([
                'user_id' => $this->userWith($gender, 25)->id,
                'title' => $gender->label().'さんの募集',
            ]);
        }

        // 「その他」「答えない」の人の募集は、性別を選んだときは出さない
        $this->get(route('recruitments.index', ['gender' => 'female']))
            ->assertSee('女性さんの募集')
            ->assertDontSee('男性さんの募集')
            ->assertDontSee('その他さんの募集')
            ->assertDontSee('答えないさんの募集');
    }

    public function test_filter_by_age_gap(): void
    {
        $me = $this->userWith(Gender::NoAnswer, 30);
        foreach ([26, 27, 33, 34] as $age) {
            Recruitment::factory()->create([
                'user_id' => $this->userWith(Gender::NoAnswer, $age)->id,
                'title' => "年齢{$age}の募集",
            ]);
        }

        // 3歳差まで：27歳・33歳は出る。26歳・34歳（4歳差）は出ない
        $this->actingAs($me)
            ->get(route('recruitments.index', ['age_gap' => 3]))
            ->assertSee('年齢27の募集')
            ->assertSee('年齢33の募集')
            ->assertDontSee('年齢26の募集')
            ->assertDontSee('年齢34の募集');
    }

    public function test_age_gap_is_ignored_for_unknown_values_and_guests(): void
    {
        $me = $this->userWith(Gender::NoAnswer, 30);
        Recruitment::factory()->create(['user_id' => $this->userWith(Gender::NoAnswer, 25)->id, 'title' => '5歳差の募集']);

        // ログインしていない人は、年の差を送っても無視する
        $this->get(route('recruitments.index', ['age_gap' => 3]))
            ->assertSee('5歳差の募集')
            ->assertDontSee('年の差'); // 欄も出さない

        // 1歳差などは選べない（相手の年齢が分かってしまうため）。送られても無視する
        $this->actingAs($me)
            ->get(route('recruitments.index', ['age_gap' => 1]))
            ->assertSee('5歳差の募集');

        $this->actingAs($me)
            ->get(route('recruitments.index', ['age_gap' => 5]))
            ->assertSee('5歳差の募集');
    }

    public function test_filter_by_same_oshi_and_matching_conditions(): void
    {
        $me = $this->userWith(Gender::Female, 25);
        Recruitment::factory()->create(['title' => '同担OKの募集', 'allow_same_oshi' => true]);
        Recruitment::factory()->create(['title' => '同担拒否の募集', 'allow_same_oshi' => false]);
        Recruitment::factory()->create(['title' => '女性向けの募集', 'target_gender' => Gender::Female, 'min_age' => 20, 'max_age' => 29]);
        Recruitment::factory()->create(['title' => '男性向けの募集', 'target_gender' => Gender::Male]);
        Recruitment::factory()->create(['title' => '年上向けの募集', 'min_age' => 30]);

        $this->get(route('recruitments.index', ['same_oshi' => 1]))
            ->assertSee('同担OKの募集')
            ->assertDontSee('同担拒否の募集');

        $this->actingAs($me)
            ->get(route('recruitments.index', ['matchable' => 1]))
            ->assertSee('女性向けの募集')
            ->assertDontSee('男性向けの募集')
            ->assertDontSee('年上向けの募集');
    }

    public function test_invalid_values_are_ignored(): void
    {
        Recruitment::factory()->create(['title' => 'ふつうの募集']);

        $this->get(route('recruitments.index', [
            'work' => 'abc',
            'category' => -1,
            'from' => 'あした',
            'to' => '2026-13-45',
            'gender' => 'no_answer',
        ]))
            ->assertOk()
            ->assertSee('ふつうの募集')
            ->assertDontSee('件の募集'); // 何も絞り込んでいない扱い
    }

    public function test_count_empty_message_and_pagination_keep_filters(): void
    {
        $work = Work::first();
        Recruitment::factory()->count(11)->create(['work_id' => $work->id]);

        $this->get(route('recruitments.index', ['work' => $work->id, 'same_oshi' => 1, 'from' => now()->toDateString()]))
            ->assertSee('絞り込み（3）');

        $this->get(route('recruitments.index', ['work' => $work->id]))
            ->assertSee('11件の募集')
            ->assertSee('work='.$work->id.'&amp;page=2', false); // 2ページ目にも絞り込みを引き継ぐ

        $this->get(route('recruitments.index', ['work' => Work::where('id', '!=', $work->id)->value('id')]))
            ->assertSee('0件の募集')
            ->assertSee('条件に合う募集はありません。');
    }
}
