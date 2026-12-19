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
        // 募集を締め切った日時（Issue #34）。NULL なら募集中
        // 日程が決まったら自動で、または募集した人が手動で締め切る。締め切ったら再開はできない
        Schema::table('recruitments', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('date_decided_at');
        });

        // このカラムができる前に日程が決まった募集は、日程を決めた日時で締め切りにする
        DB::table('recruitments')
            ->whereNotNull('date_decided_at')
            ->update(['closed_at' => DB::raw('date_decided_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruitments', function (Blueprint $table) {
            $table->dropColumn('closed_at');
        });
    }
};
