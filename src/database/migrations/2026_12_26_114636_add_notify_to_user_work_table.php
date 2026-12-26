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
        // 推しの作品に新しい募集が来たら知らせるか（Issue #57）。作品ごとに選べて、最初は知らせない
        Schema::table('user_work', function (Blueprint $table) {
            $table->boolean('notify')->default(false)->after('work_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_work', function (Blueprint $table) {
            $table->dropColumn('notify');
        });
    }
};
