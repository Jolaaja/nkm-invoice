# NKM Invoice

Aplikasi invoice komersial mandiri untuk CV Nadia Karya Mandiri. Aplikasi ini tidak terhubung ke sistem lain dan tidak mengimpor data eksternal.

## Fitur

- Login akun per staf, peran Admin/Staf, pembatasan percobaan login, penonaktifan akun, dan pemulihan kata sandi melalui email.
- Admin mengelola akun staf dan profil penjual NKM.
- Staf mengelola pelanggan dan invoice miliknya; Admin dapat mengakses seluruh invoice.
- Draft dapat disunting. Penerbitan membuat nomor berurutan global `NKM/INV/0001`, `NKM/INV/0002`, dan seterusnya.
- Form draft menampilkan pratinjau invoice langsung yang mengikuti pilihan pelanggan, tanggal, rincian item, dan catatan; pada layar kecil tersedia tampilan Form/Pratinjau.
- Invoice terbit tidak dapat diedit. Koreksi membuat draft pengganti setelah persetujuan Admin; pembatalan memerlukan persetujuan dan alasan. Aktivitas disimpan.
- Kalkulasi Rupiah dilakukan dan divalidasi di server. Tidak ada pajak atau diskon.
- Unduh dan tampilan PDF hanya melalui sesi login. PDF A4 memiliki data penjual/pelanggan, instruksi pembayaran, dan nomor halaman.
- Waktu aplikasi menggunakan `Asia/Jakarta`; tampilan tanggal menggunakan format Indonesia.

## Menjalankan lokal

Persyaratan: PHP 8.3+, Composer 2.9+, ekstensi `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `dom`, `fileinfo`, dan `gd` (untuk unggah logo). SQLite dipakai untuk pengembangan awal agar tidak memerlukan kredensial database.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan nkm-invoice:create-admin
php artisan storage:link
php artisan serve
```

Buka `http://localhost:8000`. Perintah pembuatan Admin meminta nama, email, dan kata sandi interaktif; kata sandi minimal 12 karakter tanpa aturan kombinasi karakter, dan tidak ada akun bawaan. Alias kompatibel `php artisan app:create-admin` juga tersedia. Sediakan layanan SMTP untuk email pemulihan dan undangan akun staf. Konfigurasikan `MAIL_*` di `.env` sebelum menguji alur email.

Periksa kualitas:

```powershell
vendor/bin/pint --test
php artisan test
composer check-platform-reqs
```

## Panduan Admin

1. Masuk dengan akun Admin yang dibuat melalui perintah di atas.
2. Buka **Profil perusahaan** dan isi nama, alamat, kontak, logo, serta informasi pembayaran.
3. Buka **Akun staf** untuk membuat akun. Tautan penetapan kata sandi dikirim ke alamat staf; gunakan SMTP yang terkonfigurasi.
4. Tinjau permintaan koreksi/pembatalan pada **Persetujuan**. Persetujuan koreksi membuat draft pengganti; periksa dan terbitkan draft itu setelah perubahan diselesaikan.
5. Atur backup database dan berkas logo sesuai bagian produksi sebelum menyimpan data riil.

## Panduan Staf

1. Masuk dengan akun pribadi. Jika baru dibuat, atur kata sandi melalui tautan email.
2. Tambahkan pelanggan di **Pelanggan**, lalu pilih pelanggan saat membuat invoice.
3. Simpan draft untuk dilanjutkan nanti. Periksa tanggal, jatuh tempo, kuantitas, harga, syarat, dan catatan.
4. Terbitkan setelah profil perusahaan dan rincian benar. Invoice terbit mendapat nomor berurutan dan tidak dapat diubah.
5. Unduh PDF atau buka tampilan PDF untuk mencetak. Untuk koreksi/pembatalan, kirim permintaan dengan alasan; Admin akan meninjau.

## Persyaratan dan langkah produksi

Versi lokal yang diperiksa saat penyiapan: PHP 8.3.30, Composer 2.9.4, MySQL 8.4.3 (service lokal berjalan). Laravel 13 memerlukan PHP 8.3+. Plan dan konfigurasi Hostinger aktual belum diverifikasi; sebelum deployment, konfirmasi dukungan PHP 8.3+, ekstensi PHP yang dibutuhkan, dan versi MySQL/MariaDB dengan Hostinger. Pastikan Composer dependencies dipasang menggunakan `composer install --no-dev --optimize-autoloader` pada lingkungan build yang kompatibel.

Sebelum produksi:

1. Siapkan database MySQL/MariaDB terpisah khusus aplikasi ini. Atur document root domain ke folder `public`; jangan paparkan root project, `.env`, storage privat, atau dump backup.
2. Buat `.env` produksi dari `.env.example` secara aman. Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://invoice.nkmfinanceoffice.com`, `SESSION_SECURE_COOKIE=true`, kredensial database dan SMTP yang terpisah; jangan commit atau masukkan rahasia ke log.
3. Buat `APP_KEY` unik, jalankan `php artisan migrate --force`, `php artisan storage:link`, dan `php artisan optimize`. Uji login, reset email, unggah logo, PDF, izin direktori, dan HTTPS di staging.
4. Atur backup terenkripsi dan terjadwal untuk database dan `storage/app/public` (logo), simpan di lokasi terpisah, batasi retensi, dan uji pemulihan. Tidak ada data invoice/PDF pelanggan yang dapat diakses melalui tautan publik.
5. Deploy hanya setelah persetujuan eksplisit pemilik. Jangan mengubah DNS atau mengunggah aplikasi ke Hostinger sebelum persetujuan tersebut.

## Keputusan bisnis awal

Nomor berurutan tanpa reset tahunan; IDR; tanpa pajak/diskon; jatuh tempo bawaan 14 hari yang dapat diubah per invoice; staf hanya mengelola invoice sendiri dan dapat menerbitkan tanpa persetujuan; koreksi/pembatalan perlu persetujuan Admin dan alasan tercatat; PDF hanya untuk pengguna login. Invoice ini bukan Faktur Pajak/e-Faktur.
