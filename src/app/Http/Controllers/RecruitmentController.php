<?php

namespace App\Http\Controllers;

use App\Enums\WantStatus;
use App\Http\Requests\StoreRecruitmentRequest;
use App\Http\Requests\UpdateRecruitmentRequest;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    /**
     * 募集一覧（ログイン不要）。キーワード検索つき
     */
    public function index(Request $request): View
    {
        // N+1 対策：カードに表示するリレーションをまとめて読み込む
        $query = Recruitment::with(['user', 'work', 'category', 'prefecture'])
            ->withCount('wantedUsers') // 「行きたい！」の数（wanted_users_count）。1回の SQL でまとめて数える
            ->where('event_at', '>=', now()); // 日時が過ぎた募集は出さない

        // キーワード検索（タイトル・推しキャラ・作品名の部分一致）
        $keyword = $request->string('keyword')->trim()->toString();
        if ($keyword !== '') {
            $like = '%'.$keyword.'%';
            // where(function) で囲んで「過ぎていない AND (タイトル OR 推しキャラ OR 作品名)」にする
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('oshi_character', 'like', $like)
                    ->orWhereHas('work', fn ($w) => $w->where('name', 'like', $like));
            });
        }

        $recruitments = $query->latest() // 新しく投稿された順
            ->paginate(10)
            ->withQueryString(); // 2ページ目以降にもキーワードを引き継ぐ

        return view('recruitments.index', compact('recruitments', 'keyword'));
    }

    /**
     * 募集の作成フォーム（ログインが必要）
     */
    public function create(): View
    {
        return view('recruitments.create', $this->formOptions());
    }

    /**
     * 募集の保存（ログインが必要）
     */
    public function store(StoreRecruitmentRequest $request): RedirectResponse
    {
        // image は保存先のパスに変えて image_path に入れるので、いったん外す
        $data = $request->safe()->except('image');

        if ($request->hasFile('image')) {
            // storage/app/public/recruitments に保存し、保存先のパスを image_path に入れる
            $data['image_path'] = $request->file('image')->store('recruitments', 'public');
        }

        // ログインしている人の募集として作る（user_id はフォームから受け取らない）
        $recruitment = $request->user()->recruitments()->create($data);

        return redirect()->route('recruitments.show', $recruitment)
            ->with('success', '募集を投稿しました！');
    }

    /**
     * 募集の詳細（ログイン不要）
     */
    public function show(Request $request, Recruitment $recruitment): View
    {
        $recruitment->load(['user', 'work', 'category', 'prefecture'])
            ->loadCount('wantedUsers'); // 「行きたい！」の数（wanted_users_count）

        // 今見ている人の「行きたい！」への返事（押していない・ログインしていないなら null）
        $myWant = $request->user()?->wantedRecruitments()->find($recruitment->id);
        $myStatus = $myWant ? WantStatus::from($myWant->pivot->getAttribute('status')) : null;

        // 「行きたい！」を押した人の一覧は、募集した本人にだけ渡す（Issue #11）。押した順
        $wantedUsers = $request->user()?->can('selectMember', $recruitment)
            ? $recruitment->wantedUsers()->orderByPivot('created_at')->get()
            : collect();

        return view('recruitments.show', compact('recruitment', 'myStatus', 'wantedUsers'));
    }

    /**
     * 募集の編集フォーム（自分の募集だけ）
     */
    public function edit(Recruitment $recruitment): View
    {
        $this->authorize('update', $recruitment); // 他の人の募集なら 403

        return view('recruitments.edit', ['recruitment' => $recruitment] + $this->formOptions());
    }

    /**
     * 募集の更新（自分の募集だけ）
     */
    public function update(UpdateRecruitmentRequest $request, Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('update', $recruitment);

        $data = $request->safe()->except('image');

        if ($request->hasFile('image')) {
            // 古い写真を削除してから、新しい写真を保存する
            if ($recruitment->image_path) {
                Storage::disk('public')->delete($recruitment->image_path);
            }
            $data['image_path'] = $request->file('image')->store('recruitments', 'public');
        }

        $recruitment->update($data);

        return redirect()->route('recruitments.show', $recruitment)
            ->with('success', '募集を更新しました！');
    }

    /**
     * 募集の削除（自分の募集だけ）
     */
    public function destroy(Recruitment $recruitment): RedirectResponse
    {
        $this->authorize('delete', $recruitment);

        // だれも使わない画像が残らないように、写真のファイルも消す
        if ($recruitment->image_path) {
            Storage::disk('public')->delete($recruitment->image_path);
        }

        // 通知には外部キーがなく自動で消えないため、この募集の通知も消す（押すと 404 になるのを防ぐ）
        DatabaseNotification::where('data->recruitment_id', $recruitment->id)->delete();

        $recruitment->delete();

        return redirect()->route('recruitments.index')
            ->with('success', '募集を削除しました');
    }

    /**
     * 作成・編集フォームの選択肢（create と edit で共通）
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            // 作品は「その他」を最後に並べる（「その他」でないもの＝0 が先、「その他」＝1 が後）
            'works' => Work::orderByRaw("name = 'その他'")->orderBy('id')->get(),
            'categories' => Category::orderBy('id')->get(),
            'prefectures' => Prefecture::orderBy('id')->get(),
        ];
    }
}
