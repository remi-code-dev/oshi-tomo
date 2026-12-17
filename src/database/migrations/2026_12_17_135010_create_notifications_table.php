<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // アプリ内の通知（Issue #32）。Laravel の通知機能が使うテーブル（make:notifications-table で作成）
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type'); // 通知の種類（App\Notifications\RecruitmentWanted など）
            $table->morphs('notifiable'); // だれに届けるか（notifiable_type と notifiable_id）
            $table->text('data'); // 通知の中身（JSON）
            $table->timestamp('read_at')->nullable(); // 見た日時（まだ見ていなければ NULL）
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
