<?php

namespace App\Http\Controllers;

use App\Enums\WantStatus;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Recruitment;
use App\Models\User;
use App\Notifications\MeetingNoteUpdated;
use App\Notifications\NewMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        $blockedIds = $user->blockedUsers()->pluck('users.id'); // ブロックした人の本文は一覧に出さない（Issue #16）

        return view('messages.index', compact('recruitments', 'blockedIds'));
    }

    /**
     * 部屋。メッセージを古い順に出して、この部屋の新着メッセージ通知を既読にする
     */
    public function show(Request $request, Recruitment $recruitment): View
    {
        $this->authorize('message', $recruitment); // 募集した本人か、承認された人だけ（それ以外は 403）

        $messages = $recruitment->messages()->with('user')->get();
        $blockedIds = $request->user()->blockedUsers()->pluck('users.id'); // ブロックした人の本文は、押したときだけ見せる（Issue #16）
        $members = $this->members($recruitment); // 画面の上に出すメンバー
        $hasBlockedMember = $recruitment->hasMemberBlockedBy($request->user()); // 注意を出すか（Issue #16）

        // この部屋の通知（新しいメッセージ・待ち合わせメモ）だけを既読にする（ほかの通知はそのまま残す）
        $request->user()->unreadNotifications()
            ->whereIn('type', [NewMessage::class, MeetingNoteUpdated::class])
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
        // 送った人をブロックしている人にも送る（集合場所の変更などに気づけるように。誰からかは通知に出ない。Issue #16）
        $receivers = $members->reject(function (User $user) use ($recruitment) {
            return $user->unreadNotifications()
                ->where('type', NewMessage::class)
                ->where('data->recruitment_id', $recruitment->id)
                ->exists();
        });
        Notification::send($receivers, new NewMessage($recruitment));

        return redirect()->route('recruitments.messages.show', $recruitment);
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
