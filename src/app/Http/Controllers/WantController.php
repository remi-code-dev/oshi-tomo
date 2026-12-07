<?php

namespace App\Http\Controllers;

use App\Models\Recruitment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WantController extends Controller
{
    /**
     * 「行きたい！」を押す・取り消す（Ajax。画面ではなく JSON を返す）
     */
    public function toggle(Request $request, Recruitment $recruitment): JsonResponse
    {
        $this->authorize('want', $recruitment); // 自分の募集なら 403

        // 押していなければ追加、押していれば取り消す（attach と detach を1回で切り替える）
        $result = $recruitment->wantedUsers()->toggle($request->user()->id);

        return response()->json([
            'wanted' => count($result['attached']) > 0, // 今回「追加」されたら true
            'count' => $recruitment->wantedUsers()->count(),
        ]);
    }
}
