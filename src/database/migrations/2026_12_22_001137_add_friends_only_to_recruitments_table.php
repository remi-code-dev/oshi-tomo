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
        // 募集の公開範囲（Issue #15）。true なら「友達だけ」（お互いにフォローしている人だけ見られる）
        // 今ある募集は、全部「全員」（false）のまま
        Schema::table('recruitments', function (Blueprint $table) {
            $table->boolean('friends_only')->default(false)->after('max_age');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruitments', function (Blueprint $table) {
            $table->dropColumn('friends_only');
        });
    }
};
