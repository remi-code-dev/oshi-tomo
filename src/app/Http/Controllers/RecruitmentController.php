<?php

namespace App\Http\Controllers;

use App\Models\Recruitment;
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
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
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
