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
        // 「行きたい！」の中間テーブル（recruitments × users）
        Schema::create('recruitment_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // 同じ人が同じ募集に2回「行きたい！」できないようにする
            $table->unique(['recruitment_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recruitment_user');
    }
};
