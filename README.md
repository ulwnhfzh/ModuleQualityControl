# Quality Management — QC Measurement Tools

Aplikasi internal untuk mengelola alat ukur, data produksi, verifikasi, kalibrasi, tindak lanjut barang NG, notifikasi, dan laporan QC. Aplikasi dibuat dengan Laravel 12, PHP 8.2+, MariaDB/MySQL, Blade, Tailwind CSS, dan Alpine.js.

Panduan ini menjelaskan fitur yang tersedia di menu aplikasi. Untuk pemetaan kolom workbook inventaris dan langkah impornya, lihat [README Data Inventory Alat Ukur](README-DATA-INVENTORY-ALAT-UKUR.md).

## Hak akses

- **Tamu** dapat melihat halaman informasi yang memang dibuka untuk umum. Tamu tidak dapat menambah, mengubah, menghapus, atau mengimpor data.
- **User** yang masuk dapat melihat halaman yang diizinkan untuk akun user dan mengelola profilnya sendiri.
- **Admin** dapat mengelola data, impor/ekspor, akun user, dan pengaturan aplikasi.

> Hak akses setiap halaman ditentukan oleh route aplikasi. Jika menu tidak terlihat, masuklah dengan akun yang memiliki izin untuk fitur tersebut.

## Fitur aplikasi

### 1. Dashboard

Halaman ringkasan untuk melihat kondisi data QC dan alat ukur. Dashboard membantu pengguna membuka informasi utama tanpa mencari setiap tabel satu per satu.

### 2. Data All Produksi

Menyimpan data alat ukur yang digunakan pada divisi produksi. Data dapat ditampilkan menurut tahun, divisi, kategori, dan nama alat.

- Cari data menggunakan filter yang tersedia di halaman.
- Admin dapat menambah, mengubah, dan menghapus data.
- Data bisa diimpor dari workbook melalui halaman impor dan diekspor ke Excel.
- Untuk impor banyak workbook berdasarkan folder kategori, tersedia perintah `data-all-produksi:import-folder`.

### 3. Daftar Induk

Master alat ukur, termasuk nama, kategori, model mesin, maker, nomor seri, tahun, dan jumlah per divisi. Fitur ini menjadi sumber acuan untuk memilih alat pada beberapa form lain.

- Admin dapat mengelola data satu per satu atau mengimpor file sesuai format yang diterima halaman impor.
- Tersedia unduhan template serta ekspor CSV dan PDF.
- Gunakan master ini untuk memperbaiki nama, kategori, atau identitas alat sebelum data dipakai di fitur lain.

### 4. Data NG (Kerusakan)

Mencatat rekap jumlah atau kejadian alat ukur NG per periode. Halaman menampilkan ringkasan dan grafik sesuai filter yang dipilih.

- Admin dapat menambah, mengubah, dan menghapus catatan.
- Data dapat diimpor dari Excel dan diekspor ke Excel atau PDF.
- Judul grafik dapat diubah dari halaman Data NG.

### 5. List Up NG

Daftar tindak lanjut untuk masalah atau alat NG. Fitur ini menyimpan informasi tindak lanjut agar item yang perlu diperiksa, diperbaiki, atau dipantau mudah dilacak.

- Admin dapat membuat, mengubah, mengimpor, dan menghapus item.
- Kategori dapat dikelola dari halaman ini.
- Tersedia ekspor Excel dan PDF.

### 6. Jadwal Verification

Mengelola jadwal dan status verifikasi alat. Tampilan menyediakan pemilihan tahun dan mode jadwal sesuai jenis verifikasi yang dipakai.

- Admin dapat menambah, mengubah, dan menghapus jadwal.
- Status verifikasi dapat dikonfirmasi dan dibuka kembali bila perlu.
- Jadwal dapat diimpor dari workbook atau template yang sesuai, serta diekspor ke Excel dan PDF.
- Notifikasi pengingat dapat memberi tahu admin tentang jadwal yang mendekat atau terlambat.

### 7. List Up Internal Verification

Mengelola daftar verifikasi internal berdasarkan periode. Fitur ini terpisah dari jadwal verifikasi tahunan dan menyediakan tampilan periode serta pencatatan statusnya.

- Admin dapat menambah, mengubah, menghapus, dan mengimpor daftar.
- Tersedia ekspor workbook dan PDF.
- Jenis seperti verifikasi internal, kalibrasi internal, dan QC2 mengikuti halaman atau tab yang disediakan aplikasi.

### 8. Kalibrasi Alat

Kelompok ini menampilkan jadwal kalibrasi berdasarkan jenis alat:

- **Jadwal Kalibrasi:** daftar alat yang perlu dikalibrasi secara eksternal untuk alat kecil.
- **Mesin:** jadwal atau data kalibrasi untuk mesin.
- **Master Kalibrator:** daftar master kalibrator beserta data pendukungnya.

Admin dapat mengelola data, mengimpor workbook, serta mengunduh ekspor Excel atau PDF jika tersedia pada halaman tersebut.

### 9. List Up External Calibration

Daftar pemantauan alat yang dikirim atau diproses melalui kalibrasi eksternal. Aplikasi menyediakan halaman daftar umum, mesin, dan master kalibrator.

- Data dapat ditambahkan, diperbarui, diimpor, diekspor, atau dihapus sesuai jenis daftar.
- Tersedia fungsi scan pada daftar umum untuk membuka data terkait.

### 10. Data Inventory Alat Ukur

Mengelola enam sheet operasional workbook: **SPP**, **KEDATANGAN**, **RETURN PLEASE UPDATE !!**, **REKAP ALAT UKUR**, **MASUK**, dan **KELUAR**.

- **SPP** mencatat permintaan alat dan progres persetujuan serta PO.
- **KEDATANGAN** mencatat penerimaan alat dan detail distribusinya.
- **RETURN PLEASE UPDATE !!** mencatat klaim dan tindak lanjut pengembalian.
- **REKAP ALAT UKUR** menyimpan master dan perhitungan stok akhir.
- **MASUK** dan **KELUAR** mencatat transaksi stok. Keduanya mengambil kode dan detail alat dari REKAP serta memengaruhi stok.
- Admin dapat mengimpor workbook dari menu **Impor Excel** dan mengelola baris melalui halaman sheet.

Workbook sumber juga memiliki sheet grafik. Sheet grafik belum dikelola sebagai data terpisah di aplikasi. Menu IN OUT dan Laporan Harian tidak termasuk fitur aktif.

### 11. Notifikasi

Menampilkan pengingat atau aktivitas yang perlu ditindaklanjuti. Jika tersedia pada item, admin dapat menandai status seperti diproses, selesai, atau batal.

Email pengingat verifikasi dan rekap mingguan berjalan jika alamat penerima dan konfigurasi email sudah diatur serta Laravel Scheduler aktif.

### 12. Reports

Halaman analitik untuk melihat ringkasan dan grafik berdasarkan aktivitas aplikasi. Admin juga dapat mengekspor laporan atau log aktivitas ke Excel/PDF sesuai pilihan yang tersedia.

### 13. Settings

Pengaturan admin, antara lain:

- Membuat, mengubah peran, dan menghapus akun user.
- Mengatur ambang peringatan, tampilan notifikasi, dan warna status verifikasi.
- Mengatur sensitivitas dan penempatan notifikasi pada dashboard/header.

Pengingat email dikirim ke alamat penerima yang diatur di setting `reminder_emails`; bila daftar itu belum diisi, sistem menggunakan akun admin yang memiliki alamat email.

### 14. Profile dan autentikasi

Pengguna dapat masuk/keluar, memperbarui profil, dan memakai fitur pemulihan kata sandi yang tersedia pada halaman login.

## Alur kerja yang umum

1. Siapkan **Daftar Induk** atau **REKAP ALAT UKUR** sebagai sumber data alat.
2. Impor data awal melalui fitur impor yang sesuai. Pastikan workbook memakai sheet dan header yang benar.
3. Kelola jadwal verifikasi atau kalibrasi pada modul terkait.
4. Perbarui status, tindak lanjut, dan transaksi saat pekerjaan berjalan.
5. Gunakan notifikasi dan Reports untuk memantau pekerjaan yang perlu ditindaklanjuti.

Fitur-fitur ini berada dalam aplikasi yang sama, tetapi tidak semua tabel saling mengisi otomatis. Contohnya, MASUK dan KELUAR memakai REKAP ALAT UKUR untuk identitas alat dan perhitungan stok; SPP, KEDATANGAN, dan RETURN dikelola pada sheet masing-masing.

## Menjalankan aplikasi di Windows / XAMPP

### Kebutuhan

- PHP 8.2 atau lebih baru dan Composer.
- MariaDB/MySQL.
- Node.js dan npm untuk membangun aset tampilan.
- Apache XAMPP atau server PHP Laravel.

### Persiapan pertama

Dari folder proyek:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
```

Atur koneksi database pada `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`), lalu jalankan migrasi:

```powershell
php artisan migrate
npm run build
```

Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting; perintah tersebut menghapus tabel dan data.

### Menjalankan

- Dengan XAMPP, hidupkan Apache dan MySQL, lalu buka alamat lokal yang diarahkan ke folder `public` Laravel.
- Untuk pengembangan, jalankan `php artisan serve` di terminal.
- Setelah perubahan kode, bangun ulang aset bila diperlukan dengan `npm run build`.

### Email pengingat terjadwal

Atur koneksi email pada `.env`, penerima pengingat pada Settings, lalu pastikan scheduler Laravel berjalan. Untuk mencoba isi pengingat tanpa mengirim email:

```powershell
php artisan verifikasi:reminders --dry-run
```

Perintah scheduler memeriksa pengingat harian dan rekap mingguan. Pada server produksi, jadwalkan `php artisan schedule:run` melalui Windows Task Scheduler atau gunakan proses scheduler yang sesuai lingkungan server.

## Struktur folder penting

| Folder / file | Kegunaan |
| --- | --- |
| `app/Http/Controllers` | Logika halaman, validasi, dan aksi pengguna |
| `app/Models` | Model tabel database |
| `app/Imports` dan `app/Exports` | Pembacaan dan pembuatan file Excel/PDF |
| `app/Services` | Proses bisnis bersama, seperti impor dan sinkronisasi status |
| `resources/views` | Halaman Blade dan komponen tampilan |
| `routes/web.php` | URL, nama route, dan perlindungan akses |
| `database/migrations` | Pembuatan dan perubahan struktur database |
| `config` | Konfigurasi fitur, termasuk Data Inventory Alat Ukur |

## Catatan impor dan keamanan data

- Selalu cocokkan header workbook dengan template atau petunjuk pada halaman impor.
- Buat salinan file Excel dan database sebelum impor besar atau perubahan skema.
- Opsi **Ganti data yang sebelumnya diimpor** hanya disediakan pada impor yang menampilkan opsi tersebut; baca keterangan sebelum mencentangnya.
- Jangan membagikan file `.env`, kata sandi, atau data pribadi melalui repository.
- Data impor dapat menghasilkan catatan baris yang dilewati; baca pesan hasil impor dan perbaiki sumbernya sebelum mengulang.
