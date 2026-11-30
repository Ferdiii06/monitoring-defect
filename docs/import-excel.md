# Panduan Import Excel (Backup Plan Input GL - IDRECT)

## Kapan Fitur Ini Dipakai
Fitur ini digunakan ketika **server/web IDRECT mati atau tidak dapat diakses**, sehingga GL/Operator mencatat laporan defect secara manual menggunakan template Excel. Setelah server pulih, **Admin** meng-import file Excel tersebut ke IDRECT.

> **CATATAN PENTING:**  
> Unduh dan simpan salinan template Excel resmi dari menu **Import Excel** selagi server hidup. Salinan template lama tetap dapat dipakai meskipun master data berubah, selama nama master data yang diisikan masih terdaftar dan aktif di IDRECT (dropdown pada template lama mengikuti master saat template dibuat; unduh ulang template jika master berubah banyak seperti carline atau mesin baru).  
> Template ini menggunakan **dropdown bertingkat** (`OFFSET` + `INDEX/MATCH`) yang dibuat untuk **Microsoft Excel desktop** (Google Sheets tidak mendukung rumus data validation tersebut). Pilih kolom induk terlebih dahulu (`Jenis Mobil`, `Jenis Defect`, `Carline`) sebelum memilih kolom anak (`Conveyor`, `Jenis Sub-Defect`, `No Mesin`).

---

## Cara Mengisi Template (Untuk GL / Operator)
1. Buka file template dan baca sheet **Petunjuk** terlebih dahulu.
2. Isi data hanya pada sheet **Final Assy** dan/atau **Pre Assy**, mulai dari **baris ke-2** (jangan ubah nama header).
3. Batas maksimal pengisian adalah **1000 baris terisi** per sheet.
4. Format wajib:
   - **Tanggal** (kolom berformat Teks `@`): ketik `yyyy-mm-dd` (contoh: `2026-11-30`), `dd/mm/yyyy`, `d/m/yyyy`, atau `dd-mm-yyyy`, tidak boleh di masa depan.
   - **Jam** (kolom berformat Teks `@`): ketik format 24 jam `HH:mm` (contoh: `13:59`), `H:mm`, `HH.mm`, `H.mm`, atau `HH:mm:ss`.
   - **Shift**: `1A`, `1B`, `2A`, atau `2B`.
   - **Nama Operator**: wajib diisi nama GL/Operator.
5. Aturan kondisional:
   - **Zero Defect**: Sub-Defect otomatis `-`, Jumlah otomatis `0`, field kondisional (`END (#)`, `Ditemukan Oleh`, `No Mesin`) dikosongkan.
   - **Final Assy — MAZDA + AB6/AB9**: kolom `Quantity Inspect Type` wajib diisi sesuai master.
   - **Pre Assy**: `Ditemukan Oleh` (`Inspektor` / `Operator`) wajib diisi jika bukan Zero Defect; `No Mesin` wajib diisi jika Carline memiliki mesin aktif.

### Kolom yang Tidak Selalu Diisi (Sel Abu-Abu)
- **Arti Sel Abu-Abu**: Di template Excel, sel yang otomatis berubah abu-abu menandakan kolom tersebut **tidak perlu diisi** untuk baris itu. Jika tetap diisi, sistem akan mengabaikannya dan memunculkan **peringatan "diabaikan"** di halaman preview (tidak memblokir simpan).
- **Quantity Inspect Type (Final Assy)**: Wajib diisi hanya jika `Jenis Mobil = MAZDA` dan `Conveyor` mengandung `AB6`/`AB9`. Selain itu kosongkan.
- **Zero Defect**: Menandakan tidak ada cacat. Kolom Sub-Defect, Jumlah, `END (#)`, `Specification`, `Actual`, `Area Ditemukan` (Final Assy) serta `No Sequence`, `No Defective Tag`, `Ditemukan Oleh`, `No Mesin` (Pre Assy) dikosongkan.

---

## Cara Import (Untuk Admin)
1. Buka menu **Import Excel** (`/admin/import-excel`).
2. Pilih file `.xlsx` atau `.xls` (maksimal **2 MB**), lalu klik **Upload & Preview**.
3. Periksa ringkasan valid/error/peringatan:
   - **Error**: Jika ada minimal 1 error, tombol Simpan tidak aktif dan **tidak ada baris yang disimpan**.
   - **Peringatan Duplikat**: Hanya informasi jika data mirip dengan baris lain atau data yang sudah ada di database; tetap dapat disimpan.
4. Klik **Simpan** dan konfirmasi. Sistem akan memvalidasi ulang file, menyimpan seluruh data dalam satu transaksi, dan mencatat riwayat di `ActivityLog`.
5. File yang sama (berdasarkan hash SHA-256) tidak dapat di-import dua kali.

---

## Arti Pesan Error Umum
- **Header kolom tidak ditemukan**: Nama header di baris 1 diubah atau dihapus.
- **Pasangan Jenis Mobil + Conveyor / Jenis Defect + Sub-Defect tidak valid**: Nilai tidak cocok dengan pasangan di master data.
- **Area / No Mesin tidak aktif**: Master data berstatus nonaktif di IDRECT.
- **Sel mengandung karakter formula**: Sel diawali `=`, `+`, `@`, atau `-` yang diikuti teks lain (hanya `-` tunggal yang diizinkan).
