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
        // 行きたいかも（Issue #38）。気になる募集を、あとで見返すために保存する。募集した人には知らせない
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();        // 保存した人
            $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete(); // 保存した募集
            $table->timestamps();

            // 同じ募集は1回だけ保存できる
            $table->unique(['user_id', 'recruitment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
