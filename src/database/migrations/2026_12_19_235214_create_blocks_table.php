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
        // ブロック（Issue #16）。どちらがブロックしても、お互いの募集・メッセージでつながらない
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete(); // ブロックした人
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete(); // ブロックされた人
            $table->timestamps();

            // 同じ人を2回ブロックできない
            $table->unique(['blocker_id', 'blocked_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
