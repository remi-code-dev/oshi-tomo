<?php

namespace App\Http\Controllers;

use App\Enums\WantStatus;
use App\Http\Requests\DecideDateRequest;
use App\Models\Recruitment;
use App\Notifications\DateDecided;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class DateDecisionController extends Controller
{
    /**
     * 候補の中から日程を決める（Issue #33）
     * 決められるのは、承認した人が1人以上いて、その全員が 〇 を付けた候補だけ
     */
    public function store(DecideDateRequest $request, Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('selectMember', $recruitment); // 募集した本人でなければ 403

        $decided = DB::transaction(function () use ($request, $recruitment) {
            // 募集の行をロックする（2回押されても、2回決まらないように。承認と同時に動いても人数がずれないように）
            $locked = Recruitment::whereKey($recruitment->id)->lockForUpdate()->firstOrFail();

            if ($locked->date_decided_at !== null) {
                throw ValidationException::withMessages(['candidate_date_id' => '日程はもう決まっています。']);
            }

            // この募集の候補でなければ 404
            $candidateDate = $locked->candidateDates()->findOrFail($request->validated('candidate_date_id'));

            if ($candidateDate->starts_at->isPast()) {
                throw ValidationException::withMessages(['candidate_date_id' => '過ぎた日時には決められません。']);
            }

            $approvedUsers = $locked->wantedUsers()->wherePivot('status', WantStatus::Approved->value)->get();
            if ($approvedUsers->isEmpty()) {
                throw ValidationException::withMessages(['candidate_date_id' => '先に、一緒に行く人を承認してください。']);
            }

            // 承認した人のうち、この候補に 〇 を付けた人の数
            $availableCount = $candidateDate->answeredUsers()
                ->whereKey($approvedUsers->modelKeys())
                ->wherePivot('is_available', true)
                ->count();
            if ($availableCount < $approvedUsers->count()) {
                throw ValidationException::withMessages(['candidate_date_id' => '承認した人全員が〇の日だけ決められます。']);
            }

            // 決まった日時を event_at に入れる（一覧・カード・「終了」の表示は event_at を使う）
            $locked->forceFill([
                'event_at' => $candidateDate->starts_at,
                'date_decided_at' => now(),
            ])->save();

            Notification::send($approvedUsers, new DateDecided($locked));

            return $locked;
        });

        return redirect()->route('recruitments.show', $recruitment)
            ->with('success', '日程を '.$decided->event_at->isoFormat('M/D(ddd) HH:mm').' に決めました。');
    }
}
