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
        // 通報（Issue #16）。証拠になるので、退会やメッセージの削除のあとも行を残す（ID だけ空になる）
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete(); // 通報した人
            $table->foreignId('reported_id')->nullable()->constrained('users')->nullOnDelete(); // 通報された人
            $table->string('reported_email'); // 通報されたときのメールアドレス（退会して再登録しても分かるように）
            $table->string('category', 20); // 選んだ理由（App\Enums\ReportCategory）
            $table->text('reason')->nullable(); // くわしい内容。「その他」のときは必須（バリデーションで決める）
            $table->foreignId('message_id')->nullable()->constrained()->nullOnDelete(); // メッセージからの通報のとき
            $table->text('message_body')->nullable(); // 通報されたときの本文のコピー
            $table->timestamps();

            // 再登録した人の、過去の通報を探すため
            $table->index('reported_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
