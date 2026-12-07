# Pertemuan 13 - Memilih Data Kontak untuk Pratinjau Edit

P13 melanjutkan P12. Data kontak tetap dapat ditambahkan melalui formulir
(CREATE) dan dibaca dari MySQL (READ). Setiap record memiliki tautan **Edit**
yang memilih record berdasarkan ID dan mengisi kembali formulir untuk
pratinjau. Penyimpanan perubahan (UPDATE) dan penghapusan data (DELETE) belum
termasuk dalam P13.

## Struktur Berkas

- `index.php`: pemrosesan CREATE, pembacaan semua kontak, pemilihan kontak
  berdasarkan ID, dan pengisian nilai formulir.
- `koneksi.php`: konfigurasi dan koneksi MySQLi.
- `fungsi.php`: fungsi sanitasi keluaran HTML.
- `db_pwd_2611500021.sql`: struktur dan data tabel P12 yang digunakan P13.
- `script.js`, `style.css`, dan `img/foto-profil.jpg`: aset aplikasi.

## Menyiapkan dan Menjalankan

1. Jalankan Apache dan MySQL melalui Laragon.
2. Pastikan basis data `db_pwd_2611500021` dan tabel
   `tbl_kontak_2611500021` tersedia. Jika belum, impor
   `db_pwd_2611500021.sql` melalui phpMyAdmin.
3. Buka:

   `http://localhost/PWD/2627o/ti1a/2611500021-PWD-TI1A-2627O/pertemuan-13/`

## Perilaku P13

1. Halaman tetap menampilkan semua record menggunakan operasi READ.
2. Tautan **Edit** mengirim ID sebagai parameter GET dan menuju bagian
   `#contact`.
3. ID harus berupa integer positif. ID tidak valid menghasilkan respons HTTP
   400, sedangkan ID yang tidak ditemukan menghasilkan HTTP 404.
4. Record dipilih dengan prepared statement MySQLi
   (`SELECT ... WHERE id = ?`). Kegagalan kueri menghasilkan respons HTTP 500
   dan detail teknis dicatat pada log PHP.
5. Data terpilih mengisi kembali input teks, tanggal, radio, checkbox, select,
   dan textarea. Output HTML ditangani dengan `bersihkan()`.
6. Form pratinjau edit tidak dapat dikirim melalui tombol dan POST dengan mode
   edit juga ditolak oleh peladen. Form tambah tetap menggunakan validasi,
   CREATE, PRG, dan old input dari P12.

## Hasil Pemeriksaan

- Permintaan HTTP ke URL aplikasi pada bagian Menyiapkan dan Menjalankan
  berhasil dengan status 200; halaman menampilkan lima record dan tautan
  **Edit** untuk setiap record.
- `?id=1` berhasil dengan status 200 dan mengisi input teks, tanggal, radio,
  checkbox, select, serta textarea dengan data kontak ID 1.
- ID `0` dan `abc` menghasilkan status 400; ID `999999` menghasilkan status
  404 karena record tidak ditemukan.
- POST mode edit diuji dan diarahkan kembali dengan pesan bahwa perubahan
  belum disimpan. UPDATE tidak dijalankan.
- `git diff --check` selesai tanpa temuan whitespace. PHP CLI tidak tersedia
  untuk menjalankan `php -l`; aplikasi merespons melalui PHP Apache.
- Pengiriman CREATE tidak dijalankan agar tidak menambahkan data uji ke
  basis data lokal.
