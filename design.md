# NKM Invoice — Design Direction

Dokumen ini menjadi acuan visual aplikasi mandiri NKM Invoice. Aplikasi ditujukan untuk staf CV Nadia Karya Mandiri yang membuat, menerbitkan, dan mencetak invoice komersial melalui ponsel, tablet, atau desktop.

## Arah visual

**Premium, tenang, tepercaya, dan praktis.** Gunakan hijau hutan sebagai identitas dan penanda aksi, latar hijau pucat agar layar terasa ringan, serta banyak ruang putih untuk menjaga fokus pada nominal dan status invoice. Hindari ornamen berlebihan, gradien mencolok, dan penggunaan warna aksen sebagai dekorasi tanpa fungsi.

Invoice adalah dokumen bisnis, bukan dashboard: tampilkan informasi secara teratur, mudah dipindai, dan tetap jelas saat dicetak hitam-putih.

## Palet warna

| Token | Hex | Penggunaan |
| --- | --- | --- |
| `--green` | `#176247` | Warna merek, tombol utama, tautan, judul/garis invoice, dan total akhir |
| `--green-dark` | `#104C36` | Hover tombol utama dan aksen gelap |
| `--ink` | `#18251F` | Teks utama, judul, dan nominal |
| `--muted` | `#68766F` | Keterangan, metadata, teks sekunder |
| `--line` | `#E2E9E5` | Garis pemisah dan batas komponen |
| `--paper` | `#FFFFFF` | Kartu, form, pratinjau, dan dokumen invoice |
| `--wash` | `#F5F8F6` | Latar aplikasi yang lembut |
| `--mint` | `#EAF4EF` | Tombol sekunder, ikon, dan sorotan hijau ringan |
| `--amber` | `#996113` | Peringatan dan status yang memerlukan perhatian |
| `--red` | `#A63D39` | Kesalahan, pembatalan, dan tindakan destruktif |
| `--focus` | `#78B49A` | Indikator fokus keyboard yang terlihat |

### Warna status

- **Diterbitkan:** teks hijau `#22623C` di atas latar `#E6F4EA`.
- **Belum diterbitkan:** teks slate `#576674` di atas latar `#EEF1F4`.
- **Menunggu persetujuan:** teks amber `#865915` di atas latar `#FFF3DA`.
- **Dibatalkan:** teks merah `#983B35` di atas latar `#FDECEB`.
- **Digantikan:** teks ungu `#68479A` di atas latar `#F0EAFA`.

Jangan menyampaikan status hanya dengan warna: sertakan label teks yang jelas.

## Tipografi dan angka

- Gunakan **Inter** dengan fallback `ui-sans-serif`, system UI, dan sans-serif.
- Gunakan bobot 400–500 untuk isi, 650–750 untuk kontrol, dan 750–850 untuk judul serta nominal penting.
- Judul halaman memakai skala responsif; isi utama nyaman dibaca pada ukuran sekitar 15–16 px.
- Rupiah ditulis konsisten dengan pemisah ribuan Indonesia, misalnya **Rp 12.500.000**.
- Pada daftar invoice, dahulukan nomor dokumen, pelanggan, tanggal, status, dan total. Rata kanan nominal agar angka mudah dibandingkan.

## Tata letak aplikasi

### Navigasi global

- Gunakan panel navigasi tetap di sisi kiri pada desktop, berlatar putih dengan logo blok hijau, nama **NKM**, dan label kecil **INVOICE OFFICE**.
- Navigasi menampilkan Beranda dan Invoice, serta Profil perusahaan dan Persetujuan khusus Admin. Halaman aktif diberi penanda yang jelas.
- Di tablet dan ponsel, panel navigasi menjadi menu samping yang dapat dibuka dan ditutup; sediakan latar penutup dan dukungan tombol Escape.
- Tampilkan nama akun, peran, dan tombol keluar di bagian bawah navigasi.
- Header halaman berisi nama bagian; tampilkan tombol **Buat invoice** di halaman yang tidak memiliki tombol utama yang sama.

### Beranda

- Sapaan, penjelasan singkat, dan tombol utama **Buat invoice** berada di area pertama yang terlihat.
- Gunakan kartu ringkasan konsep, invoice diterbitkan, dan permintaan yang perlu ditinjau.
- Sediakan jalur cepat untuk membuat dan mencari invoice.
- Peringatan profil perusahaan yang belum lengkap tampil jelas tetapi tidak mendominasi layar.

### Riwayat invoice

- Sediakan pencarian, filter status, dan filter tanggal dengan kontrol yang mudah dijangkau.
- Pada desktop gunakan tabel yang ringkas dengan header lembut dan baris yang lapang.
- Pada ponsel, ubah setiap invoice menjadi kartu bertumpuk: nomor/status di bagian atas, lalu pelanggan, tanggal, total, dan tindakan.
- Aksi yang sering dipakai (buka, unduh PDF) terlihat jelas; tindakan koreksi/pembatalan tidak disamarkan sebagai aksi biasa.

### Form dan pratinjau invoice

- Desktop lebar: editor dan pratinjau berdampingan; editor sedikit lebih sempit daripada lembar pratinjau.
- Tablet dan ponsel: gunakan pilihan tab **Form invoice / Pratinjau** agar form tidak terlalu padat dan pratinjau tetap terbaca.
- Kelompokkan pengisian menjadi langkah visual: **01 Informasi perusahaan**, **02 Informasi pelanggan dan tanggal invoice**, **03 Rincian barang atau jasa**, **04 Syarat dan catatan**, serta **05 Jenis, tampilan, dan bahasa**.
- Sediakan kategori invoice **Umum, Jasa, Barang,** dan **Proyek**. Semuanya tetap merupakan invoice komersial; tampilkan kategori pilihan pada preview, riwayat, dan dokumen.
- Gunakan kata-kata sederhana seperti **Jumlah**, **Harga per satuan**, **Jumlah harga**, dan **Batas pembayaran**. Referensi tambahan cukup berupa kolom teks opsional yang diisi manual, bukan modul pesanan terpisah.
- Tombol **Simpan sementara** dan **Terbitkan invoice** harus mudah dibedakan. Aksi terbitkan lebih tegas dan meminta konfirmasi.
- Pertahankan total perkiraan di dekat daftar item; berikan catatan bahwa server menghitung ulang nilai saat menyimpan.
- Baris item pada ponsel tersusun sebagai kartu: deskripsi penuh, kuantitas dan harga dalam grid dua kolom, total serta hapus pada bagian akhir.
- Saat layar ponsel menampilkan form, gunakan bilah aksi bawah yang tidak menutupi field atau keyboard.

## Desain dokumen invoice

- Kertas **A4 potret**, putih, latar tanpa tekstur, margin cetak konsisten.
- Bagian atas: garis hijau tipis dengan label **INVOICE KOMERSIAL**; identitas penjual dan logo di kiri, nomor invoice serta tanggal/jatuh tempo di kanan.
- Informasi **Penerima** memakai panel pucat dengan aksen hijau tipis.
- Tabel item memiliki header hijau pucat dengan teks hijau gelap, deskripsi di kiri, dan kuantitas/harga/jumlah rata kanan.
- Total akhir ditegaskan dengan garis hijau dan angka lebih besar; informasi rekening, syarat, serta catatan tetap terpisah dari total.
- Footer memuat ucapan terima kasih dan nomor dokumen.
- Hindari latar gelap, bayangan, navigasi, tombol, serta elemen aplikasi pada hasil cetak.
- Gunakan warna dengan hemat agar invoice tetap terbaca dan hemat tinta bila dicetak monokrom.
- Dokumen ini adalah **invoice komersial**, bukan Faktur Pajak/e-Faktur. Jangan menampilkan pajak yang belum disetujui.

## Komponen dan interaksi

- Kartu: radius 14–16 px, garis `--line`, bayangan lembut dan konsisten.
- Tombol: tinggi minimum 43–44 px; tombol utama hijau, sekunder mint, tombol biasa transparan dengan garis.
- Field: putih, tinggi minimum 44 px, label selalu terlihat, pesan error tepat di dekat field.
- Fokus keyboard: outline kontras, minimal 3 px, tidak dihilangkan.
- Loading, sukses, error, keadaan kosong, dan konfirmasi pembatalan harus memiliki pesan teks yang eksplisit.
- Pastikan seluruh target sentuh nyaman digunakan dan tidak hanya mengandalkan hover.

## Responsif

- **Desktop (≥1280 px):** navigasi sisi kiri, editor dan pratinjau berdampingan, tabel data penuh.
- **Tablet (701–1279 px):** navigasi menjadi panel samping; editor berpindah ke tab form/pratinjau.
- **Ponsel (≤700 px):** navigasi lipat, konten satu kolom, tabel menjadi kartu, tombol aksi melebar sesuai kebutuhan, dan editor/pratinjau dipilih bergantian.
- Tidak boleh ada scroll horizontal pada halaman. Jika tabel invoice pratinjau membutuhkan ruang, batasi penyesuaian ke area tabel tersebut, bukan seluruh halaman.
- Uji sekurangnya pada lebar 360, 390, 768, 1024, dan 1440 px.

## Aksesibilitas dan konsistensi

- Teks penting dan kontrol harus tetap terbaca pada kontras yang memadai.
- Hubungkan label dengan field; gunakan judul yang berurutan dan nama tombol yang menjelaskan tindakan.
- Jangan mengandalkan warna, posisi, atau ikon saja untuk menyampaikan status maupun kesalahan.
- Desain layar dan PDF harus konsisten pada identitas hijau NKM, tetapi PDF selalu mengutamakan keterbacaan dan hasil cetak.

## Arah yang sudah diterapkan

Palet dan struktur di atas selaras dengan stylesheet aplikasi saat ini: hijau `#176247`, hijau gelap `#104C36`, latar `#F5F8F6`, mint `#EAF4EF`, navigasi sisi kiri, kartu putih, editor dua panel di desktop, tab form/pratinjau di layar lebih kecil, serta layout cetak A4.
