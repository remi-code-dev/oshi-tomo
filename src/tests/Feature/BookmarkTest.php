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
 * 行きたいかも（気になる募集の保存）のテスト（Issue #38）
 */
class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
    }

    public function test_user_can_bookmark_and_unbookmark_without_notifying_the_owner(): void
    {
        $user = User::factory()->create();
        $recruitment = Recruitment::factory()->create();

        $this->actingAs($user)
            ->postJson(route('recruitments.bookmark', $recruitment))
            ->assertOk()
            ->assertJson(['bookmarked' => true]);
        $this->assertDatabaseHas('bookmarks', ['user_id' => $user->id, 'recruitment_id' => $recruitment->id]);

        // 募集した人には知らせない
        $this->assertSame(0, $recruitment->user->notifications()->count());

        // もう一度押すと取り消せる
        $this->actingAs($user)
            ->postJson(route('recruitments.bookmark', $recruitment))
            ->assertOk()
            ->assertJson(['bookmarked' => false]);
        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_guest_and_owner_cannot_bookmark(): void
    {
        $recruitment = Recruitment::factory()->create();

        // ログインしていない人（actingAs は残るので、先に確かめる）
        $this->postJson(route('recruitments.bookmark', $recruitment))->assertUnauthorized();
        $this->get(route('bookmarks.index'))->assertRedirect(route('login'));

        // 自分の募集は保存できない
        $this->actingAs($recruitment->user)
            ->postJson(route('recruitments.bookmark', $recruitment))
            ->assertForbidden();

        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_closed_recruitment_can_be_bookmarked_and_unbookmarked(): void
    {
        $user = User::factory()->create();
        $recruitment = Recruitment::factory()->create(['closed_at' => now()]);

        $this->actingAs($user)->postJson(route('recruitments.bookmark', $recruitment))->assertJson(['bookmarked' => true]);
        $this->actingAs($user)->postJson(route('recruitments.bookmark', $recruitment))->assertJson(['bookmarked' => false]);
    }

    public function test_index_shows_only_my_bookmarks_newest_first(): void
    {
        $user = User::factory()->create();
        $older = Recruitment::factory()->create(['title' => '先に保存した募集']);
        $newer = Recruitment::factory()->create(['title' => 'あとで保存した募集']);
        $others = Recruitment::factory()->create(['title' => 'ほかの人が保存した募集']);

        $user->bookmarkedRecruitments()->attach($older->id, ['created_at' => now()->subHour(), 'updated_at' => now()->subHour()]);
        $user->bookmarkedRecruitments()->attach($newer->id);
        User::factory()->create()->bookmarkedRecruitments()->attach($others->id);

        $this->actingAs($user)
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSeeInOrder(['あとで保存した募集', '先に保存した募集'])
            ->assertDontSee('ほかの人が保存した募集');
    }

    public function test_index_hides_recruitments_of_blocked_users(): void
    {
        $user = User::factory()->create();
        $blockedOwner = User::factory()->create();
        $recruitment = Recruitment::factory()->create(['user_id' => $blockedOwner->id, 'title' => 'ブロックした人の募集']);
        $user->bookmarkedRecruitments()->attach($recruitment->id);

        $user->block($blockedOwner);

        $this->actingAs($user)
            ->get(route('bookmarks.index'))
            ->assertDontSee('ブロックした人の募集')
            ->assertSee('まだ保存した募集はありません');
    }

    public function test_bookmark_button_on_detail_page(): void
    {
        $user = User::factory()->create();
        $recruitment = Recruitment::factory()->create();

        // ログインしていない人・自分の募集には出さない
        $this->get(route('recruitments.show', $recruitment))->assertDontSee('☆ 行きたいかも');
        $this->actingAs($recruitment->user)
            ->get(route('recruitments.show', $recruitment))
            ->assertDontSee('☆ 行きたいかも');

        $this->actingAs($user)
            ->get(route('recruitments.show', $recruitment))
            ->assertSee('☆ 行きたいかも</span>', false);

        $user->bookmarkedRecruitments()->attach($recruitment->id);

        $this->actingAs($user)
            ->get(route('recruitments.show', $recruitment))
            ->assertSee('★ 保存済み（行きたいかも）</span>', false);
    }
}
