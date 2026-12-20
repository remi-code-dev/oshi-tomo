<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * 通報（Issue #16）。相手には知らせない。運営者が DB を直接見て確認する
 */
class ReportController extends Controller
{
    /**
     * 通報フォーム。メッセージからの通報のときは ?message=ID が付く
     */
    public function create(Request $request, User $user): View
    {
        $this->authorize('report', $user); // 自分自身なら 403

        $message = $this->findMessage($request->user(), $user, $request->integer('message'));
        $isBlocking = $request->user()->blockedUsers()->whereKey($user->id)->exists();

        return view('reports.create', compact('user', 'message', 'isBlocking'));
    }

    /**
     * 通報を送る。チェックがあれば、ブロックも一緒にする
     */
    public function store(StoreReportRequest $request, User $user): RedirectResponse
    {
        $this->authorize('report', $user);

        $me = $request->user();
        $message = $this->findMessage($me, $user, $request->integer('message_id'));

        // いたずらを防ぐため、1分に1回まで
        // 入力エラーのときはここまで来ないので、書き直して送る人を待たせない
        if (RateLimiter::hit('report:'.$me->id, 60) > 1) {
            return redirect()
                ->route('users.reports.create', ['user' => $user, 'message' => $message?->id])
                ->withInput()
                ->withErrors(['report' => '続けて通報するには、1分ほど待ってください。']);
        }

        // 全部成功するか、全部やめるか
        DB::transaction(function () use ($request, $me, $user, $message) {
            $report = new Report($request->safe()->only(['category', 'reason']));
            $report->reporter()->associate($me);
            $report->reported()->associate($user);
            $report->message()->associate($message);
            // 退会やメッセージの削除のあとも分かるように、今の内容をコピーしておく
            $report->forceFill([
                'reported_email' => $user->email,
                'message_body' => $message?->body,
            ])->save();

            if ($request->boolean('block')) {
                $me->block($user);
            }
        });

        return redirect()->route('users.show', $user)
            ->with('success', $request->boolean('block') ? '通報を受け付けました。この人をブロックしました。' : '通報を受け付けました。');
    }

    /**
     * 通報するメッセージを探す（プロフィールからの通報なら null）
     * 自分が入っている部屋の、通報する相手のメッセージだけ。それ以外は 404（ほかの部屋の本文を見られないように）
     */
    private function findMessage(User $me, User $reported, int $messageId): ?Message
    {
        if ($messageId === 0) {
            return null;
        }

        $message = Message::with('recruitment')->where('user_id', $reported->id)->findOrFail($messageId);
        abort_unless($me->can('message', $message->recruitment), 404);

        return $message;
    }
}
