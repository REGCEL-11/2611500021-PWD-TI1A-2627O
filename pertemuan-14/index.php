<?php
session_start();
require_once("fungsi.php");
require_once("koneksi.php");

$sql = "SELECT * FROM tbl_kontak_2611500021";
$hasil = @mysqli_query($koneksi, $sql);
if (!$hasil) {
	error_log("Query SELECT kontak gagal: " . mysqli_error($koneksi));
	http_response_code(500);
	exit("Data kontak tidak dapat dimuat.");
}

$dataKontak = [];
while ($baris = mysqli_fetch_assoc($hasil)) {
	$dataKontak[] = $baris;
}
mysqli_free_result($hasil);

$editContact = null;
$editError = "";
$blokirForm = false;
if (array_key_exists("id", $_GET)) {
	$editId = is_string($_GET["id"])
		? filter_var($_GET["id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])
		: false;

	if ($editId === false) {
		http_response_code(400);
		$editError = "ID kontak tidak valid.";
		$blokirForm = true;
	} else {
		$sqlEdit = "SELECT id, nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan
			FROM tbl_kontak_2611500021 WHERE id = ?";
		$stmtEdit = mysqli_prepare($koneksi, $sqlEdit);
		if (!$stmtEdit) {
			error_log("Prepared statement SELECT kontak gagal: " . mysqli_error($koneksi));
			http_response_code(500);
			exit("Data kontak tidak dapat dimuat.");
		}

		if (!mysqli_stmt_bind_param($stmtEdit, "i", $editId)) {
			error_log("Parameter SELECT kontak gagal disiapkan: " . mysqli_stmt_error($stmtEdit));
			mysqli_stmt_close($stmtEdit);
			http_response_code(500);
			exit("Data kontak tidak dapat dimuat.");
		}
		if (!mysqli_stmt_execute($stmtEdit)) {
			error_log("Query SELECT kontak berdasarkan ID gagal: " . mysqli_stmt_error($stmtEdit));
			mysqli_stmt_close($stmtEdit);
			http_response_code(500);
			exit("Data kontak tidak dapat dimuat.");
		}

		$hasilEdit = mysqli_stmt_get_result($stmtEdit);
		if ($hasilEdit === false) {
			error_log("Hasil SELECT kontak berdasarkan ID gagal dibaca: " . mysqli_stmt_error($stmtEdit));
			mysqli_stmt_close($stmtEdit);
			http_response_code(500);
			exit("Data kontak tidak dapat dimuat.");
		}

		$editContact = mysqli_fetch_assoc($hasilEdit) ?: null;
		mysqli_free_result($hasilEdit);
		mysqli_stmt_close($stmtEdit);

		if ($editContact === null) {
			http_response_code(404);
			$editError = "Data kontak dengan ID tersebut tidak ditemukan.";
			$blokirForm = true;
		}
	}
}

$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$aksi = is_string($_POST["aksi"] ?? null) ? trim($_POST["aksi"]) : "";
	if (!in_array($aksi, ["tambah", "update"], true)) {
		$_SESSION["form_errors"] = ["Aksi formulir tidak valid."];
		$_SESSION["blokir_form"] = true;
		unset($_SESSION["old_input"], $_SESSION["status_validasi"]);
		header("Location: index.php#contact");
		exit;
	}

	$postedEditId = null;
	if ($aksi === "update") {
		$postedEditId = is_string($_POST["id"] ?? null)
			? filter_var($_POST["id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])
			: false;
		if ($postedEditId === false) {
			$_SESSION["form_errors"] = ["ID kontak tidak valid."];
			$_SESSION["blokir_form"] = true;
			unset($_SESSION["old_input"], $_SESSION["status_validasi"]);
			header("Location: index.php#contact");
			exit;
		}
	}

	$nama = is_string($_POST["nama"] ?? null) ? trim($_POST["nama"]) : "";
	$email = is_string($_POST["email"] ?? null) ? trim($_POST["email"]) : "";
	$semesterForm = is_string($_POST["semester"] ?? null) ? trim($_POST["semester"]) : "";
	$tanggal = is_string($_POST["tanggal"] ?? null) ? trim($_POST["tanggal"]) : "";
	$jenisPesan = is_string($_POST["jenis_pesan"] ?? null) ? trim($_POST["jenis_pesan"]) : "";
	$prodi = is_string($_POST["prodi"] ?? null) ? trim($_POST["prodi"]) : "";
	$pesan = is_string($_POST["pesan"] ?? null) ? trim($_POST["pesan"]) : "";

	$minatInput = $_POST["minat"] ?? [];
	$minatValid = [];
	if (is_array($minatInput)) {
		foreach ($minatInput as $pilihan) {
			if (is_string($pilihan) && in_array($pilihan, ["HTML", "CSS"], true)) {
				$minatValid[] = $pilihan;
			}
		}
	}

	if (strlen($nama) < 3 || strlen($nama) > 50) {
		$errors[] = "Nama harus diisi 3 sampai 50 karakter.";
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$errors[] = "Alamat email tidak valid.";
	}

	$semesterValid = filter_var($semesterForm, FILTER_VALIDATE_INT);
	if ($semesterValid === false || $semesterValid < 1 || $semesterValid > 14) {
		$errors[] = "Semester harus berupa angka 1 sampai 14.";
	}

	$tanggalValid = false;
	if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
		$bagianTanggal = explode("-", $tanggal);
		$tanggalValid = checkdate(
			(int) $bagianTanggal[1],
			(int) $bagianTanggal[2],
			(int) $bagianTanggal[0]
		);
	}
	if (!$tanggalValid) {
		$errors[] = "Tanggal kunjungan tidak valid.";
	}
	if (!in_array($jenisPesan, ["pertanyaan", "saran"], true)) {
		$errors[] = "Jenis pesan tidak valid.";
	}
	if (count($minatValid) === 0) {
		$errors[] = "Pilih minimal satu topik yang diminati.";
	}
	if (!in_array($prodi, ["SI", "TI"], true)) {
		$errors[] = "Program studi tidak valid.";
	}
	if ($pesan === "" || strlen($pesan) > 300) {
		$errors[] = "Pesan harus diisi dan maksimal 300 karakter.";
	}

	$oldInput = [
		"nama" => $nama,
		"email" => $email,
		"semester" => $semesterForm,
		"tanggal" => $tanggal,
		"jenis_pesan" => $jenisPesan,
		"minat" => $minatValid,
		"prodi" => $prodi,
		"pesan" => $pesan
	];

	if (count($errors) > 0) {
		$_SESSION["form_errors"] = $errors;
		$_SESSION["old_input"] = $oldInput;
		unset($_SESSION["status_validasi"]);
		if ($aksi === "update") {
			$_SESSION["blokir_form"] = false;
			header("Location: index.php?id=" . $postedEditId . "#contact");
			exit;
		}
	} else {
		$minat = implode(", ", $minatValid);
		if ($aksi === "update") {
			$sqlCek = "SELECT id FROM tbl_kontak_2611500021 WHERE id = ?";
			$stmtCek = mysqli_prepare($koneksi, $sqlCek);
			if (!$stmtCek) {
				error_log("Prepared statement cek UPDATE gagal: " . mysqli_error($koneksi));
				$_SESSION["form_errors"] = ["Pemeriksaan data gagal disiapkan."];
				$_SESSION["old_input"] = $oldInput;
				unset($_SESSION["status_validasi"]);
				header("Location: index.php?id=" . $postedEditId . "#contact");
				exit;
			}
			if (!mysqli_stmt_bind_param($stmtCek, "i", $postedEditId) ||
				!mysqli_stmt_execute($stmtCek)) {
				error_log("Pemeriksaan record UPDATE gagal: " . mysqli_stmt_error($stmtCek));
				mysqli_stmt_close($stmtCek);
				$_SESSION["form_errors"] = ["Pemeriksaan data gagal dijalankan."];
				$_SESSION["old_input"] = $oldInput;
				unset($_SESSION["status_validasi"]);
				header("Location: index.php?id=" . $postedEditId . "#contact");
				exit;
			}
			mysqli_stmt_store_result($stmtCek);
			$recordAda = mysqli_stmt_num_rows($stmtCek) === 1;
			mysqli_stmt_close($stmtCek);

			if (!$recordAda) {
				$_SESSION["form_errors"] = ["Data kontak dengan ID tersebut tidak ditemukan."];
				$_SESSION["blokir_form"] = true;
				unset($_SESSION["old_input"], $_SESSION["status_validasi"]);
				header("Location: index.php#contact");
				exit;
			}

			$sqlUpdate = "UPDATE tbl_kontak_2611500021
				SET nama=?, email=?, semester=?, tanggal=?, jenis_pesan=?, minat=?, prodi=?, pesan=? WHERE id=?";
			$stmtUpdate = mysqli_prepare($koneksi, $sqlUpdate);
			if (!$stmtUpdate) {
				error_log("Prepared statement UPDATE gagal: " . mysqli_error($koneksi));
				$_SESSION["form_errors"] = ["Kueri pembaruan data gagal disiapkan."];
				$_SESSION["old_input"] = $oldInput;
				unset($_SESSION["status_validasi"]);
				header("Location: index.php?id=" . $postedEditId . "#contact");
				exit;
			}
			if (!mysqli_stmt_bind_param(
				$stmtUpdate,
				"ssisssssi",
				$nama,
				$email,
				$semesterValid,
				$tanggal,
				$jenisPesan,
				$minat,
				$prodi,
				$pesan,
				$postedEditId
			)) {
				error_log("Parameter UPDATE gagal disiapkan: " . mysqli_stmt_error($stmtUpdate));
				mysqli_stmt_close($stmtUpdate);
				$_SESSION["form_errors"] = ["Parameter pembaruan data gagal disiapkan."];
				$_SESSION["old_input"] = $oldInput;
				unset($_SESSION["status_validasi"]);
				header("Location: index.php?id=" . $postedEditId . "#contact");
				exit;
			}
			if (mysqli_stmt_execute($stmtUpdate)) {
				$_SESSION["status_validasi"] = "Data kontak berhasil diperbarui.";
				unset($_SESSION["form_errors"], $_SESSION["old_input"], $_SESSION["blokir_form"]);
			} else {
				error_log("Query UPDATE kontak gagal: " . mysqli_stmt_error($stmtUpdate));
				$_SESSION["form_errors"] = ["Data gagal diperbarui ke database."];
				$_SESSION["old_input"] = $oldInput;
				unset($_SESSION["status_validasi"]);
			}
			mysqli_stmt_close($stmtUpdate);
			header("Location: " . (isset($_SESSION["form_errors"])
				? "index.php?id=" . $postedEditId . "#contact"
				: "index.php#contact"));
			exit;
		} else {
			$sqlInsert = "INSERT INTO tbl_kontak_2611500021
				(nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
			$stmt = mysqli_prepare($koneksi, $sqlInsert);

			if ($stmt) {
				mysqli_stmt_bind_param(
					$stmt,
					"ssisssss",
					$nama,
					$email,
					$semesterValid,
					$tanggal,
					$jenisPesan,
					$minat,
					$prodi,
					$pesan
				);

				if (mysqli_stmt_execute($stmt)) {
					$_SESSION["status_validasi"] = "Data berhasil disimpan ke database.";
					unset($_SESSION["form_errors"], $_SESSION["old_input"]);
				} else {
					error_log("Query INSERT kontak gagal: " . mysqli_stmt_error($stmt));
					$_SESSION["form_errors"] = ["Data gagal disimpan ke database."];
					$_SESSION["old_input"] = $oldInput;
					unset($_SESSION["status_validasi"]);
				}
				mysqli_stmt_close($stmt);
			} else {
				error_log("Prepared statement INSERT gagal: " . mysqli_error($koneksi));
				$_SESSION["form_errors"] = ["Kueri penyimpanan data gagal disiapkan."];
				$_SESSION["old_input"] = $oldInput;
				unset($_SESSION["status_validasi"]);
			}
		}
	}

	header("Location: index.php#contact");
	exit;
}

$errors = $_SESSION["form_errors"] ?? [];
$statusValidasi = $_SESSION["status_validasi"] ?? "";
$oldInput = $_SESSION["old_input"] ?? [];
$hasOldInput = array_key_exists("old_input", $_SESSION);
$blokirForm = ($_SESSION["blokir_form"] ?? false) === true || $blokirForm;

unset($_SESSION["form_errors"]);
unset($_SESSION["status_validasi"]);
unset($_SESSION["old_input"]);
unset($_SESSION["blokir_form"]);

$nilaiForm = [];
if ($hasOldInput) {
	$nilaiForm = $oldInput;
}
if ($editContact !== null) {
	if (!$hasOldInput) {
		$nilaiForm = [
			"nama" => $editContact["nama"],
			"email" => $editContact["email"],
			"semester" => $editContact["semester"],
			"tanggal" => $editContact["tanggal"],
			"jenis_pesan" => $editContact["jenis_pesan"],
			"minat" => array_map("trim", explode(",", $editContact["minat"] ?? "")),
			"prodi" => $editContact["prodi"],
			"pesan" => $editContact["pesan"]
		];
	}
}

// Mengamankan data sebelum ditampilkan kembali ke halaman HTML.
// P6: PHP dasar dan pemrograman sisi peladen
// Bagian 1: Variabel dan konstanta
$nim = "2611500021";
$namaMahasiswa = "REGEN SAPTA PRAWIRA";
$programStudi = "TI";
$tahunAkademik = "2026/2027";
$semester = 1;
$ipk = 4.00;
$statusAktif = true;
$catatanTambahan = null;

const NAMA_MATA_KULIAH = "Pemrograman Web Dasar";
const PROFIL_GITHUB = "REGCEL-11";

// Bagian 2: Operator
$batasSemester = 8;
$sisaSemester = $batasSemester - $semester;
$semesterValid = $semester >= 1 && $semester <= $batasSemester;
$statusSemester = ($semesterValid && $statusAktif) ? "Sesuai rentang" : "Perlu diperiksa";

// Bagian 3: Percabangan if-elseif-else
if ($semester < 3) {
	$keteranganSemester = "Semester awal";
} elseif ($semester <= 6) {
	$keteranganSemester = "Semester menengah";
} else {
	$keteranganSemester = "Semester akhir";
}

$namaProdi = ($programStudi == "SI") ? "Sistem Informasi" : (($programStudi == "TI") ? "Teknik Informatika" : "Lainnya");

// Bagian 4: Percabangan switch-case-default
switch ($programStudi) {
	case "SI":
		$fokusProgramStudi = "Sistem informasi dan proses bisnis";
		break;
	case "TI":
		$fokusProgramStudi = "Komputasi dan pengembangan perangkat lunak";
		break;
	default:
		$fokusProgramStudi = "Belum ditentukan";
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Profil Mahasiswa</title>
    <link rel="stylesheet" href="style.css" />
</head>

<body>
    <header>
        <div class="header-top">
            <h1>Profil Mahasiswa</h1>

            <button class="nav-toggle" id="navToggle" type="button" aria-label="Buka navigasi" aria-controls="navMenu"
                aria-expanded="false">
                &#9776;
            </button>
        </div>

        <nav>
            <ul id="navMenu">
                <li><a href="#home">Beranda</a></li>
                <li><a href="#about">Tentang</a></li>
                <li><a href="#contact">Kontak</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section id="home">
            <h2>Selamat Datang</h2>
            <p>Halo, saya <strong><?php echo $namaMahasiswa; ?></strong>. Saya sedang mempelajari matakuliah
                <strong><?php print NAMA_MATA_KULIAH; ?></strong> pada tahun akademik <?php echo $tahunAkademik; ?>.</p>

            <img src="img/foto-profil.jpg" alt="Foto profil Regen Sapta Prawira" />
        </section>

        <section id="about">
            <h2>Tentang Saya</h2>

            <article>
                <h3>Profil Singkat</h3>
                <p>Program Studi: <?php echo $namaProdi . " (" . $programStudi . ")"; ?></p>
                <p>Fokus program studi: <?php echo $fokusProgramStudi; ?></p>
                <p>Status mahasiswa: <?php echo $statusAktif ? "Aktif" : "Tidak aktif"; ?></p>
                <p>Semester: <?php echo $semester . " (" . $keteranganSemester . ")"; ?></p>
                <p>Sisa semester hingga batas: <?php echo $sisaSemester; ?></p>
                <p>Pemeriksaan rentang semester: <?php echo $statusSemester; ?></p>
                <p>IPK: <?php echo number_format($ipk, 2, ',', '.'); ?></p>
                <p>Catatan tambahan: <?php echo $catatanTambahan === null ? "Belum ada" : $catatanTambahan; ?></p>

                <h3>Target Belajar (Perulangan for)</h3>
                <ol>
                    <?php
					// Perulangan for tanpa array; materi larik dibahas pada P9.
					for ($i = 1; $i <= 5; $i++) {
						echo "<li>Target belajar ke-" . $i . ": ";
						switch ($i) {
							case 1:
								echo "Memahami sintaks dasar PHP.";
								break;
							case 2:
								echo "Menggunakan variabel dan konstanta.";
								break;
							case 3:
								echo "Menerapkan operator dan percabangan.";
								break;
							case 4:
								echo "Menggunakan perulangan for dan while.";
								break;
							default:
								echo "Belum dipetakan";
								break;
						}
						echo "</li>";
					}
					?>
                </ol>

                <h3>Semester (Perulangan while):</h3>
                <ol>
                    <?php
					$nomorSemester = 1;
					while ($nomorSemester <= 3) {
						echo "<li>Semester " . $nomorSemester . "</li>";
						$nomorSemester++; // operator penugasan
					}
					?>
                </ol>
            </article>
        </section>

        <section id="contact">
            <h2>Kontak</h2>

            <p>
                Kunjungi
                <a target="_blank" href="https://github.com/<?= PROFIL_GITHUB ?>">profil GitHub saya</a>.
            </p>

            <?php if (count($errors) > 0): ?>
            <ul class="form-feedback-error">
                <?php foreach ($errors as $error): ?>
                <li><?= bersihkan($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php elseif ($statusValidasi !== ""): ?>
            <p class="form-feedback-success">
                <?= bersihkan($statusValidasi) ?>
            </p>
            <?php endif; ?>

            <?php if ($editError !== ""): ?>
            <p class="form-feedback-error"><?= bersihkan($editError) ?></p>
            <?php endif; ?>

            <?php if ($editContact !== null): ?>
            <p>Edit data kontak ID <?= bersihkan($editContact["id"]) ?>.</p>
            <?php else: ?>
            <p>Tambah Kontak</p>
            <?php endif; ?>

            <form id="contactForm" class="js-contact-form" data-validation="contact" action="index.php" method="post"
                novalidate>
                <?php if ($editContact !== null): ?>
                <input type="hidden" name="aksi" value="update" />
                <input type="hidden" name="id" value="<?= bersihkan($editContact["id"]) ?>" />
                <?php else: ?>
                <input type="hidden" name="aksi" value="tambah" />
                <?php endif; ?>
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label><br />

                    <input class="input-form" type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap"
                        minlength="3" maxlength="50" required
                        value="<?= bersihkan($nilaiForm["nama"] ?? "") ?>" />
                </div>

                <div class="form-group">
                    <label for="email">Email</label><br />

                    <input class="input-form" type="email" id="email" name="email" placeholder="nama@email.com"
                        required value="<?= bersihkan($nilaiForm["email"] ?? "") ?>" />
                </div>

                <div class="form-group">
                    <label for="semester">Semester</label><br />

                    <input class="input-form" type="number" id="semester" name="semester" min="1" max="14" required
                        value="<?= bersihkan($nilaiForm["semester"] ?? "") ?>" />
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal Kunjungan</label><br />

                    <input class="input-form" type="date" id="tanggal" name="tanggal" required
                        value="<?= bersihkan($nilaiForm["tanggal"] ?? "") ?>" />
                </div>

                <div class="form-group">
                    <p>Jenis Pesan</p>

                    <input type="radio" id="pertanyaan" name="jenis_pesan" value="pertanyaan" required
                        <?= ($nilaiForm["jenis_pesan"] ?? "") === "pertanyaan" ? "checked" : "" ?> />
                    <label for="pertanyaan">Pertanyaan</label>

                    <input type="radio" id="saran" name="jenis_pesan" value="saran"
                        <?= ($nilaiForm["jenis_pesan"] ?? "") === "saran" ? "checked" : "" ?> />
                    <label for="saran">Saran</label>
                </div>

                <div class="form-group">
                    <p>Topik yang Diminati</p>

                    <input type="checkbox" id="minat-html" name="minat[]" value="HTML"
                        <?= in_array("HTML", $nilaiForm["minat"] ?? [], true) ? "checked" : "" ?> />
                    <label for="minat-html">HTML</label>

                    <input type="checkbox" id="minat-css" name="minat[]" value="CSS"
                        <?= in_array("CSS", $nilaiForm["minat"] ?? [], true) ? "checked" : "" ?> />
                    <label for="minat-css">CSS</label>
                </div>

                <div class="form-group">
                    <label for="prodi">Program Studi</label><br />

                    <select class="input-form" id="prodi" name="prodi" required>
                        <option value="">-- Pilih Program Studi --</option>
                        <option value="SI" <?= ($nilaiForm["prodi"] ?? "") === "SI" ? "selected" : "" ?>>Sistem Informasi</option>
                        <option value="TI" <?= ($nilaiForm["prodi"] ?? "") === "TI" ? "selected" : "" ?>>Teknik Informatika</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pesan">Pesan</label><br />

                    <textarea class="input-form" id="pesan" name="pesan" maxlength="300" placeholder="Tulis pesan Anda"
                        required><?= bersihkan($nilaiForm["pesan"] ?? "") ?></textarea>
                </div>

                <?php if ($editContact !== null): ?>
                <button type="submit" <?= $blokirForm ? "disabled" : "" ?>>Simpan Perubahan</button>
                <?php else: ?>
                <button type="submit" <?= $blokirForm ? "disabled" : "" ?>>Kirim</button>
                <button type="reset">Batal</button>
                <?php endif; ?>
                <p class="form-feedback" data-form-feedback aria-live="polite"></p>
            </form>

            <article id="hasilKontak" class="submission-result" aria-live="polite">
                <h3>Data Kontak dari Basis Data</h3>
                <?php if (count($dataKontak) > 0): ?>
                <?php foreach ($dataKontak as $data): ?>
                <section>
                    <p><strong>ID:</strong> <?= bersihkan($data["id"]) ?></p>
                    <p><strong>Nama:</strong> <?= bersihkan($data["nama"]) ?></p>
                    <p><strong>Email:</strong> <?= bersihkan($data["email"]) ?></p>
                    <p><strong>Semester:</strong> <?= bersihkan($data["semester"]) ?></p>
                    <p><strong>Tanggal Kunjungan:</strong> <?= bersihkan($data["tanggal"]) ?></p>
                    <p><strong>Jenis Pesan:</strong> <?= bersihkan($data["jenis_pesan"]) ?></p>
                    <p><strong>Topik yang Diminati:</strong> <?= bersihkan($data["minat"]) ?></p>
                    <p><strong>Program Studi:</strong> <?= bersihkan($data["prodi"]) ?></p>
                    <p><strong>Pesan:</strong> <?= nl2br(bersihkan($data["pesan"])) ?></p>
                    <a class="edit-link" href="index.php?id=<?= rawurlencode((string) $data["id"]) ?>#contact">Edit</a>
                </section>
                <?php endforeach; ?>
                <?php else: ?>
                <p>Belum ada data kontak yang tersimpan.</p>
                <?php endif; ?>
            </article>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date("Y") ?> <?php echo $namaMahasiswa; ?> [<?= $nim ?>]</p>
    </footer>
    <script src="script.js"></script>
</body>

</html>