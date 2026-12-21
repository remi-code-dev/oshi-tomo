<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\UserFollowed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * フォロー（Issue #15）。お互いにフォローしたら「友達」
 */
class FollowController extends Controller
{
    /**
     * フォローする・外す（Ajax）。フォローしたら、相手に通知する
     */
    public function toggle(Request $request, User $user): JsonResponse
    {
        $this->authorize('follow', $user); // 自分自身・ブロック関係の人なら 403

        $me = $request->user();

        // フォローしていなければフォロー、していれば外す
        $result = $me->following()->toggle($user->id);
        $following = count($result['attached']) > 0;

        if ($following) {
            $user->notify(new UserFollowed($me));
        }

        return response()->json([
            'following' => $following,
            'relation' => $me->relationTo($user), // friend・following・followed・none
        ]);
    }
}
