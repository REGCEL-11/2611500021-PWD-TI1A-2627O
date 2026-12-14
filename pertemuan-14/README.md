# Pertemuan 14 - Memperbarui Data Kontak

P14 melanjutkan P13 dan menambahkan operasi UPDATE pada formulir kontak.
CREATE dan READ tetap tersedia. P13 tidak diubah.

## Struktur Berkas

- `index.php`: CREATE, READ, pemilihan data untuk edit, validasi server,
  pengecekan data, UPDATE, session, dan PRG.
- `koneksi.php`: koneksi MySQLi ke basis data P13.
- `fungsi.php`: sanitasi output HTML.
- `db_pwd_nim.sql`: ekspor struktur dan data basis data P14.
- `script.js`, `style.css`, dan `img/foto-profil.jpg`: aset aplikasi.

## Menyiapkan dan Menjalankan

1. Jalankan Apache dan MySQL melalui Laragon.
2. Impor `db_pwd_nim.sql` melalui phpMyAdmin.
3. Basis data yang digunakan adalah `db_pwd_2611500021` dan tabelnya
   `tbl_kontak_2611500021`, sesuai implementasi P13/NIM repository ini.
4. Buka:

   `http://localhost/PWD/2627o/ti1a/2611500021-PWD-TI1A-2627O/pertemuan-14/`

## Implementasi P14

1. Form tambah memakai hidden `aksi=tambah`. Form edit memakai hidden
   `aksi=update` dan hidden `id`.
2. JavaScript tetap melakukan validasi tambahan, tetapi pengiriman akhir
   dilakukan ke peladen melalui POST; tidak ada `onsubmit="return false;"`.
3. Peladen menolak aksi POST yang bukan `tambah` atau `update`.
4. ID edit dan ID POST harus integer positif.
5. GET menampilkan data dengan prepared statement
   `SELECT ... FROM tbl_kontak_2611500021 WHERE id = ?`.
6. POST memvalidasi nama, email, semester, tanggal, jenis pesan, minat,
   program studi, dan pesan. Tanggal divalidasi melalui `checkdate()`.
7. UPDATE dilakukan dengan prepared statement dan parameter
   `"ssisssssi"` untuk sembilan nilai pada:
   `UPDATE tbl_kontak_2611500021 SET nama=?, email=?, semester=?, tanggal=?, jenis_pesan=?, minat=?, prodi=?, pesan=? WHERE id=?`.
8. `$_SESSION["form_errors"]`, `$_SESSION["status_validasi"]`,
   `$_SESSION["old_input"]`, dan `$_SESSION["blokir_form"]` digunakan untuk
   pesan, old input, dan pengendalian formulir.
9. Nilai lama dari session diprioritaskan terhadap data basis data setelah
   pengiriman gagal. Nilai dihapus setelah dibaca.
10. UPDATE berhasil dialihkan ke `index.php#contact`. Gagal dialihkan ke
    `index.php?id={id}#contact`.
11. CREATE tetap menggunakan `INSERT` prepared statement pada branch `else`.

## Hasil Pemeriksaan Aktual

- PHP CLI 8.3.33: `php -l index.php` menyatakan `No syntax errors detected`.
- Aplikasi:
  - URL dasar dan `?id=1`: HTTP 200.
  - `?id=abc` dan `?id=0`: HTTP 400.
  - `?id=999999`: HTTP 404.
- POST aksi tidak dikenal: HTTP 302 kembali ke `index.php#contact`.
- POST UPDATE ID tidak valid: HTTP 302 kembali ke `index.php#contact`.
- POST UPDATE untuk record yang sudah tidak ada: HTTP 302 kembali ke
  `index.php#contact` dan formulir diblokir untuk mencegah tindakan lanjutan.
- POST UPDATE validasi gagal pada ID 6: HTTP 302 kembali ke
  `index.php?id=6#contact`.
- POST UPDATE dengan semua nilai valid pada ID 6: HTTP 302 kembali ke
  `index.php#contact`, dan MySQL menampilkan nilai baru yang disimpan.
- POST CREATE dengan semua nilai valid: HTTP 302 kembali ke
  `index.php#contact`, record baru ditemukan dalam tabel, lalu dibersihkan
  melalui MySQL setelah pengujian.
- Data uji UPDATE dikembalikan ke nilai semula setelah pengujian.
- Data basis data diekspor kembali ke `db_pwd_nim.sql`.