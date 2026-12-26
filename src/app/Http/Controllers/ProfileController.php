<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'works' => Work::forSelect(), // 推しの作品の選択肢（Issue #12）
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // 推しの作品と、知らせる作品は中間テーブルに入れるので、fill には渡さない（Issue #12・#57）
        $request->user()->fill($request->safe()->except(['works', 'notify_works']));

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // 選んだ作品だけが残るように入れ替える。何も選ばなければ全部外れる
        // 作品ごとに、🔔（新しい募集を知らせる）が付いているかも保存する（Issue #57）
        $notifyWorks = array_map('intval', $request->validated('notify_works', []));
        $works = collect($request->validated('works', []))
            ->mapWithKeys(fn ($id) => [(int) $id => ['notify' => in_array((int) $id, $notifyWorks, true)]]);
        $request->user()->works()->sync($works->all());

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // 通知には外部キーがなく自動で消えないため、関係する通知も消す（Issue #32）
        // 自分あての通知・自分の名前が入った通知・自分の募集の通知
        $user->notifications()->delete();
        DatabaseNotification::where('data->user_id', $user->id)->delete();
        DatabaseNotification::whereIn('data->recruitment_id', $user->recruitments()->pluck('id'))->delete();

        // 募集は外部キーで一緒に消えるが、写真のファイルは残るので、パスを控えておいて消す（Issue #16）
        $imagePaths = $user->recruitments()->whereNotNull('image_path')->pluck('image_path')->all();

        $user->delete();

        Storage::disk('public')->delete($imagePaths);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
