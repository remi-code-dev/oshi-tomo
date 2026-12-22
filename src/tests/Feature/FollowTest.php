<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\UserFollowed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * フォローのテスト（Issue #15）
 */
class FollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_follow_and_unfollow_and_is_notified_every_time(): void
    {
        $me = User::factory()->create(['name' => 'フォローする人']);
        $other = User::factory()->create();

        $this->actingAs($me)
            ->postJson(route('users.follow', $other))
            ->assertOk()
            ->assertJson(['following' => true, 'relation' => 'following']);
        $this->assertDatabaseHas('follows', ['follower_id' => $me->id, 'followed_id' => $other->id]);

        // もう一度押すと外せる。外しても通知は消えない
        $this->actingAs($me)
            ->postJson(route('users.follow', $other))
            ->assertJson(['following' => false, 'relation' => 'none']);
        $this->assertDatabaseCount('follows', 0);
        $this->assertSame(1, $other->notifications()->count());

        // フォローし直すと、もう一度通知が届く
        $this->actingAs($me)->postJson(route('users.follow', $other));
        $this->assertSame(2, $other->notifications()->where('type', UserFollowed::class)->count());

        $this->actingAs($other)
            ->get(route('notifications.index'))
            ->assertSee('フォローする人さんにフォローされました');
    }

    public function test_cannot_follow_self_blocked_users_or_as_guest(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        // ログインしていない人（actingAs は残るので、先に確かめる）
        $this->postJson(route('users.follow', $other))->assertUnauthorized();

        $this->actingAs($me)->postJson(route('users.follow', $me))->assertForbidden();

        // 相手にブロックされている
        $other->block($me);
        $this->actingAs($me)->postJson(route('users.follow', $other))->assertForbidden();

        $this->assertDatabaseCount('follows', 0);
    }

    public function test_relation_label_on_profile(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        // ログインしていないときは出さない
        $this->get(route('users.show', $other))->assertDontSee('フォローする</span>', false);

        $this->actingAs($me)->get(route('users.show', $other))
            ->assertSee('フォローする</span>', false)
            ->assertDontSee('フォローされています</span>', false);

        // 相手だけフォロー
        $other->following()->attach($me->id);
        $this->actingAs($me)->get(route('users.show', $other))
            ->assertSee('フォローされています</span>', false);

        // お互いにフォロー
        $me->following()->attach($other->id);
        $this->actingAs($me)->get(route('users.show', $other))
            ->assertSee('🤝 友達</span>', false)
            ->assertSee('フォロー中</span>', false);
        $this->assertSame('friend', $me->relationTo($other));

        // 自分のプロフィールには出さない
        $this->actingAs($me)->get(route('users.show', $me))->assertDontSee('フォローする</span>', false);
    }

    public function test_blocking_removes_follows_both_ways(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $me->following()->attach($other->id);
        $other->following()->attach($me->id);

        $me->block($other);

        $this->assertDatabaseCount('follows', 0);
        $this->assertSame('none', $me->relationTo($other));
    }
}
