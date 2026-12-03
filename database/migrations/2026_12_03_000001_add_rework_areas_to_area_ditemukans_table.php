<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REWORK_AREAS = ['CK', 'V1', 'V2', 'FC', 'WP', 'RI'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('area_ditemukans')) {
            return;
        }

        $now = now();

        foreach (self::REWORK_AREAS as $name) {
            $exists = DB::table('area_ditemukans')
                ->where('name', $name)
                ->where('kategori', 'Rework')
                ->exists();

            if ($exists) {
                continue;
            }

            $finalAssyTipe = DB::table('area_ditemukans')
                ->where('name', $name)
                ->where('kategori', 'Final Assy')
                ->value('tipe');

            $tipe = in_array($finalAssyTipe, ['internal_defect', 'assembly_defect'], true)
                ? $finalAssyTipe
                : 'internal_defect';

            DB::table('area_ditemukans')->insert([
                'name'       => $name,
                'kategori'   => 'Rework',
                'tipe'       => $tipe,
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Nonaktifkan area REWORK lama (mis. di Final Assy) tanpa menghapus atau mengubah tabel defects
        DB::table('area_ditemukans')
            ->whereRaw('UPPER(name) = ?', ['REWORK'])
            ->where('kategori', '!=', 'Rework')
            ->update([
                'is_active'  => false,
                'updated_at' => $now,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sengaja tidak menghapus data area atau mengaktifkan ulang area legacy secara paksa.
    }
};
