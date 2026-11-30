<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('defect_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('file_name');
            $table->string('file_hash', 64)->unique();
            $table->string('imported_by');
            $table->unsignedInteger('final_assy_rows')->default(0);
            $table->unsignedInteger('pre_assy_rows')->default(0);
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('defects', function (Blueprint $table) {
            $table->uuid('import_batch_id')->nullable()->after('is_susulan')->index();
        });
    }

    public function down(): void
    {
        Schema::table('defects', function (Blueprint $table) {
            $table->dropIndex(['import_batch_id']);
            $table->dropColumn('import_batch_id');
        });

        Schema::dropIfExists('defect_imports');
    }
};
