# Pertemuan 12 - CRUD CREATE dengan MySQLi Prepared Statement

P12 melanjutkan baseline P11 dan menambahkan operasi CREATE pada formulir
Kontak. Data formulir diproses dengan PHP, divalidasi di sisi peladen,
disimpan ke MySQL menggunakan MySQLi Prepared Statement, lalu ditampilkan
kembali melalui operasi READ.

## Struktur Berkas

- `index.php`: pemrosesan POST, validasi, kueri INSERT, PRG, flash message,
  old input, dan penyajian data.
- `koneksi.php`: konfigurasi koneksi ke MySQLi.
- `fungsi.php`: fungsi sanitasi keluaran HTML.
- `db_pwd_2611500021.sql`: struktur dan data tabel P11/P12.
- `script.js`, `style.css`, dan `img/foto-profil.jpg`: aset aplikasi.

## Kesiapan Basis Data

Aplikasi menggunakan:

- Basis data: `db_pwd_2611500021`
- Tabel: `tbl_kontak_2611500021`
- URL lokal proyek:
  `http://localhost/PWD/2627o/ti1a/2611500021-PWD-TI1A-2627O/pertemuan-12/`

## Implementasi

1. Session diaktifkan dengan `session_start()` di bagian awal `index.php`.
2. Permintaan formulir diperiksa menggunakan `REQUEST_METHOD === "POST"`.
3. Nilai teks dinormalisasi dengan `trim()` dan checkbox diproses serta
   digabungkan menggunakan `implode(", ", $minatValid)`.
4. PHP memvalidasi nama, email, semester, tanggal, jenis pesan, pilihan
   minat, program studi, dan pesan.
5. Nilai valid disimpan menggunakan `mysqli_prepare()`,
   `mysqli_stmt_bind_param()`, `mysqli_stmt_execute()`, dan
   `mysqli_stmt_close()`.
6. Pengiriman POST dialihkan ke GET dengan pola PRG.
7. Pesan hasil proses disimpan sebagai flash message session.
8. Nilai gagal diproses disimpan sebagai old input dan ditampilkan kembali
   dengan `htmlspecialchars()`.

## Hasil Pemeriksaan

- Baseline P11 disalin ke P12 tanpa mengubah berkas P11.
- Sintaks `index.php`, `koneksi.php`, dan `fungsi.php` diperiksa menggunakan
  PHP 8.3 dan seluruh berkas dinyatakan lolos pemeriksaan `php -l`.
- Pengujian POST tidak valid menghasilkan HTTP 302, halaman GET menampilkan
  seluruh pesan kesalahan yang sesuai, dan nilai lama tetap terisi pada nama,
  email, serta semester.
- Pengujian POST valid berhasil menyimpan satu record baru ke
  `tbl_kontak_2611500021` dan record berhasil dibaca kembali pada halaman
  dengan pesan `Data berhasil disimpan ke database.` sebagai ID `3`.
- Data ID `3` kemudian diperbarui sesuai permintaan: nama `RENDISIGMA`, email
  `BISUL@GMAIL.COM`, program studi `TI`, dan pesan
  `RENDI BOT MENTOK GLORY PERBATASAN`. Semester `3`, tanggal `2026-11-30`,
  jenis pesan `pertanyaan`, dan minat `HTML, CSS` tetap dipertahankan.
- Berkas `db_pwd_2611500021.sql` berisi struktur tabel dan data akhir,
  termasuk perubahan pada record ID `3`.
