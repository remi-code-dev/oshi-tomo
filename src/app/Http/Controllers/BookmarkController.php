<?php

namespace App\Http\Controllers;

use App\Models\Recruitment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 行きたいかも（Issue #38）。気になる募集を、あとで見返すために保存する
 * 「行きたい！」と違い、募集した人には知らせない。保存した数も、誰にも見せない
 */
class BookmarkController extends Controller
{
    /**
     * 自分が保存した募集の一覧。保存した新しい順
     * 締め切り・終了した募集も出す（カードに「締め切り」「終了」が付く）。ブロック関係の人の募集と、見られない「友達だけ」の募集は出さない
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $recruitments = $user->bookmarkedRecruitments()
            ->with(['user', 'work', 'category', 'prefecture', 'candidateDates']) // N+1 対策（カードに出すもの）
            ->withCount('wantedUsers')
            ->whereNotIn('recruitments.user_id', $user->blockRelatedUserIds())
            ->visibleTo($user) // 友達でなくなって見られなくなった「友達だけ」の募集は出さない（Issue #15）
            ->orderByPivot('created_at', 'desc')
            ->paginate(10);

        return view('bookmarks.index', compact('recruitments'));
    }

    /**
     * 保存する・取り消す（Ajax）。締め切った募集でもできる（ただのメモなので）
     */
    public function toggle(Request $request, Recruitment $recruitment): JsonResponse
    {
        $this->authorize('bookmark', $recruitment); // 自分の募集なら 403

        // 保存していなければ保存、していれば取り消す
        $result = $request->user()->bookmarkedRecruitments()->toggle($recruitment->id);

        return response()->json(['bookmarked' => count($result['attached']) > 0]);
    }
}
