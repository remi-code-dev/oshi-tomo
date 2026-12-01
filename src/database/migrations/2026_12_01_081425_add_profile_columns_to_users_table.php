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
        // Breeze の users マイグレーションは書き換えず、プロフィール用のカラムをここで追加する
        Schema::table('users', function (Blueprint $table) {
            $table->date('birthday')->after('password');
            $table->string('oshi_character', 50)->nullable()->after('birthday');
            $table->text('bio')->nullable()->after('oshi_character');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['birthday', 'oshi_character', 'bio']);
        });
    }
};
