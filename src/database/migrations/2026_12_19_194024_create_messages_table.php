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
        // 募集ごとのメッセージ（Issue #35）。募集した人と、承認された人だけが送り合える
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // 送った人
            $table->text('body'); // 本文。1000文字まではバリデーションで決める
            $table->timestamps();

            // 部屋のメッセージを、時間の順に出すため
            $table->index(['recruitment_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
