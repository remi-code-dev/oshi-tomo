<?php

use App\Http\Controllers\BlockController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CandidateDateAnswerController;
use App\Http\Controllers\DateDecisionController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\MeetingNoteController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecruitmentCloseController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\RecruitmentLeaveController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WantController;
use Illuminate\Support\Facades\Route;

// トップは募集一覧へ
Route::redirect('/', '/recruitments');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // 募集の作成・編集・削除はログインが必要
    // show（/recruitments/{recruitment}）より先に書く。後に書くと /recruitments/create が show として扱われる
    Route::resource('recruitments', RecruitmentController::class)->except(['index', 'show']);

    // 「行きたい！」を押す・取り消す（Ajax）
    Route::post('/recruitments/{recruitment}/want', [WantController::class, 'toggle'])->name('recruitments.want');

    // 行きたいかも（Issue #38）。保存した一覧・保存する／取り消す（Ajax）
    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/recruitments/{recruitment}/bookmark', [BookmarkController::class, 'toggle'])->name('recruitments.bookmark');

    // 一緒に行く人を選ぶ（承認・見送り。Issue #11）
    Route::patch('/recruitments/{recruitment}/wants/{user}', [WantController::class, 'update'])->name('recruitments.wants.update');

    // 候補の日時に 〇× を付ける（Issue #33）
    Route::put('/recruitments/{recruitment}/answers', [CandidateDateAnswerController::class, 'update'])->name('recruitments.answers.update');

    // 日程を決める（Issue #33）
    Route::post('/recruitments/{recruitment}/date', [DateDecisionController::class, 'store'])->name('recruitments.date.decide');

    // 募集を締め切る（Issue #34）
    Route::post('/recruitments/{recruitment}/close', [RecruitmentCloseController::class, 'store'])->name('recruitments.close');

    // もう一度募集する（締め切りを外す。Issue #46）
    Route::delete('/recruitments/{recruitment}/close', [RecruitmentCloseController::class, 'destroy'])->name('recruitments.reopen');

    // 自分あての通知の一覧（Issue #32）
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    // 募集ごとのメッセージ（Issue #35）。一覧・部屋・送信
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/recruitments/{recruitment}/messages', [MessageController::class, 'show'])->name('recruitments.messages.show');
    Route::post('/recruitments/{recruitment}/messages', [MessageController::class, 'store'])->name('recruitments.messages.store');
    // 待ち合わせメモ（Issue #58）。部屋のメンバーなら誰でも書ける
    Route::put('/recruitments/{recruitment}/meeting-note', [MeetingNoteController::class, 'update'])->name('recruitments.meeting-note.update');

    // 参加をやめる（Issue #16）
    Route::post('/recruitments/{recruitment}/leave', [RecruitmentLeaveController::class, 'store'])->name('recruitments.leave');

    // フォローする・外す（Ajax。Issue #15）
    Route::post('/users/{user}/follow', [FollowController::class, 'toggle'])->name('users.follow');

    // ブロック（Issue #16）。一覧・ブロックする・解除する
    Route::get('/blocks', [BlockController::class, 'index'])->name('blocks.index');
    Route::post('/users/{user}/block', [BlockController::class, 'store'])->name('users.block');
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy'])->name('users.unblock');

    // 通報（Issue #16）。フォーム・送信
    Route::resource('users.reports', ReportController::class)->only(['create', 'store']);
});

// 募集の一覧・詳細は、ログインしていなくても見られる
Route::resource('recruitments', RecruitmentController::class)->only(['index', 'show']);

// プロフィールも、ログインしていなくても見られる（Issue #10）
Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');

// 利用規約・プライバシーポリシー（Issue #16）。文章を出すだけなので、コントローラーは作らない
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');

require __DIR__.'/auth.php';
