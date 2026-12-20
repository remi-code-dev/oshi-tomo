<?php

namespace Tests\Feature;

use App\Enums\ReportCategory;
use App\Models\Message;
use App\Models\Recruitment;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 通報のテスト（Issue #16）
 */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $reporter; // 通報する人

    private User $reported; // 通報される人

    private Message $message; // 2人が入っている部屋の、通報される人のメッセージ

    protected function setUp(): void
    {
        parent::setUp();

        // Factory が使うマスタだけを入れる
        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);

        $this->reporter = User::factory()->create();
        $this->reported = User::factory()->create(['email' => 'reported@example.com']);

        $recruitment = Recruitment::factory()->create(['event_at' => now()->addDays(5)]);
        $recruitment->wantedUsers()->attach([$this->reporter->id, $this->reported->id], ['status' => 'approved']);
        $this->message = Message::factory()->for($recruitment)->for($this->reported)->create(['body' => 'ひどい言葉']);
    }

    private function form(?Message $message = null): string
    {
        return route('users.reports.create', ['user' => $this->reported, 'message' => $message?->id]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function report(array $data = []): TestResponse
    {
        return $this->actingAs($this->reporter)
            ->from($this->form())
            ->post(route('users.reports.store', $this->reported), $data + ['category' => 'harassment']);
    }

    public function test_guest_and_self_cannot_report(): void
    {
        $this->get($this->form())->assertRedirect(route('login'));
        $this->post(route('users.reports.store', $this->reported), ['category' => 'harassment'])->assertRedirect(route('login'));

        $this->actingAs($this->reporter);
        $this->get(route('users.reports.create', $this->reporter))->assertForbidden();
        $this->post(route('users.reports.store', $this->reporter), ['category' => 'harassment'])->assertForbidden();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_user_can_report_from_profile(): void
    {
        $this->actingAs($this->reporter)->get(route('users.show', $this->reported))->assertSee(route('users.reports.create', $this->reported));
        $this->get($this->form())->assertOk()->assertSee('なりすまし・うその情報');

        $this->report(['category' => 'fake', 'reason' => '写真が別の人のものです'])
            ->assertRedirect(route('users.show', $this->reported))
            ->assertSessionHas('success', '通報を受け付けました。');

        $report = Report::sole();
        $this->assertSame($this->reporter->id, $report->reporter_id);
        $this->assertSame($this->reported->id, $report->reported_id);
        $this->assertSame('reported@example.com', $report->reported_email);
        $this->assertSame(ReportCategory::Fake, $report->category);
        $this->assertSame('写真が別の人のものです', $report->reason);
        $this->assertNull($report->message_id);

        $this->assertDatabaseCount('blocks', 0); // チェックしなければ、ブロックはしない
        $this->assertDatabaseCount('notifications', 0); // 相手には知らせない
    }

    public function test_category_and_reason_are_validated(): void
    {
        $this->report(['category' => ''])->assertSessionHasErrors('category');
        $this->report(['category' => 'unknown'])->assertSessionHasErrors('category');
        $this->report(['category' => 'other'])->assertSessionHasErrors('reason'); // 「その他」だけでは分からない
        $this->report(['reason' => str_repeat('あ', 1001)])->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('reports', 0);

        // 入力エラーは回数に数えないので、すぐに送り直せる
        $this->report(['category' => 'other', 'reason' => str_repeat('あ', 1000)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reports', 1);
    }

    public function test_user_can_report_only_messages_they_can_see(): void
    {
        $this->actingAs($this->reporter)->get(route('recruitments.messages.show', $this->message->recruitment_id))
            ->assertSee($this->form($this->message));
        $this->get($this->form($this->message))->assertOk()->assertSee('ひどい言葉');

        // 自分が入っていない部屋のメッセージと、ほかの人のメッセージ
        $hidden = Message::factory()->for($this->reported)->create(['body' => 'ほかの部屋の話']);
        $others = Message::factory()->for($this->message->recruitment)->create();
        foreach ([$hidden, $others] as $message) {
            $this->get($this->form($message))->assertNotFound();
            $this->report(['message_id' => $message->id])->assertNotFound();
        }
        $this->assertDatabaseCount('reports', 0);

        $this->report(['message_id' => $this->message->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reports', ['message_id' => $this->message->id, 'message_body' => 'ひどい言葉']);
    }

    public function test_user_can_report_once_a_minute(): void
    {
        $this->report();
        $this->report(['reason' => '書いた内容'])
            ->assertRedirect($this->form())
            ->assertSessionHasErrors('report')
            ->assertSessionHasInput('reason', '書いた内容'); // 書き直さなくてよいように残す
        $this->assertDatabaseCount('reports', 1);

        $this->travel(61)->seconds();
        $this->report()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reports', 2);
    }

    public function test_user_can_block_at_the_same_time(): void
    {
        $recruitment = Recruitment::factory()->for($this->reported)->create();
        $recruitment->wantedUsers()->attach($this->reporter, ['status' => 'approved']);

        $this->report(['block' => '1'])->assertSessionHas('success', '通報を受け付けました。この人をブロックしました。');

        $this->assertTrue($this->reporter->blockedUsers()->whereKey($this->reported->id)->exists());
        $this->assertSame(0, $recruitment->wantedUsers()->count()); // ブロックと同じように、承認も消える
        $this->assertDatabaseCount('notifications', 0);

        // ブロックしたあとでも通報できる。チェックはもう出さない
        $this->get($this->form())->assertOk()->assertDontSee('この人をブロックする');
    }

    public function test_report_remains_after_the_reported_user_leaves_the_app(): void
    {
        $this->report(['message_id' => $this->message->id]);

        $this->actingAs($this->reported)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertModelMissing($this->message);

        $report = Report::sole();
        $this->assertNull($report->reported_id);
        $this->assertNull($report->message_id);
        $this->assertSame('reported@example.com', $report->reported_email);
        $this->assertSame('ひどい言葉', $report->message_body);
    }
}
