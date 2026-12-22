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
        // フォロー（Issue #15）。お互いにフォローしていたら「友達」。友達かどうかは保存せず、2方向の行で判定する
        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete(); // フォローする人
            $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete(); // フォローされる人
            $table->timestamps();

            // 同じ人を2回フォローできない
            $table->unique(['follower_id', 'followed_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
