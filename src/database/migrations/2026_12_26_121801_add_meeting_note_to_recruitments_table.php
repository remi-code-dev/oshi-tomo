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
        // 待ち合わせメモ（Issue #58）。メッセージの部屋のメンバーなら誰でも書ける
        Schema::table('recruitments', function (Blueprint $table) {
            $table->dateTime('meeting_at')->nullable();             // 待ち合わせの日時（イベントの時間より早いことが多いので、自分たちで入れる）
            $table->string('meeting_place', 100)->nullable();       // 待ち合わせの場所
            $table->text('meeting_note')->nullable();               // 目印・服装など、自由に書くメモ
            $table->timestamp('meeting_note_updated_at')->nullable(); // 最後に直した日時
            // 最後に直した人。勝手に変えられても分かるように残す。退会したら空にして、メモは残す
            $table->foreignId('meeting_note_updated_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruitments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('meeting_note_updated_by');
            $table->dropColumn(['meeting_at', 'meeting_place', 'meeting_note', 'meeting_note_updated_at']);
        });
    }
};
