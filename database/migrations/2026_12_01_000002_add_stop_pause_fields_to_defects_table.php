<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('defects', function (Blueprint $table) {
            $table->timestamp('waktu_stop')->nullable()->after('waktu_out');
            $table->unsignedInteger('durasi_jeda_detik')->default(0)->after('waktu_stop');
        });
    }

    public function down(): void
    {
        Schema::table('defects', function (Blueprint $table) {
            $table->dropColumn(['waktu_stop', 'durasi_jeda_detik']);
        });
    }
};
