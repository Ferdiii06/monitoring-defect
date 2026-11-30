<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PetunjukSheet implements FromArray, WithTitle, ShouldAutoSize, WithStyles
{
    protected array $wildcardNames;

    public function __construct(array $wildcardNames = [])
    {
        $this->wildcardNames = $wildcardNames;
    }

    public function title(): string
    {
        return 'Petunjuk';
    }

    public function array(): array
    {
        $rows = [
            ['PETUNJUK PENGISIAN TEMPLATE IMPORT DEFECT (BACKUP PLAN GL - IDRECT)'],
            ['Tanggal Pembuatan Template', now()->format('Y-m-d H:i')],
            ['Catatan Penting', 'Template boleh dipakai walau master data berubah; nama yang tidak dikenal atau nonaktif akan ditolak saat import.'],
            ['Batas Baris', 'Maksimal 1000 baris data terisi per sheet.'],
            [],
            ['CARA PENGISIAN'],
            ['1. Isi data hanya pada sheet "Final Assy" dan/atau "Pre Assy". Jangan ubah nama header kolom.'],
            ['2. Jangan mengisi baris contoh di sheet data; mulai isi data langsung dari baris ke-2.'],
            ['3. Kolom Tanggal dan Jam berformat Teks (@). Ketik Tanggal dengan format yyyy-mm-dd (contoh: 2026-11-30) atau dd/mm/yyyy, dan Jam dengan format 24-jam HH:mm (contoh: 13:59 atau 13.59).'],
            ['4. Nama Operator wajib diisi dengan nama GL/Operator yang bertugas.'],
            ['5. Jika Jenis Defect = "Zero Defect": Sub Defect otomatis "-", Jumlah otomatis 0, field kondisional (End, Ditemukan Oleh, No Mesin) dikosongkan.'],
            ['6. Final Assy: Quantity Inspect Type wajib diisi hanya jika Jenis Mobil = MAZDA dan Conveyor mengandung AB6/AB9.'],
            ['7. Final Assy: Pasangan Jenis Mobil dan Conveyor harus sesuai master; validasi pasangan dilakukan saat import.'],
            ['8. Pre Assy: Ditemukan Oleh (Inspektor/Operator) wajib diisi jika bukan Zero Defect. No Mesin wajib diisi jika Carline memiliki mesin aktif dan bukan Zero Defect.'],
            ['9. Dropdown Bertingkat: Pilih kolom induk terlebih dahulu (Jenis Mobil, Jenis Defect, Carline) sebelum memilih kolom anak (Conveyor, Sub-Defect, No Mesin). Template ini dibuat untuk Microsoft Excel desktop (Google Sheets tidak mendukung dropdown OFFSET bertingkat). Unduh ulang template jika master data berubah banyak; template lama tetap bisa dipakai dengan dropdown sesuai master saat template dibuat.'],
            [],
            ['KOLOM YANG TIDAK SELALU DIISI (SEL ABU-ABU)'],
            ['- Sel berwarna abu-abu menandakan kolom tidak perlu diisi untuk baris tersebut; jika terisi, nilainya akan diabaikan saat import.'],
            ['- Quantity Inspect Type (Final Assy): wajib diisi hanya jika Jenis Mobil = MAZDA dan Conveyor mengandung AB6/AB9. Selain itu dikosongkan.'],
            ['- Zero Defect (Final Assy & Pre Assy): artinya tidak ada cacat pada pemeriksaan. Kolom Sub-Defect, Jumlah, END (#), Specification, Actual, Area Ditemukan (Final) serta No Sequence, No Defective Tag, Ditemukan Oleh, No Mesin (Pre) dikosongkan.'],
            [],
            ['CONTOH ISI - FINAL ASSY (Baris 2)'],
            ['Tanggal', 'Jam', 'Shift', 'Nama Operator', 'Jenis Mobil', 'Conveyor', 'Quantity Inspect Type', 'Jenis Defect', 'Jenis Sub-Defect', 'Jumlah', 'Inspect Quantity', 'Nameplate Lama', 'No Defective Tag', 'END (#)', 'Specification', 'Actual', 'Area Ditemukan', 'Job Station', 'Keterangan'],
            ['2026-11-30', '08:30', '1A', 'Budi', 'MAZDA', 'AB6', '67120 - AB6 EXTEND LHD', 'Terdapat Cacat', 'Scratch', 2, 50, 'NP-123', 'TAG-01', 'E12', '10mm', '12mm', 'CK', 'JS-01', 'Contoh catatan'],
            [],
            ['CONTOH ISI - PRE ASSY (Baris 2)'],
            ['Tanggal', 'Jam', 'Shift', 'Nama Operator', 'Carline', 'Area', 'Jenis Defect', 'Jenis Sub-Defect', 'Jumlah', 'Inspect Quantity', 'No Sequence', 'No Defective Tag', 'Ditemukan Oleh', 'No Terminal', 'No Mesin', 'Keterangan'],
            ['2026-11-30', '09:15', '1A', 'Siti', 'K15', 'Cutting', 'Crimping', 'Insulation', 1, 100, 'SEQ-002', 'TAG-02', 'Inspektor', 'T-09', 'MC-01', 'Contoh catatan'],
        ];

        if (!empty($this->wildcardNames)) {
            $rows[] = [];
            $rows[] = ['PERINGATAN NAMA MASTER MENGANDUNG WILDCARD (~, *, ?)'];
            $rows[] = ['Nama berikut mengandung karakter wildcard Excel sehingga dropdown bertingkat untuk nama ini dapat kosong; ketik manual sesuai master (tetap divalidasi saat import): ' . implode(', ', $this->wildcardNames)];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1  => ['font' => ['bold' => true, 'size' => 13]],
            6  => ['font' => ['bold' => true]],
            16 => ['font' => ['bold' => true]],
            17 => ['font' => ['bold' => true]],
            20 => ['font' => ['bold' => true]],
            21 => ['font' => ['bold' => true]],
        ];
    }
}
