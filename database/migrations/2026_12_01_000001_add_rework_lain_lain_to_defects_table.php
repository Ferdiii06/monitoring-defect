<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('defects', function (Blueprint $table) {
            $table->string('jenis_sub_defect')->nullable()->change();
            $table->string('rework_lain_lain', 255)->nullable()->after('jenis_sub_defect');
        });
    }

    public function down(): void
    {
        Schema::table('defects', function (Blueprint $table) {
            $table->dropColumn('rework_lain_lain');
        });
    }
};
