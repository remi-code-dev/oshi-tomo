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
        // 募集の条件（Issue #37）。どれも NULL なら「指定なし」で、誰でも「行きたい！」を押せる
        Schema::table('recruitments', function (Blueprint $table) {
            $table->string('target_gender')->nullable()->after('capacity'); // female か male
            $table->unsignedTinyInteger('min_age')->nullable()->after('target_gender');
            $table->unsignedTinyInteger('max_age')->nullable()->after('min_age');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruitments', function (Blueprint $table) {
            $table->dropColumn(['target_gender', 'min_age', 'max_age']);
        });
    }
};
