<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\MeetingNoteUpdated;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 待ち合わせメモのテスト（Issue #58）
 */
class MeetingNoteTest extends TestCase
{
    use RefreshDatabase;

    private Recruitment $recruitment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
        $this->recruitment = Recruitment::factory()->create(['title' => 'コラボカフェ', 'event_at' => now()->addDays(5)]);
    }

    private function wantedUser(string $status, string $name = '参加する人'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $this->recruitment->wantedUsers()->attach($user, ['status' => $status]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function write(User $user, array $overrides = []): TestResponse
    {
        return $this->actingAs($user)->put(route('recruitments.meeting-note.update', $this->recruitment), array_merge([
            'meeting_at' => now()->addDays(5)->subMinutes(15)->format('Y-m-d\TH:i'),
            'meeting_place' => '東京駅 丸の内北口の改札',
            'meeting_note' => '缶バッジを付けたトートバッグが目印です',
        ], $overrides));
    }

    /**
     * その人に届いた、待ち合わせメモの通知の数
     */
    private function notices(User $user): int
    {
        return $user->notifications()->where('type', MeetingNoteUpdated::class)->count();
    }

    public function test_members_can_write_and_editor_is_shown(): void
    {
        $owner = $this->recruitment->user;
        $approved = $this->wantedUser('approved', 'さくら');

        // 承認された人も書ける
        $this->write($approved)->assertRedirect(route('recruitments.messages.show', $this->recruitment));
        $this->recruitment->refresh();
        $this->assertSame('東京駅 丸の内北口の改札', $this->recruitment->meeting_place);
        $this->assertSame($approved->id, $this->recruitment->meeting_note_updated_by);

        // 部屋の一番上に出て、誰が直したかも出る
        $this->actingAs($owner)->get(route('recruitments.messages.show', $this->recruitment))
            ->assertOk()
            ->assertSee('東京駅 丸の内北口の改札')
            ->assertSee('缶バッジを付けたトートバッグが目印です')
            ->assertSee('さくらさんが');

        // 募集した人があとから直すと、直した人が変わる
        $this->write($owner, ['meeting_place' => '東京駅 八重洲中央口']);
        $this->recruitment->refresh();
        $this->assertSame('東京駅 八重洲中央口', $this->recruitment->meeting_place);
        $this->assertSame($owner->id, $this->recruitment->meeting_note_updated_by);
    }

    public function test_others_cannot_write(): void
    {
        // ログインしていない人は、ログイン画面へ（actingAs が残るので最初に確かめる）
        $this->put(route('recruitments.meeting-note.update', $this->recruitment), ['meeting_place' => '東京駅'])
            ->assertRedirect(route('login'));

        $this->write($this->wantedUser('pending'))->assertForbidden();
        $this->write($this->wantedUser('declined'))->assertForbidden();
        $this->write(User::factory()->create())->assertForbidden();

        $this->assertNull($this->recruitment->fresh()->meeting_place);
    }

    public function test_other_members_are_notified_except_editor(): void
    {
        $owner = $this->recruitment->user;
        $editor = $this->wantedUser('approved', 'さくら');
        $other = $this->wantedUser('approved');
        $pending = $this->wantedUser('pending');

        $this->write($editor);

        $this->assertSame(1, $this->notices($owner));
        $this->assertSame(1, $this->notices($other));
        $this->assertSame(0, $this->notices($editor));  // 直した本人には送らない
        $this->assertSame(0, $this->notices($pending)); // 部屋に入れない人には送らない

        // 通知の一覧に出て、押すと部屋を開く
        $this->actingAs($other)->get(route('notifications.index'))
            ->assertSee('さくらさんが「コラボカフェ」の待ち合わせメモを更新しました')
            ->assertSee(route('recruitments.messages.show', $this->recruitment), false);

        // まだ見ていない通知があるあいだは、何度直しても1件のまま
        $this->write($editor, ['meeting_place' => '東京駅 八重洲中央口']);
        $this->assertSame(1, $this->notices($owner));

        // 部屋を開くと「見た」になり、次に直したときは、また届く
        $this->actingAs($owner)->get(route('recruitments.messages.show', $this->recruitment));
        $this->write($editor, ['meeting_place' => '東京駅 日本橋口']);
        $this->assertSame(2, $this->notices($owner));
    }

    public function test_saving_without_changes_keeps_editor_and_sends_nothing(): void
    {
        $owner = $this->recruitment->user;
        $approved = $this->wantedUser('approved');
        $this->write($owner);

        // 何も変えずに保存しても、直した人は変わらず、通知も届かない
        $this->write($approved);

        $this->assertSame($owner->id, $this->recruitment->fresh()->meeting_note_updated_by);
        $this->assertSame(0, $this->notices($owner));
    }

    public function test_clearing_all_fields_removes_note_without_notice(): void
    {
        $owner = $this->recruitment->user;
        $approved = $this->wantedUser('approved');
        $this->write($approved);

        $this->write($approved, ['meeting_at' => '', 'meeting_place' => '', 'meeting_note' => ''])
            ->assertSessionHas('success', '待ち合わせメモを消しました');

        $this->recruitment->refresh();
        $this->assertFalse($this->recruitment->hasMeetingNote());
        $this->assertNull($this->recruitment->meeting_note_updated_by);
        $this->assertSame(1, $this->notices($owner)); // 書いたときの1件だけ。消したときは送らない
    }

    public function test_place_and_note_have_length_limits(): void
    {
        $owner = $this->recruitment->user;

        $this->write($owner, ['meeting_place' => str_repeat('あ', 101), 'meeting_note' => str_repeat('あ', 501)])
            ->assertSessionHasErrors(['meeting_place', 'meeting_note']);
        $this->assertNull($this->recruitment->fresh()->meeting_place);

        $this->write($owner, ['meeting_place' => str_repeat('あ', 100), 'meeting_note' => str_repeat('あ', 500)])
            ->assertSessionHasNoErrors();
    }

    public function test_recruitment_form_cannot_change_meeting_note(): void
    {
        // 待ち合わせメモは部屋で書くもので、募集の編集フォームから送られてきても入らない
        $this->actingAs($this->recruitment->user)->put(route('recruitments.update', $this->recruitment), [
            'title' => 'コラボカフェ',
            'work_id' => $this->recruitment->work_id,
            'allow_same_oshi' => '1',
            'category_id' => Category::first()->id,
            'candidate_dates' => [now()->addDays(3)->format('Y-m-d\TH:i')],
            'prefecture_id' => Prefecture::first()->id,
            'capacity' => 2,
            'meeting_place' => '東京駅',
        ])->assertSessionHasNoErrors();

        $this->assertNull($this->recruitment->fresh()->meeting_place);
    }
}
