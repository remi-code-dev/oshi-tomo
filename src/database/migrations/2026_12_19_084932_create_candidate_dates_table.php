<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 募集の候補の日時（Issue #33）。1つの募集に 1〜5個
        Schema::create('candidate_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recruitment_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->timestamps();

            // 同じ募集に、同じ日時を2回入れない
            $table->unique(['recruitment_id', 'starts_at']);
            // 日にちから募集を探すため（#20）
            $table->index('starts_at');
        });

        // 今ある募集は、日時（event_at）を候補1つとしてコピーする
        DB::table('candidate_dates')->insertUsing(
            ['recruitment_id', 'starts_at', 'created_at', 'updated_at'],
            DB::table('recruitments')->select('id', 'event_at', 'created_at', 'updated_at'),
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_dates');
    }
};
