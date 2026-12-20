<?php

namespace App\Http\Controllers;

use App\Enums\WantStatus;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Message;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\NewMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/**
 * 募集ごとのメッセージ（Issue #35）。募集した人と、承認された人だけが使える
 */
class MessageController extends Controller
{
    /**
     * メッセージの一覧。自分が入っている部屋を、最後のメッセージが新しい順に出す
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $approved = WantStatus::Approved->value;

        $recruitments = Recruitment::query()
            ->where(function ($query) use ($user, $approved) {
                // 自分の募集で、承認した人が1人以上いるもの
                $query->where(function ($query) use ($user, $approved) {
                    $query->where('user_id', $user->id)
                        ->whereHas('wantedUsers', fn ($q) => $q->where('recruitment_user.status', $approved));
                })
                // 自分が承認された募集
                    ->orWhereHas('wantedUsers', function ($query) use ($user, $approved) {
                        $query->whereKey($user->id)->where('recruitment_user.status', $approved);
                    });
            })
            ->with('latestMessage.user')
            ->withMax('messages', 'created_at')
            // メッセージがまだない部屋は下に出す
            ->orderByRaw('messages_max_created_at IS NULL')
            ->orderByDesc('messages_max_created_at')
            ->orderByDesc('id')
            ->paginate(20);

        $this->hideBlockedMessages($recruitments->getCollection()->pluck('latestMessage')->filter(), $user->blockedUsers()->pluck('users.id'));

        return view('messages.index', compact('recruitments'));
    }

    /**
     * 部屋。メッセージを古い順に出して、この部屋の新着メッセージ通知を既読にする
     */
    public function show(Request $request, Recruitment $recruitment): View
    {
        $this->authorize('message', $recruitment); // 募集した本人か、承認された人だけ（それ以外は 403）

        $messages = $recruitment->messages()->with('user')->get();
        $blockedIds = $request->user()->blockedUsers()->pluck('users.id');
        $this->hideBlockedMessages($messages, $blockedIds);
        $members = $this->members($recruitment); // 画面の上に出すメンバー
        $hasBlockedMember = $recruitment->hasMemberBlockedBy($request->user()); // 注意を出すか（Issue #16）

        // この部屋の通知だけを既読にする（ほかの通知はそのまま残す）
        $request->user()->unreadNotifications()
            ->where('type', NewMessage::class)
            ->where('data->recruitment_id', $recruitment->id)
            ->update(['read_at' => now()]);

        return view('messages.show', compact('recruitment', 'messages', 'members', 'blockedIds', 'hasBlockedMember'));
    }

    /**
     * 送信。自分以外のメンバーに通知を送る
     */
    public function store(StoreMessageRequest $request, Recruitment $recruitment): RedirectResponse
    {
        $sender = $request->user();

        $message = $recruitment->messages()->make($request->validated());
        $message->user()->associate($sender);
        $message->save();

        // 部屋のメンバーのうち、自分以外
        $members = $this->members($recruitment)->reject(fn (User $user) => $user->id === $sender->id);

        // この部屋の、まだ読んでいない通知がある人には送らない（通知が何件もたまらないように）
        // 送った人をブロックしている人にも送らない（Issue #16）
        $blockerIds = DB::table('blocks')->where('blocked_id', $sender->id)->pluck('blocker_id');
        $receivers = $members->whereNotIn('id', $blockerIds)->reject(function (User $user) use ($recruitment) {
            return $user->unreadNotifications()
                ->where('type', NewMessage::class)
                ->where('data->recruitment_id', $recruitment->id)
                ->exists();
        });
        Notification::send($receivers, new NewMessage($recruitment));

        return redirect()->route('recruitments.messages.show', $recruitment);
    }

    /**
     * 自分がブロックした人のメッセージの本文を、決まった文に置き換える（Issue #16）
     * 画面で隠すだけだとページのソースから読めるので、画面に渡す前に置き換える（保存はしない）
     *
     * @param Collection<int, Message> $messages
     * @param Collection<int, int> $blockedIds 自分がブロックした人の ID
     */
    private function hideBlockedMessages(Collection $messages, Collection $blockedIds): void
    {
        $messages->whereIn('user_id', $blockedIds)->each(function (Message $message) {
            $message->body = Message::HIDDEN_BODY;
        });
    }

    /**
     * 部屋のメンバー：募集した人（先頭）と、承認された人（承認された順）
     *
     * @return Collection<int, User>
     */
    private function members(Recruitment $recruitment): Collection
    {
        $approvedUsers = $recruitment->approvedUsers()
            ->orderByPivot('updated_at')
            ->get();

        return $approvedUsers->prepend($recruitment->user);
    }
}
