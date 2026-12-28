
<?php
session_start();
include 'koneksi.php';

$error = "";
$mahasiswa = null;

// Menentukan apakah mahasiswa mengakses katalog secara online
$akses_online = isset($_SESSION['akses_online']) && $_SESSION['akses_online'] === true;

// ID buku dari katalog
$id_buku = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil data buku
$query_buku = mysqli_query(
    $koneksi,
    "SELECT buku.*, kategori.nama_kategori
     FROM buku
     LEFT JOIN kategori ON buku.id_kategori = kategori.id_kategori
     WHERE buku.id_buku='$id_buku'
     LIMIT 1"
);

if (!$query_buku || mysqli_num_rows($query_buku) == 0) {
    die("Buku tidak ditemukan. Silakan kembali ke katalog.");
}

$buku = mysqli_fetch_assoc($query_buku);

// Jika mahasiswa datang ke perpustakaan, ambil identitas dari session
if (!$akses_online && isset($_SESSION['id_mahasiswa'])) {

    $id_mahasiswa = (int) $_SESSION['id_mahasiswa'];

    $query_mahasiswa = mysqli_query(
        $koneksi,
        "SELECT * FROM mahasiswa
         WHERE id_mahasiswa='$id_mahasiswa'
         LIMIT 1"
    );

    if ($query_mahasiswa && mysqli_num_rows($query_mahasiswa) > 0) {
        $mahasiswa = mysqli_fetch_assoc($query_mahasiswa);
    } else {
        unset($_SESSION['id_mahasiswa']);
    }
}

// Proses pengajuan
if (isset($_POST['kirim'])) {

    // Jika akses online, mahasiswa wajib mengisi identitas
    if ($akses_online || !isset($_SESSION['id_mahasiswa'])) {

        $nim = mysqli_real_escape_string($koneksi, trim($_POST['nim'] ?? ''));
        $nama = mysqli_real_escape_string($koneksi, trim($_POST['nama'] ?? ''));
        $prodi = mysqli_real_escape_string($koneksi, trim($_POST['prodi'] ?? ''));
        $no_hp = mysqli_real_escape_string($koneksi, trim($_POST['no_hp'] ?? ''));

        if ($nim == "" || $nama == "" || $prodi == "" || $no_hp == "") {

            $error = "Semua data mahasiswa wajib diisi.";

        } else {

            // Mengecek apakah NIM sudah terdaftar
            $cek_mahasiswa = mysqli_query(
                $koneksi,
                "SELECT * FROM mahasiswa
                 WHERE nim='$nim'
                 LIMIT 1"
            );

            if (!$cek_mahasiswa) {

                $error = "Gagal memeriksa data mahasiswa.";

            } elseif (mysqli_num_rows($cek_mahasiswa) > 0) {

                // Memperbarui data mahasiswa yang sudah terdaftar
                $data_mahasiswa = mysqli_fetch_assoc($cek_mahasiswa);
                $id_mahasiswa = (int) $data_mahasiswa['id_mahasiswa'];

                $update = mysqli_query(
                    $koneksi,
                    "UPDATE mahasiswa
                     SET nama='$nama',
                         program_studi='$prodi',
                         no_hp='$no_hp'
                     WHERE id_mahasiswa='$id_mahasiswa'"
                );

                if (!$update) {
                    $error = "Data mahasiswa gagal diperbarui.";
                }

            } else {

                // Menyimpan mahasiswa baru
                $simpan_mahasiswa = mysqli_query(
                    $koneksi,
                    "INSERT INTO mahasiswa
                    (nim, nama, program_studi, no_hp)
                    VALUES
                    ('$nim', '$nama', '$prodi', '$no_hp')"
                );

                if ($simpan_mahasiswa) {
                    $id_mahasiswa = (int) mysqli_insert_id($koneksi);
                } else {
                    $error = "Data mahasiswa gagal disimpan.";
                }
            }

            // Simpan identitas ke session jika tidak ada error
            if ($error == "") {
                $_SESSION['id_mahasiswa'] = $id_mahasiswa;
                $_SESSION['nim'] = $nim;
                $_SESSION['nama'] = $nama;
                $_SESSION['program_studi'] = $prodi;

                // Tidak membuat data kunjungan untuk akses online
            }
        }

    } else {

        $id_mahasiswa = (int) $_SESSION['id_mahasiswa'];
    }

    // Melanjutkan proses pengajuan jika identitas sudah tersedia
    if ($error == "" && isset($id_mahasiswa) && $id_mahasiswa > 0) {

        // Mengecek stok buku
        $cek_stok = mysqli_query(
            $koneksi,
            "SELECT stok FROM buku
             WHERE id_buku='$id_buku'
             LIMIT 1"
        );

        $data_stok = mysqli_fetch_assoc($cek_stok);

        if (!$data_stok || (int) $data_stok['stok'] <= 0) {

            $error = "Maaf, stok buku sudah habis.";

        } else {

            // Mengecek pengajuan aktif mahasiswa
            $cek_pengajuan = mysqli_query(
                $koneksi,
                "SELECT id_peminjaman
                 FROM peminjaman
                 WHERE id_mahasiswa='$id_mahasiswa'
                 AND id_buku='$id_buku'
                 AND status IN ('Menunggu','Disetujui')
                 LIMIT 1"
            );

            if ($cek_pengajuan && mysqli_num_rows($cek_pengajuan) > 0) {

                $error = "Kamu masih memiliki pengajuan atau peminjaman aktif untuk buku ini.";

            } else {

                $tanggal_pengajuan = date('Y-m-d H:i:s');

                $simpan = mysqli_query(
                    $koneksi,
                    "INSERT INTO peminjaman
                    (
                        id_mahasiswa,
                        id_buku,
                        tanggal_pengajuan,
                        status
                    )
                    VALUES
                    (
                        '$id_mahasiswa',
                        '$id_buku',
                        '$tanggal_pengajuan',
                        'Menunggu'
                    )"
                );

                if ($simpan) {
                    header("Location: riwayat_peminjaman.php?status=berhasil");
                    exit;
                } else {
                    $error = "Pengajuan peminjaman gagal disimpan.";
                }
            }
        }
    }
}

// Jika mahasiswa sudah memiliki session, ambil datanya
if (!$mahasiswa && isset($_SESSION['id_mahasiswa'])) {

    $id_mahasiswa = (int) $_SESSION['id_mahasiswa'];

    $query_mahasiswa = mysqli_query(
        $koneksi,
        "SELECT * FROM mahasiswa
         WHERE id_mahasiswa='$id_mahasiswa'
         LIMIT 1"
    );

    if ($query_mahasiswa && mysqli_num_rows($query_mahasiswa) > 0) {
        $mahasiswa = mysqli_fetch_assoc($query_mahasiswa);
    }
}

// Nilai form agar tidak hilang ketika ada kesalahan
$nim_form = $_POST['nim'] ?? '';
$nama_form = $_POST['nama'] ?? '';
$prodi_form = $_POST['prodi'] ?? '';
$no_hp_form = $_POST['no_hp'] ?? '';

if ($mahasiswa) {
    $nim_form = $mahasiswa['nim'];
    $nama_form = $mahasiswa['nama'];
    $prodi_form = $mahasiswa['program_studi'];
    $no_hp_form = $mahasiswa['no_hp'] ?? '';
}

function aman($nilai) {
    return htmlspecialchars($nilai ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Ajukan Peminjaman | Perpustakaan ITBI</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #fbf7f2;
    color: #352529;
    font-family: 'DM Sans', sans-serif;
}

/* NAVBAR */
.navbar-custom {
    min-height: 68px;
    padding: 8px 5%;
    background: #fffdfb;
    border-bottom: 1px solid #eee5e0;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.navbar-custom .container-fluid {
    padding: 0;
}

.navbar-custom .navbar-brand {
    padding: 0;
    margin: 0;
}

.logo {
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Playfair Display', serif;
    font-size: 16px;
    font-weight: 700;
    color: #681522;
    white-space: nowrap;
}

.logo img {
    width: 36px;
    height: 36px;
    object-fit: contain;
}

.logo span {
    color: #a66c70;
}

.navbar-custom .navbar-nav {
    gap: 13px;
}

.navbar-custom .nav-link {
    color: #634c4e;
    font-size: 10px;
    font-weight: 700;
    padding: 9px 3px;
    white-space: nowrap;
}

.navbar-custom .nav-link:hover {
    color: #8b2635;
}

.navbar-custom .nav-admin {
    background: #681522;
    color: white !important;
    padding: 9px 13px !important;
    border-radius: 5px;
}

.navbar-custom .nav-admin:hover {
    background: #8b2635;
}

.navbar-toggler {
    padding: 5px 8px;
    border: 1px solid #681522;
    font-size: 14px;
}

.navbar-toggler:focus {
    box-shadow: none;
}

/* HERO */
.hero {
    background: #681522;
    min-height: 280px;
    padding: 55px 8% 75px;
    position: relative;
    overflow: hidden;
    color: white;
}

.hero::before {
    content: "";
    position: absolute;
    width: 430px;
    height: 430px;
    border: 1px solid rgba(255,255,255,.13);
    border-radius: 50%;
    right: -100px;
    top: -160px;
}

.hero::after {
    content: "";
    position: absolute;
    width: 310px;
    height: 310px;
    border: 1px solid rgba(255,255,255,.10);
    border-radius: 50%;
    right: -40px;
    top: -100px;
}

.hero-content {
    max-width: 760px;
    position: relative;
    z-index: 2;
}

.hero-label {
    color: #e5b9b9;
    font-size: 11px;
    letter-spacing: 4px;
    margin-bottom: 20px;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: 43px;
    line-height: 1.2;
    font-weight: 600;
    margin: 0 0 15px;
}

.hero p {
    color: #e8d4d4;
    font-size: 14px;
    line-height: 1.9;
    max-width: 550px;
}

/* MAIN */
.main {
    max-width: 850px;
    margin: -40px auto 70px;
    padding: 0 20px;
    position: relative;
    z-index: 3;
}

.form-card {
    background: white;
    border-radius: 16px;
    padding: 35px;
    box-shadow: 0 12px 40px rgba(75,25,35,.08);
}

.form-top {
    margin-bottom: 27px;
}

.tag {
    display: inline-block;
    background: #f5e8e8;
    color: #812d3b;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 10px;
    letter-spacing: 1px;
    font-weight: 700;
    margin-bottom: 15px;
}

.form-top h2 {
    font-family: 'Playfair Display', serif;
    color: #681522;
    font-size: 29px;
    margin: 0 0 9px;
}

.form-top p {
    font-size: 12px;
    color: #a08f8d;
    line-height: 1.8;
}

/* DATA */
.data-box {
    background: #fdfaf8;
    border: 1px solid #eee4df;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 22px;
}

.data-title {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    margin-bottom: 15px;
}

.data-item {
    margin-bottom: 13px;
}

.data-item:last-child {
    margin-bottom: 0;
}

.data-item small {
    display: block;
    color: #a08f8d;
    font-size: 10px;
    margin-bottom: 5px;
}

.data-item strong {
    display: block;
    color: #573b3e;
    font-size: 13px;
    font-weight: 600;
}

/* FORM IDENTITAS */
.form-label {
    color: #573b3e;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 7px;
}

.form-control {
    padding: 12px 13px;
    border: 1px solid #e7dcd7;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 17px;
}

.form-control:focus {
    border-color: #8b2635;
    box-shadow: 0 0 0 3px rgba(139,38,53,.09);
}

/* INFO */
.info-box {
    background: #f5e8e8;
    color: #75404a;
    padding: 15px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 20px;
}

/* ALERT */
.alert {
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 12px;
    line-height: 1.7;
}

.failed {
    background: #fbeaea;
    color: #9b3434;
}

/* BUTTON */
.button-group {
    display: flex;
    gap: 12px;
    margin-top: 22px;
}

.btn-submit {
    flex: 1;
    border: none;
    background: #681522;
    color: white;
    padding: 15px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .5px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    transition: .2s;
}

.btn-submit:hover {
    background: #8b2635;
    color: white;
}

.btn-back {
    display: inline-block;
    padding: 15px 20px;
    border: 1px solid #eadfda;
    color: #681522;
    background: white;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    text-align: center;
}

.btn-back:hover {
    background: #fbf7f2;
    color: #681522;
}

/* FOOTER */
.footer {
    background: #4e101b;
    color: #e8c9cc;
    text-align: center;
    padding: 25px 15px;
    font-size: 11px;
    letter-spacing: .5px;
}

/* RESPONSIVE */
@media (max-width: 991px) {
    .navbar-custom {
        padding: 9px 4%;
    }

    .navbar-custom .navbar-collapse {
        padding-top: 10px;
    }

    .navbar-custom .navbar-nav {
        gap: 2px;
        align-items: flex-start !important;
    }

    .navbar-custom .nav-link {
        padding: 9px 5px;
        font-size: 11px;
    }

    .navbar-custom .nav-admin {
        margin-top: 5px;
    }
}

@media (max-width: 576px) {
    .logo {
        font-size: 14px;
        gap: 7px;
    }

    .logo img {
        width: 32px;
        height: 32px;
    }

    .navbar-toggler {
        padding: 4px 7px;
    }

    .hero {
        min-height: auto;
        padding: 48px 7% 70px;
    }

    .hero h1 {
        font-size: 32px;
    }

    .hero-label {
        font-size: 9px;
        letter-spacing: 2px;
    }

    .hero p {
        font-size: 12px;
    }

    .main {
        padding: 0 14px;
        margin-top: -30px;
    }

    .form-card {
        padding: 24px 18px;
    }

    .form-top h2 {
        font-size: 25px;
    }

    .button-group {
        flex-direction: column;
    }

    .btn-back {
        text-align: center;
    }
}

@media (max-width: 360px) {
    .hero h1 {
        font-size: 29px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">

        <a href="index.php" class="navbar-brand text-decoration-none">
            <div class="logo">
                <img src="images (1).png" alt="Logo ITBI">
                <div>PERPUSTAKAAN <span>ITBI.</span></div>
            </div>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#menuNavbar"
                aria-controls="menuNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a href="index.php" class="nav-link">HOME</a>
                </li>

                <li class="nav-item">
                    <a href="katalog.php" class="nav-link">KATALOG</a>
                </li>

                <li class="nav-item">
                    <a href="riwayat_peminjaman.php" class="nav-link">RIWAYAT</a>
                </li>

                <li class="nav-item">
                    <a href="login.php" class="nav-link nav-admin">ADMIN</a>
                </li>

            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">

        <div class="hero-label">LIBRARY • BOOK LOAN</div>

        <h1>Konfirmasi Peminjaman Buku</h1>

        <p>
            Periksa kembali data mahasiswa dan buku sebelum mengirimkan
            pengajuan peminjaman kepada petugas perpustakaan.
        </p>

    </div>
</section>

<!-- MAIN -->
<main class="main">

    <div class="form-card">

        <div class="form-top">

            <div class="tag">BORROWING CONFIRMATION</div>

            <h2>Detail Pengajuan</h2>

            <p>
                <?php if ($mahasiswa) { ?>
                    Data mahasiswa diambil dari kunjungan perpustakaan.
                <?php } else { ?>
                    Silakan isi identitas mahasiswa untuk mengajukan peminjaman buku secara online.
                <?php } ?>
            </p>

        </div>

        <?php if ($error != "") { ?>
            <div class="alert failed">
                <?php echo aman($error); ?>
            </div>
        <?php } ?>

        <!-- DATA MAHASISWA -->
        <div class="data-box">

            <div class="data-title">Data Mahasiswa</div>

            <?php if ($mahasiswa) { ?>

                <div class="data-item">
                    <small>Nomor Induk Mahasiswa</small>
                    <strong><?php echo aman($mahasiswa['nim']); ?></strong>
                </div>

                <div class="data-item">
                    <small>Nama Lengkap</small>
                    <strong><?php echo aman($mahasiswa['nama']); ?></strong>
                </div>

                <div class="data-item">
                    <small>Program Studi</small>
                    <strong><?php echo aman($mahasiswa['program_studi']); ?></strong>
                </div>

            <?php } else { ?>

                <div class="info-box">
                    Kamu mengakses katalog secara online. Isi identitas berikut
                    agar pengajuan peminjaman dapat diproses oleh admin.
                </div>

                <form method="POST" action="ajukan_peminjaman.php?id=<?php echo $id_buku; ?>">

                    <label class="form-label">Nomor Induk Mahasiswa (NIM)</label>
                    <input type="text" name="nim" class="form-control"
                           placeholder="Masukkan NIM"
                           value="<?php echo aman($nim_form); ?>" required>

                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control"
                           placeholder="Masukkan nama lengkap"
                           value="<?php echo aman($nama_form); ?>" required>

                    <label class="form-label">Program Studi</label>
                    <input type="text" name="prodi" class="form-control"
                           placeholder="Masukkan program studi"
                           value="<?php echo aman($prodi_form); ?>" required>

                    <label class="form-label">Nomor HP / WhatsApp</label>
                    <input type="tel" name="no_hp" class="form-control"
                           placeholder="Masukkan nomor HP"
                           value="<?php echo aman($no_hp_form); ?>" required>

            <?php } ?>

        </div>

        <!-- DATA BUKU -->
        <div class="data-box">

            <div class="data-title">Buku yang Dipilih</div>

            <div class="data-item">
                <small>Judul Buku</small>
                <strong><?php echo aman($buku['judul_buku']); ?></strong>
            </div>

            <div class="data-item">
                <small>Penulis</small>
                <strong><?php echo aman($buku['penulis']); ?></strong>
            </div>

            <div class="data-item">
                <small>Kategori</small>
                <strong><?php echo aman($buku['nama_kategori'] ?? 'Umum'); ?></strong>
            </div>

            <div class="data-item">
                <small>Stok Tersedia</small>
                <strong><?php echo (int)$buku['stok']; ?> buku</strong>
            </div>

        </div>

        <!-- INFORMASI -->
        <div class="info-box">
            <strong>Informasi Peminjaman</strong><br>
            Pengajuan akan diperiksa oleh petugas perpustakaan.
            Jika disetujui, masa peminjaman adalah 7 hari sejak tanggal
            persetujuan. Buku harus diambil langsung di perpustakaan.
        </div>

        <!-- TOMBOL -->
        <?php if ($mahasiswa) { ?>

            <form method="POST" action="ajukan_peminjaman.php?id=<?php echo $id_buku; ?>">

        <?php } ?>

                <div class="button-group">

                    <a href="katalog.php" class="btn-back">
                        ← Kembali ke Katalog
                    </a>

                    <button
                        type="submit"
                        name="kirim"
                        class="btn-submit"
                        onclick="return confirm('Apakah kamu yakin ingin mengajukan peminjaman buku ini?');">

                        KIRIM PENGAJUAN →

                    </button>

                </div>

        <?php if ($mahasiswa) { ?>
            </form>
        <?php } else { ?>
            </form>
        <?php } ?>

    </div>

</main>

<!-- FOOTER -->
<footer class="footer">
    © <?php echo date('Y'); ?>
    PERPUSTAKAAN INSTITUT TEKNOLOGI DAN BISNIS INDONESIA
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
