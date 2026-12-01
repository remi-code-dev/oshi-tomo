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
        Schema::create('recruitments', function (Blueprint $table) {
            $table->id();
            // 退会したら、その人の募集も消す
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // マスタは、使っている募集があるうちは消せないようにする
            $table->foreignId('work_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('prefecture_id')->constrained()->restrictOnDelete();
            $table->string('title', 50);
            $table->string('oshi_character', 50)->nullable();
            $table->boolean('allow_same_oshi')->default(true);
            $table->dateTime('event_at')->index();
            $table->unsignedTinyInteger('capacity');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();

            // 一覧を新しい順に並べるため
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recruitments');
    }
};
