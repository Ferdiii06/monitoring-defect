<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('defect_imports', function (Blueprint $table) {
            $table->string('source', 32)->default('excel')->after('file_hash');
        });

        DB::table('defect_imports')->whereNull('source')->update(['source' => 'excel']);

        Schema::table('defects', function (Blueprint $table) {
            $table->string('client_uuid', 36)->nullable()->unique()->after('import_batch_id');
        });
    }

    public function down(): void
    {
        Schema::table('defects', function (Blueprint $table) {
            $table->dropUnique(['client_uuid']);
            $table->dropColumn('client_uuid');
        });

        Schema::table('defect_imports', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
