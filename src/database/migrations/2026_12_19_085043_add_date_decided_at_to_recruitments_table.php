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
        // 日程を決めた日時（Issue #33）。NULL なら、まだ決まっていない
        // 決まったら event_at に決まった日時を入れる（決まる前の event_at は、一番遅い候補）
        Schema::table('recruitments', function (Blueprint $table) {
            $table->timestamp('date_decided_at')->nullable()->after('event_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruitments', function (Blueprint $table) {
            $table->dropColumn('date_decided_at');
        });
    }
};
