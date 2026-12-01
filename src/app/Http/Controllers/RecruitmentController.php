<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecruitmentRequest;
use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    /**
     * 募集一覧（ログイン不要）
     */
    public function index(): View
    {
        // N+1 対策：カードに表示するリレーションをまとめて読み込む
        $recruitments = Recruitment::with(['user', 'work', 'category', 'prefecture'])
            ->where('event_at', '>=', now()) // 日時が過ぎた募集は出さない
            ->latest() // 新しく投稿された順
            ->paginate(10);

        return view('recruitments.index', compact('recruitments'));
    }

    /**
     * 募集の作成フォーム（ログインが必要）
     */
    public function create(): View
    {
        // 作品は「その他」を最後に並べる（「その他」でないもの＝0 が先、「その他」＝1 が後）
        $works = Work::orderByRaw("name = 'その他'")->orderBy('id')->get();
        $categories = Category::orderBy('id')->get();
        $prefectures = Prefecture::orderBy('id')->get();

        return view('recruitments.create', compact('works', 'categories', 'prefectures'));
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
    public function show(Recruitment $recruitment): View
    {
        $recruitment->load(['user', 'work', 'category', 'prefecture']);

        return view('recruitments.show', compact('recruitment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Recruitment $recruitment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Recruitment $recruitment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Recruitment $recruitment)
    {
        //
    }
}
