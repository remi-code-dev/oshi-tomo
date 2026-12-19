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
        // 候補の日時への 〇×（Issue #33）。「行きたい！」を押した人が付ける
        Schema::create('candidate_date_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_date_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_available'); // true ＝ 〇（行ける）、false ＝ ×（行けない）
            $table->timestamps();

            // 1つの候補に答えられるのは1回
            $table->unique(['candidate_date_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_date_user');
    }
};
