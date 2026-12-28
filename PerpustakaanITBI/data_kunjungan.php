
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

$cari = "";

if (isset($_GET['cari'])) {
    $cari = mysqli_real_escape_string($koneksi, trim($_GET['cari']));
}

// MENGAMBIL DATA KUNJUNGAN
$sql = "SELECT kunjungan.*, mahasiswa.nim, mahasiswa.nama,
               mahasiswa.program_studi, mahasiswa.no_hp
        FROM kunjungan
        JOIN mahasiswa ON kunjungan.id_mahasiswa = mahasiswa.id_mahasiswa
        WHERE mahasiswa.nim LIKE '%$cari%'
        OR mahasiswa.nama LIKE '%$cari%'
        ORDER BY kunjungan.id_kunjungan DESC";

$query = mysqli_query($koneksi, $sql);

// MENGHITUNG TOTAL KUNJUNGAN
$total_query = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kunjungan");
$total_data = mysqli_fetch_assoc($total_query);
$total_kunjungan = $total_data['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Kunjungan | Perpustakaan ITBI</title>

<!-- BOOTSTRAP 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- GOOGLE FONT -->
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #fbf7f2;
    font-family: 'DM Sans', sans-serif;
    color: #3d2528;
}

/* =========================
   NAVBAR SAMA SEPERTI INDEX
========================= */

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

.navbar-custom .nav-link:hover,
.navbar-custom .nav-link.active {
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
.navbar-custom .nav-link[href="logout.php"] {
    background: #681522;
    color: white !important;
    padding: 9px 16px;
    border-radius: 6px;
    margin-left: 5px;
    transition: 0.3s;
}

.navbar-custom .nav-link[href="logout.php"]:hover {
    background: #8b2635;
    color: white !important;
}
/* HALAMAN */

.container-main {
    width: 92%;
    max-width: 1200px;
    margin: 35px auto;
}

.header-page {
    margin-bottom: 25px;
}

.header-page h1 {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    margin-bottom: 8px;
}

.header-page p {
    color: #80676a;
    font-size: 13px;
}

/* SUMMARY */

.summary {
    background: white;
    border-left: 5px solid #681522;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(70, 20, 30, 0.06);
    margin-bottom: 25px;
}

.summary small {
    color: #80676a;
    font-size: 12px;
}

.summary h2 {
    margin: 8px 0;
    color: #681522;
    font-size: 30px;
    font-weight: bold;
}

/* PANEL DATA */

.panel-data {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 4px 18px rgba(70, 20, 30, 0.06);
}

/* PENCARIAN */

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-form input {
    height: 42px;
    border: 1px solid #e4d5d6;
    border-radius: 6px;
    padding: 10px;
    width: 100%;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    outline: none;
}

.search-form input:focus {
    border-color: #963c4b;
    box-shadow: 0 0 0 3px rgba(129,45,59,.08);
}

.btn-red {
    background: #681522;
    color: white;
    border: none;
    border-radius: 6px;
    padding: 10px 18px;
    font-size: 13px;
    white-space: nowrap;
}

.btn-red:hover {
    background: #8b2635;
    color: white;
}

.btn-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f5e8e8;
    color: #681522;
    border: none;
    border-radius: 6px;
    padding: 10px 18px;
    font-size: 13px;
    text-decoration: none;
    white-space: nowrap;
}

.btn-reset:hover {
    background: #ead4d5;
    color: #681522;
}

/* TABEL */

.table-responsive {
    border: none;
}

.table {
    margin-bottom: 0;
    min-width: 850px;
}

.table thead th {
    background: #681522;
    color: white;
    padding: 14px 12px;
    font-size: 12px;
    font-weight: 700;
    border-color: #681522;
    vertical-align: middle;
    white-space: nowrap;
}

.table tbody td {
    padding: 13px 12px;
    font-size: 13px;
    color: #514343;
    vertical-align: middle;
}

.table tbody tr:hover td {
    background: #fff8f3;
}

.badge-kunjungan {
    display: inline-block;
    background: #e8c9cc;
    color: #681522;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.empty {
    text-align: center;
    padding: 30px !important;
    color: #80676a;
}

/* KEMBALI */

.btn-back {
    display: inline-block;
    margin-bottom: 20px;
    color: #681522;
    font-size: 12px;
    font-weight: bold;
    text-decoration: none;
}

.btn-back:hover {
    color: #a12b3b;
}

/* FOOTER */

footer {
    background: #4e101b;
    padding: 29px 15px;
    color: #e9d4d5;
    text-align: center;
    font-size: 11px;
    line-height: 2;
    margin-top: 60px;
}

footer strong {
    letter-spacing: 1px;
    color: white;
}

/* RESPONSIVE NAVBAR */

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

/* RESPONSIVE HALAMAN */

@media (max-width: 600px) {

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

    .container-main {
        width: 95%;
        margin: 22px auto;
    }

    .header-page h1 {
        font-size: 25px;
    }

    .panel-data {
        padding: 15px;
    }

    .search-form {
        flex-direction: column;
    }

    .search-form input,
    .search-form button,
    .search-form a {
        width: 100%;
        text-align: center;
    }

    .table-responsive {
        border: none;
    }

    footer {
        padding: 24px 18px;
        font-size: 10px;
    }
}

</style>
</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg navbar-custom">

    <div class="container-fluid">

        <a href="dashboard.php" class="navbar-brand text-decoration-none">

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
                    <a href="dashboard.php" class="nav-link">DASHBOARD</a>
                </li>

                <li class="nav-item">
                    <a href="data_mahasiswa.php" class="nav-link">MAHASISWA</a>
                </li>

                <li class="nav-item">
                    <a href="data_kunjungan.php" class="nav-link active">KUNJUNGAN</a>
                </li>

                <li class="nav-item">
                    <a href="data_buku.php" class="nav-link">DATA BUKU</a>
                </li>

                <li class="nav-item">
                    <a href="peminjaman.php" class="nav-link">PEMINJAMAN</a>
                </li>

                <li class="nav-item">
                    <a href="pengembalian.php" class="nav-link">PENGEMBALIAN</a>
                </li>

                <li class="nav-item">
                    <a href="laporan.php" class="nav-link">LAPORAN</a>
                </li>

                <li class="nav-item">
                    <a href="logout.php" class="nav-link">KELUAR</a>
                </li>

            </ul>

        </div>

    </div>

</nav>

<!-- KONTEN -->

<div class="container-main">

    <a href="dashboard.php" class="btn-back">
        ← Kembali ke Dashboard
    </a>

    <div class="header-page">

        <h1>Data Kunjungan Perpustakaan</h1>

        <p>
            Daftar seluruh mahasiswa yang melakukan kunjungan ke perpustakaan ITBI.
        </p>

    </div>

    <!-- TOTAL KUNJUNGAN -->

    <div class="summary">

        <small>Total seluruh kunjungan tercatat</small>

        <h2><?php echo $total_kunjungan; ?></h2>

        <small>
            Setiap kunjungan dihitung sebagai satu data absensi.
        </small>

    </div>

    <!-- TABEL DATA -->

    <div class="panel-data">

        <form method="GET" class="search-form">

            <input
                type="text"
                name="cari"
                placeholder="Cari berdasarkan NIM atau nama mahasiswa..."
                value="<?php echo htmlspecialchars($cari); ?>"
            >

            <button type="submit" class="btn-red">
                Cari
            </button>

            <a href="data_kunjungan.php" class="btn-reset">
                Reset
            </a>

        </form>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>No. HP</th>
                        <th>Tanggal Kunjungan</th>
                        <th>Waktu Kunjungan</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $no = 1;

                if ($query && mysqli_num_rows($query) > 0) {
                    while ($data = mysqli_fetch_assoc($query)) {
                ?>

                    <tr>

                        <td><?php echo $no++; ?></td>

                        <td>
                            <?php echo htmlspecialchars($data['nim']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['nama']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['program_studi']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['no_hp']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['tanggal_kunjungan']); ?>
                        </td>

                        <td>
                            <span class="badge-kunjungan">
                                <?php echo htmlspecialchars($data['waktu_kunjungan']); ?>
                            </span>
                        </td>

                    </tr>

                <?php
                    }
                } else {
                ?>

                    <tr>
                        <td colspan="7" class="empty">
                            Data kunjungan tidak ditemukan.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- FOOTER -->

<footer>

    <strong>
        PERPUSTAKAAN INSTITUT TEKNOLOGI DAN BISNIS INDONESIA
    </strong>

    <br>

    Sistem Informasi Manajemen Perpustakaan Berbasis Web

    <br>

    &copy; <?php echo date('Y'); ?> Perpustakaan ITBI

</footer>

<!-- BOOTSTRAP JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
