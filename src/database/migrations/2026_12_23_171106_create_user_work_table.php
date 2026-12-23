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
        // プロフィールの推し作品（Issue #12）。作品は一覧から選ぶ（表記ゆれを防ぐため、自由入力にしない）
        Schema::create('user_work', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // 登録した人
            $table->foreignId('work_id')->constrained()->cascadeOnDelete(); // 推しの作品
            $table->timestamps();

            // 同じ作品は1回だけ登録できる
            $table->unique(['user_id', 'work_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_work');
    }
};
