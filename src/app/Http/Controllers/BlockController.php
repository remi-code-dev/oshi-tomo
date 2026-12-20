<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ブロック（Issue #16）。相手には知らせない
 */
class BlockController extends Controller
{
    /**
     * 自分がブロックした人の一覧。新しくブロックした順
     */
    public function index(Request $request): View
    {
        $blockedUsers = $request->user()->blockedUsers()
            ->orderByPivot('created_at', 'desc')
            ->paginate(20);

        return view('blocks.index', compact('blockedUsers'));
    }

    /**
     * ブロックする。お互いの募集でのつながり（「行きたい！」・承認・〇×・通知）も消す
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $this->authorize('block', $user); // 自分自身なら 403

        $request->user()->block($user);

        return redirect()->route('users.show', $user)->with('success', $user->name.' さんをブロックしました。');
    }

    /**
     * ブロックを解除する。消えた「行きたい！」や承認は元に戻らない
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->blockedUsers()->detach($user->id);

        return back()->with('success', $user->name.' さんのブロックを解除しました。');
    }
}
