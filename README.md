# NKM Invoice

Aplikasi invoice komersial mandiri untuk CV Nadia Karya Mandiri. Aplikasi ini tidak terhubung ke sistem lain dan tidak mengimpor data eksternal.

## Fitur

- Login khusus Admin, penggantian kata sandi dengan verifikasi kata sandi lama, pembatasan percobaan login, dan pemulihan kata sandi melalui email.
- Admin mengelola profil penjual NKM dan seluruh invoice. Data pelanggan diketik langsung pada setiap invoice, bukan disimpan sebagai daftar pelanggan; data historis invoice tetap dipertahankan.
- Akun Staf lama tidak dapat login; data akun dan invoice historis tetap disimpan.
- Invoice yang belum diterbitkan dapat dilanjutkan dan diubah serta dipratinjau sebagai PDF privat. Saat diterbitkan, invoice mendapat nomor berurutan global dengan prefix dan panjang nomor yang dapat diatur di profil perusahaan.
- Form invoice menampilkan pratinjau langsung, kategori Umum/Jasa/Barang/Proyek, pilihan bahasa Indonesia/English, dan tiga desain (NKM Klasik, Modern, Sederhana). Pilihan tersimpan pada invoice dan digunakan konsisten di halaman, PDF, serta invoice pengganti. Editor menyediakan kolom teks referensi tambahan yang opsional serta satuan seperti ton, rit, atau jam; tidak ada modul pesanan terpisah.
- Invoice yang sudah diterbitkan tidak dapat diedit langsung. Koreksi membuat invoice pengganti setelah persetujuan Admin; pembatalan memerlukan persetujuan dan alasan. Aktivitas dicatat.
- Admin mencatat pembayaran sebagian/lunas dengan nominal, tanggal, referensi, dan catatan. Saldo dihitung dari transaksi pembayaran di server, pembayaran berlebih ditolak, dan pencatatannya memiliki jejak audit.
- Dashboard merangkum draft, invoice aktif, permintaan persetujuan, tagihan terlambat, jatuh tempo tujuh hari ke depan, dan aktivitas terbaru.
- Pengingat email otomatis dijadwalkan pukul 08.00 waktu Jakarta tiga hari sebelum jatuh tempo dan pada tanggal jatuh tempo. Pengingat hanya dikirim satu kali per tahap untuk invoice terbit yang masih bersaldo dan memiliki email pelanggan; hasil dan penerima tercatat.
- Kalkulasi Rupiah dilakukan dan divalidasi di server. Tidak ada pajak atau diskon.
- Cetak tersedia melalui tampilan invoice, sedangkan PDF A4 dapat dipratinjau secara privat sebelum penerbitan dan diunduh setelah diterbitkan; akses memerlukan sesi Admin dan tidak ada tautan berbagi publik. Pengiriman email mencatat penerima dan waktu kirim, dan Admin dapat mengirim ulang dari detail invoice. PDF memuat data penjual/pelanggan, instruksi pembayaran, dan nomor halaman.
- Waktu aplikasi menggunakan `Asia/Jakarta`; tampilan tanggal menggunakan format Indonesia.
- Antarmuka menyediakan mode malam yang mengikuti preferensi sistem pada kunjungan pertama dan mengingat pilihan pengguna di browser; tampilan invoice/PDF dan hasil cetak tetap berwarna putih.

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

Buka `http://localhost:8000`. Perintah pembuatan Admin meminta nama, email, dan kata sandi interaktif; kata sandi minimal 12 karakter tanpa aturan kombinasi karakter, dan tidak ada akun bawaan. Alias kompatibel `php artisan app:create-admin` juga tersedia. Sediakan layanan SMTP untuk pemulihan kata sandi Admin. Konfigurasikan `MAIL_*` di `.env` sebelum menguji alur email.

Periksa kualitas:

```powershell
vendor/bin/pint --test
php artisan test
composer check-platform-reqs
```

## Panduan Admin

1. Masuk dengan akun Admin yang dibuat melalui perintah di atas.
2. Buka **Profil perusahaan** dan isi nama, alamat, kontak, logo, serta informasi pembayaran.
3. Saat membuat invoice, ketik nama, alamat, email, dan nomor telepon pelanggan. Informasi tersebut disimpan pada invoice itu saja dan dapat berbeda untuk invoice berikutnya. Ketik referensi tambahan jika diperlukan dan isi satuan untuk setiap rincian pekerjaan.
4. Pilih bahasa invoice (Indonesia atau English), tampilan, dan periksa pratinjau langsung atau **Pratinjau PDF**. Unduh PDF final tersedia setelah invoice diterbitkan.
5. Simpan sementara untuk dilanjutkan nanti. Periksa tanggal, batas pembayaran, jumlah, satuan, harga, syarat, dan catatan.
6. Terbitkan setelah profil perusahaan dan rincian benar. Invoice terbit mendapat nomor berurutan dan tidak dapat diubah. Pada detail invoice gunakan **Cetak** atau **Unduh PDF**.
7. Catat setiap pembayaran yang diterima pada detail invoice. Nominal pembayaran tidak boleh melebihi saldo; sistem memperbarui status dan sisa pembayaran secara otomatis. Email pengingat terjadwal dikirim hanya untuk invoice yang belum lunas.
8. Tinjau permintaan koreksi/pembatalan pada **Persetujuan**; persetujuan koreksi membuat draft pengganti.

## Persyaratan dan langkah produksi

Versi lokal yang diperiksa saat penyiapan: PHP 8.3.30, Composer 2.9.4, MySQL 8.4.3 (service lokal berjalan). Laravel 13 memerlukan PHP 8.3+. Plan dan konfigurasi Hostinger aktual belum diverifikasi; sebelum deployment, konfirmasi dukungan PHP 8.3+, ekstensi PHP yang dibutuhkan, dan versi MySQL/MariaDB dengan Hostinger. Pastikan Composer dependencies dipasang menggunakan `composer install --no-dev --optimize-autoloader` pada lingkungan build yang kompatibel.

Sebelum produksi:

1. Siapkan database MySQL/MariaDB terpisah khusus aplikasi ini. Atur document root domain ke folder `public`; jangan paparkan root project, `.env`, storage privat, atau dump backup.
2. Buat `.env` produksi dari `.env.example` secara aman. Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://invoice.nkmfinanceoffice.com`, `SESSION_SECURE_COOKIE=true`, kredensial database dan SMTP yang terpisah; jangan commit atau masukkan rahasia ke log.
3. Buat `APP_KEY` unik, jalankan `php artisan migrate --force`, `php artisan storage:link`, dan `php artisan optimize`. Uji login, reset email, unggah logo, PDF, izin direktori, dan HTTPS di staging.
4. **Rencana backup dan pemulihan:** jadwalkan backup harian database dan `storage/app/public` (termasuk logo) memakai fasilitas backup hosting atau proses operasional yang disetujui. Simpan backup terenkripsi di luar document root dan server produksi, batasi aksesnya, serta tetapkan retensi (misalnya 30 hari). Jangan simpan dump di `public` atau commit ke repository. Sebelum migrasi produksi, buat backup baru.
5. Untuk backup MySQL/MariaDB manual, dari `cmd.exe` jalankan `mysqldump --single-transaction --routines --triggers -u DB_USER -p DB_NAME > C:\secure-backups\nkm-invoice.sql` setelah mengganti nilai contoh dengan akun dan database yang benar. Opsi `-p` meminta kata sandi secara interaktif; jangan menaruh kata sandi di command atau log. Backup direktori `storage/app/public` pada waktu yang sama.
6. Untuk pemulihan, hentikan sementara aplikasi, pulihkan dump ke database yang dituju dengan `mysql -u DB_USER -p DB_NAME < C:\secure-backups\nkm-invoice.sql`, lalu pulihkan berkas storage yang sesuai. Uji pemulihan terlebih dahulu pada database terisolasi dan verifikasi login, invoice, logo, serta PDF sebelum mengarahkan aplikasi produksi ke hasil pemulihan.
7. Atur SMTP untuk pengiriman invoice/pengingat dan reset kata sandi. Pada hosting, buat cron job yang menjalankan `php artisan schedule:run` setiap menit dari direktori aplikasi; jadwal Laravel mengirim pengingat pada pukul 08.00 `Asia/Jakarta`. Pastikan scheduler dan zona waktu server teruji.
8. Sesuai keputusan pemilik, aplikasi tidak menyediakan tautan PDF publik. Pahami risiko kehilangan data sebelum mengoperasikan aplikasi produksi.
9. Deploy hanya setelah persetujuan eksplisit pemilik. Jangan mengubah DNS atau mengunggah aplikasi ke Hostinger sebelum persetujuan tersebut.

## Keputusan bisnis awal

Nomor berurutan tanpa reset tahunan dengan prefix dan padding yang dapat diatur Admin; IDR; tanpa pajak/diskon; jatuh tempo bawaan 14 hari yang dapat diubah per invoice; hanya Admin yang dapat masuk dan mengelola aplikasi; pembayaran sebagian dicatat sebagai transaksi; reminder dikirim tiga hari sebelum dan pada tanggal jatuh tempo; koreksi/pembatalan perlu persetujuan Admin dan alasan tercatat; PDF privat untuk Admin yang login dan tidak ada tautan publik. Invoice ini bukan Faktur Pajak/e-Faktur.
