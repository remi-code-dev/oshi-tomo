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
        // 一緒に行く人を選ぶ（Issue #11）：「行きたい！」への返事を追加する
        Schema::table('recruitment_user', function (Blueprint $table) {
            // pending（返事待ち）・approved（承認）・declined（見送り）
            // 今ある「行きたい！」はまだ返事をしていないので、最初は「返事待ち」にする
            $table->string('status', 20)->default('pending')->after('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruitment_user', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
