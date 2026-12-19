<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCandidateDateAnswersRequest;
use App\Models\Recruitment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CandidateDateAnswerController extends Controller
{
    /**
     * 候補の日時に 〇× を付ける（Issue #33）
     */
    public function update(UpdateCandidateDateAnswersRequest $request, Recruitment $recruitment): RedirectResponse
    {
        // 「行きたい！」を押していて、見送りになっていない人だけ（それ以外は 403）
        $this->authorize('answerDates', $recruitment);

        /** @var array<int|string, bool|int|string> $answers */
        $answers = $request->validated('answers');

        // この募集の候補だけ答えられる（ほかの募集の候補の ID を送られたらエラー）
        $candidateDates = $recruitment->candidateDates()->get()->keyBy('id');
        if (collect($answers)->keys()->diff($candidateDates->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['answers' => 'この募集にない候補の日時が含まれています。']);
        }

        $userId = $request->user()->id;
        DB::transaction(function () use ($answers, $candidateDates, $userId) {
            foreach ($answers as $candidateDateId => $isAvailable) {
                // 答えていなければ追加し、答えていれば 〇× を書き換える（ほかの人の 〇× はそのまま）
                $candidateDates[$candidateDateId]->answeredUsers()->syncWithoutDetaching([
                    $userId => ['is_available' => (bool) $isAvailable],
                ]);
            }
        });

        return redirect()->route('recruitments.show', $recruitment)->with('success', '〇×を保存しました。');
    }
}
