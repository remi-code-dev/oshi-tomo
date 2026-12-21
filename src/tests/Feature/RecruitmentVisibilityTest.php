<?php

namespace Tests\Feature;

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
 * 募集の公開範囲（友達だけ）のテスト（Issue #15）
 */
class RecruitmentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Recruitment $recruitment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $this->owner = User::factory()->create();
        $this->recruitment = Recruitment::factory()->create([
            'user_id' => $this->owner->id,
            'title' => '友達だけの募集',
            'friends_only' => true,
        ]);
    }

    /**
     * 募集した人と友達（お互いにフォロー）のユーザーを作る
     */
    private function friend(): User
    {
        $friend = User::factory()->create();
        $friend->following()->attach($this->owner->id);
        $this->owner->following()->attach($friend->id);

        return $friend;
    }

    public function test_friends_only_can_be_chosen_and_defaults_to_everyone(): void
    {
        $data = [
            'title' => '公開範囲のテスト',
            'work_id' => Work::first()->id,
            'allow_same_oshi' => '1',
            'category_id' => Category::first()->id,
            'candidate_dates' => [now()->addDays(3)->format('Y-m-d\TH:i')],
            'prefecture_id' => Prefecture::first()->id,
            'capacity' => 2,
        ];

        $this->actingAs($this->owner)->post(route('recruitments.store'), [...$data, 'friends_only' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('recruitments.store'), [...$data, 'title' => '送らない'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('recruitments', ['title' => '公開範囲のテスト', 'friends_only' => true]);
        $this->assertDatabaseHas('recruitments', ['title' => '送らない', 'friends_only' => false]);
    }

    public function test_owner_and_friends_can_see_it(): void
    {
        foreach ([$this->owner, $this->friend()] as $user) {
            $this->actingAs($user)->get(route('recruitments.index'))->assertSee('友達だけの募集');
            $this->actingAs($user)->get(route('users.show', $this->owner))->assertSee('友達だけの募集');
            $this->actingAs($user)->get(route('recruitments.show', $this->recruitment))
                ->assertOk()
                ->assertSee('👥 友達だけ');
        }
    }

    public function test_others_cannot_see_it(): void
    {
        // ログインしていない人（actingAs は残るので、先に確かめる）
        $this->get(route('recruitments.index'))->assertDontSee('友達だけの募集');
        $this->get(route('users.show', $this->owner))->assertDontSee('友達だけの募集');
        $this->get(route('recruitments.show', $this->recruitment))->assertNotFound();

        $stranger = User::factory()->create();
        $oneWay = User::factory()->create(); // 自分だけフォローしている（友達ではない）
        $oneWay->following()->attach($this->owner->id);

        foreach ([$stranger, $oneWay] as $user) {
            $this->actingAs($user)->get(route('recruitments.index'))->assertDontSee('友達だけの募集');
            $this->actingAs($user)->get(route('users.show', $this->owner))->assertDontSee('友達だけの募集');
            $this->actingAs($user)->get(route('recruitments.show', $this->recruitment))->assertNotFound();
        }
    }

    public function test_others_cannot_press_want_or_bookmark(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->postJson(route('recruitments.want', $this->recruitment))->assertForbidden();
        $this->actingAs($stranger)->postJson(route('recruitments.bookmark', $this->recruitment))->assertForbidden();

        $this->assertSame(0, $this->recruitment->wantedUsers()->count());
        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_user_who_pressed_want_can_still_see_and_cancel_after_unfriending(): void
    {
        $friend = $this->friend();
        $this->actingAs($friend)->postJson(route('recruitments.want', $this->recruitment))->assertOk();

        // 友達でなくなった
        $friend->following()->detach($this->owner->id);

        $this->actingAs($friend)->get(route('recruitments.show', $this->recruitment))->assertOk();
        $this->actingAs($friend)->get(route('recruitments.index'))->assertSee('友達だけの募集');

        $this->actingAs($friend)
            ->postJson(route('recruitments.want', $this->recruitment))
            ->assertOk()
            ->assertJson(['wanted' => false]);

        // 取り消したあとは、もう見られない
        $this->actingAs($friend)->get(route('recruitments.show', $this->recruitment))->assertNotFound();
    }

    public function test_bookmark_disappears_after_unfriending(): void
    {
        $friend = $this->friend();
        $friend->bookmarkedRecruitments()->attach($this->recruitment->id);

        $this->actingAs($friend)->get(route('bookmarks.index'))->assertSee('友達だけの募集');

        $this->owner->following()->detach($friend->id);

        $this->actingAs($friend)->get(route('bookmarks.index'))->assertDontSee('友達だけの募集');
    }
}
