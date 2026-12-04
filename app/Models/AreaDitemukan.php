<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AreaDitemukan extends Model
{
    use HasFactory;

    // Tipe Area Ditemukan (Revisi IDRECT Batch 1: hanya 2 nilai valid)
    public const TIPE_INTERNAL_DEFECT = 'internal_defect';
    public const TIPE_ASSEMBLY_DEFECT = 'assembly_defect';

    // Kategori Area Ditemukan
    public const KATEGORI_FINAL_ASSY = 'Final Assy';
    public const KATEGORI_PRE_ASSY = 'Pre Assy';
    public const KATEGORI_REWORK = 'Rework';

    // Konstanta legacy (HANYA untuk backward-compatibility replikasi migration lama yang sudah Ran dan legacy tests)
    public const TIPE_PRE_ASSY = 'Pre Assy';
    public const TIPE_INSPEKSI = 'inspeksi';
    public const TIPE_ASSEMBLY = 'assembly';
    public const TIPE_BELUM_DIKLASIFIKASI = 'belum_diklasifikasi';
    public const REPORT_OPERATOR = 'operator';
    public const REPORT_INSPEKTOR = 'inspektor';
    public const REPORT_INSPEKSI = 'inspeksi';
    public const REPORT_ASSEMBLY = 'assembly';
    public const REPORT_REWORK = 'rework';
    public const REPORT_BELUM_DIKLASIFIKASI = 'belum_diklasifikasi';

    protected $table = 'area_ditemukans';

    protected $fillable = [
        'name',
        'kategori',
        'is_active',
        'tipe',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::saving(function ($area) {
            // 1. Normalisasi kategori: Final Assy, Pre Assy, atau Rework
            $normKat = strtolower(trim((string) $area->kategori));
            if (in_array($normKat, ['pre assy', 'pre_assy', 'pre-assy'], true)) {
                $area->kategori = self::KATEGORI_PRE_ASSY;
            } elseif ($normKat === 'rework') {
                $area->kategori = self::KATEGORI_REWORK;
            } else {
                $area->kategori = self::KATEGORI_FINAL_ASSY;
            }

            // 2. Pre Assy dan Rework selalu diset internal_defect (tipe hanya digunakan di Final Assy)
            if (in_array($area->kategori, [self::KATEGORI_PRE_ASSY, self::KATEGORI_REWORK], true)) {
                $area->tipe = self::TIPE_INTERNAL_DEFECT;
            } else {
                // Final Assy: wajib salah satu dari assembly_defect atau internal_defect (default internal_defect)
                $normTipe = strtolower(trim((string) $area->tipe));
                if (in_array($normTipe, [self::TIPE_ASSEMBLY_DEFECT, 'assembly'], true)) {
                    $area->tipe = self::TIPE_ASSEMBLY_DEFECT;
                } else {
                    $area->tipe = self::TIPE_INTERNAL_DEFECT;
                }
            }
        });
    }

    /**
     * Accessor agar $area->kategori selalu mengembalikan Final Assy, Pre Assy, atau Rework.
     */
    public function getKategoriAttribute($value): string
    {
        $norm = strtolower(trim((string) $value));
        if (in_array($norm, ['pre assy', 'pre_assy', 'pre-assy'], true)) {
            return self::KATEGORI_PRE_ASSY;
        }
        if ($norm === 'rework') {
            return self::KATEGORI_REWORK;
        }
        return self::KATEGORI_FINAL_ASSY;
    }

    /**
     * Helper: Daftar nama area bertipe assembly_defect (default kategori Final Assy).
     *
     * @return array<int, string>
     */
    public static function assemblyNames(?string $kategori = self::KATEGORI_FINAL_ASSY): array
    {
        $query = static::where('tipe', self::TIPE_ASSEMBLY_DEFECT);
        if ($kategori !== null) {
            $query->where('kategori', $kategori);
        }

        return $query->pluck('name')->toArray();
    }

    /**
     * Helper: Daftar nama area bertipe internal_defect (default kategori Final Assy).
     *
     * @return array<int, string>
     */
    public static function internalNames(?string $kategori = self::KATEGORI_FINAL_ASSY): array
    {
        $query = static::where('tipe', self::TIPE_INTERNAL_DEFECT);
        if ($kategori !== null) {
            $query->where('kategori', $kategori);
        }

        return $query->pluck('name')->toArray();
    }

    /**
     * Helper statis: Resolve tipe area berdasarkan nama area dan kategori.
     * Mengembalikan internal_defect jika nama NULL atau tidak ditemukan di DB.
     */
    public static function resolveTipeByName(?string $name, string $kategori = self::KATEGORI_FINAL_ASSY): string
    {
        if (empty($name)) {
            return self::TIPE_INTERNAL_DEFECT;
        }

        $area = static::where('name', trim($name))
            ->where('kategori', $kategori)
            ->first();
        if ($area && $area->tipe === self::TIPE_ASSEMBLY_DEFECT) {
            return self::TIPE_ASSEMBLY_DEFECT;
        }

        return self::TIPE_INTERNAL_DEFECT;
    }

    /**
     * Scope untuk Area yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk Area bertipe Internal Defect.
     */
    public function scopeInternalDefect($query)
    {
        return $query->where('tipe', self::TIPE_INTERNAL_DEFECT);
    }

    /**
     * Scope untuk Area bertipe Assembly Defect.
     */
    public function scopeAssemblyDefect($query)
    {
        return $query->where('tipe', self::TIPE_ASSEMBLY_DEFECT);
    }

    /**
     * Scope untuk kategori Pre Assy.
     */
    public function scopePreAssy($query)
    {
        return $query->where('kategori', self::KATEGORI_PRE_ASSY);
    }

    /**
     * Scope untuk kategori Final Assy.
     */
    public function scopeFinalAssy($query)
    {
        return $query->where('kategori', self::KATEGORI_FINAL_ASSY);
    }

    /**
     * Scope untuk kategori Rework.
     */
    public function scopeRework($query)
    {
        return $query->where('kategori', self::KATEGORI_REWORK);
    }

    /**
     * Relasi ke Defect berdasarkan nama area.
     */
    public function defects()
    {
        return $this->hasMany(Defect::class, 'area_ditemukan', 'name');
    }
}
