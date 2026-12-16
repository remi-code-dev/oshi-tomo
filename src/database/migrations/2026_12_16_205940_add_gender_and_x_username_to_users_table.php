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
        // プロフィール（Issue #10）：性別と X のユーザー名を追加する
        Schema::table('users', function (Blueprint $table) {
            // female（女性）・male（男性）・other（その他）・no_answer（答えない）
            // 今いるユーザーは選んでいないので、最初は「答えない」にする
            $table->string('gender', 20)->default('no_answer')->after('bio');
            // X のユーザー名（@ のあとの部分だけ。X の決まりで最大15文字）。URL は表示するときに組み立てる
            $table->string('x_username', 15)->nullable()->after('gender');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['gender', 'x_username']);
        });
    }
};
