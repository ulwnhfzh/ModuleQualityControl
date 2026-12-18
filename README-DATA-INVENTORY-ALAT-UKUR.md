# Panduan Data Inventory Alat Ukur

Panduan rinci untuk fitur **Data Inventory Alat Ukur**. Ringkasan seluruh modul aplikasi ada di [README utama](README.md).

## Sheet yang digunakan

Fitur ini mengelola enam sheet operasional workbook:

| Sheet Excel | Kegunaan di aplikasi |
| --- | --- |
| `SPP` | Permintaan barang dan tahapan persetujuan/PO |
| `KEDATANGAN` | Penerimaan, distribusi, dan jadwal pengecekan alat |
| `RETURN PLEASE UPDATE !!` | Klaim, catatan NG, tindakan, dan riwayat pengembalian |
| `REKAP ALAT UKUR` | Data induk alat dan ringkasan stok |
| `MASUK` | Transaksi stok masuk |
| `KELUAR` | Transaksi stok keluar, departemen, dan penerima |

Workbook sumber juga memuat empat sheet grafik: `GRAFIK SPP 2026`, `GRAFIK SPP 2025`, `GRAFIK KEDATANGAN 2026`, dan `GRAFIK KEDATANGAN 2025`. Grafik tersebut belum menjadi data yang dapat dikelola atau diimpor melalui fitur ini. Sheet `IN OUT` tidak digunakan.

## Isi tiap sheet

### SPP

Kolom dasar mencatat tahun, status SPP, nama/type/ukuran alat, nama dan nomor part, proses, status order, shop, jumlah, order, maker, dan nomor SPP. Kolom berikutnya mengelompokkan tanggal progres tanda tangan SPP dan progres pembuatan PO, termasuk status, kuantitas, tanggal penerimaan, catatan, dan status order akhir. Header progres ditampilkan bertingkat untuk mengikuti workbook.

`STATUS SPP` menyediakan pilihan `OPEN`, `REVISE`, `CLOSED`, `CANCEL`, `PROGRESS`, dan `PENDING`. Warna seluruh baris mengikuti legenda workbook: putih, pink, biru, kuning, oranye, dan ungu keabu-abuan. Data SPP baru dimulai dengan status `OPEN`; admin dapat mengubahnya kapan saja.

### KEDATANGAN

Mencatat tanggal diterima, nomor SPP, identitas alat, maker, departemen, tanggal distribusi ke produksi, catatan, klasifikasi, dan periode pengecekan. Kolom Januari sampai Desember menyimpan jadwal/nilai bulanan sesuai baris periode pada workbook.

### RETURN PLEASE UPDATE !!

Mencatat identitas alat, tanggal terima pertama dan tanggal klaim, shop, JGM, catatan NG, tindakan, PIC, lalu tanggal dan catatan untuk pengembalian kedua dan ketiga.

### REKAP ALAT UKUR, MASUK, dan KELUAR

REKAP menyimpan kode alat, nama, kategori, tipe, ukuran, nomor seri/registrasi/order, dan stok awal. MASUK dan KELUAR memilih kode alat dari REKAP; informasi alat terkait terisi dari master. Nilai transaksi masuk/keluar dipakai untuk menghitung stok akhir pada REKAP.

SPP, KEDATANGAN, dan RETURN merupakan daftar operasional masing-masing; datanya tidak otomatis membuat transaksi stok.

## Cara impor melalui aplikasi

1. Masuk dengan akun admin.
2. Buka dropdown **Data Inventory Alat Ukur**, lalu pilih **Impor Excel**.
3. Pilih workbook `.xlsx` atau `.xls` sesuai file sumber.
4. Jika ingin memuat ulang hasil impor sebelumnya, centang **Ganti data yang sebelumnya diimpor**. Opsi ini menghapus baris impor lama dengan penanda sumber impor dan mempertahankan input manual.
5. Mulai impor, lalu periksa jumlah baris dan catatan impor pada halaman hasil.

Impor membaca nama sheet dan kolom menurut workbook. Pertahankan nama sheet persis, termasuk tanda baca, dan jangan menghapus/menukar kolom. Buat cadangan file dan database sebelum impor besar.

## Cara impor melalui terminal

Jalankan dari folder proyek:

```powershell
php artisan data-inventory-alat-ukur:import "C:\path\DATA INVENTORY ALAT UKUR.xlsx"
```

Secara default, impor memperbarui data dari sumber dan tidak menghapus catatan manual. Tambahkan `--fresh` bila memang ingin menghapus hasil impor sebelumnya sebelum memuat ulang:

```powershell
php artisan data-inventory-alat-ukur:import "C:\path\DATA INVENTORY ALAT UKUR.xlsx" --fresh
```

## Database dan struktur kode

Pastikan layanan MariaDB/MySQL aktif dan koneksi `.env` benar. Terapkan migrasi sebelum impor atau membuka halaman:

```powershell
php artisan migrate
```

Tabel khusus fitur: `spp`, `kedatangan`, `return_please_update`, `rekap_alat_ukur`, `masuk`, dan `keluar`. Tabel `masuk` dan `keluar` memakai kode alat pada `rekap_alat_ukur`.

File utama berada di `config/DataInventoryAlatUkur.php`, `app/Services/DataInventoryAlatUkur/InventoryImporter.php`, `app/Models/DataInventoryAlatUkur`, `app/Http/Controllers/DataInventoryAlatUkur`, dan `resources/views/DataInventoryAlatUkur`. Ejaan huruf besar/kecil nama folder `DataInventoryAlatUkur` harus dipertahankan.
