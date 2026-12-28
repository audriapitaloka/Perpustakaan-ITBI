
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

// HITUNG DATA DASHBOARD
$q_mahasiswa = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM mahasiswa");
$total_mahasiswa = mysqli_fetch_assoc($q_mahasiswa)['total'];

$q_kunjungan = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kunjungan");
$total_kunjungan = mysqli_fetch_assoc($q_kunjungan)['total'];

$q_buku = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM buku");
$total_buku = mysqli_fetch_assoc($q_buku)['total'];

$q_menunggu = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE LOWER(status)='menunggu'");
$total_menunggu = mysqli_fetch_assoc($q_menunggu)['total'];

$q_dipinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE LOWER(status)='disetujui'");
$total_dipinjam = mysqli_fetch_assoc($q_dipinjam)['total'];

$q_kembali = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE LOWER(status)='dikembalikan'");
$total_kembali = mysqli_fetch_assoc($q_kembali)['total'];

// KUNJUNGAN TERBARU
$query_kunjungan = mysqli_query(
    $koneksi,
    "SELECT kunjungan.*, mahasiswa.nim, mahasiswa.nama, mahasiswa.program_studi
     FROM kunjungan
     LEFT JOIN mahasiswa ON kunjungan.id_mahasiswa = mahasiswa.id_mahasiswa
     ORDER BY kunjungan.id_kunjungan DESC
     LIMIT 5"
);

// PEMINJAMAN TERBARU
$query_peminjaman = mysqli_query(
    $koneksi,
    "SELECT peminjaman.*, mahasiswa.nim, mahasiswa.nama, buku.judul_buku
     FROM peminjaman
     LEFT JOIN mahasiswa ON peminjaman.id_mahasiswa = mahasiswa.id_mahasiswa
     LEFT JOIN buku ON peminjaman.id_buku = buku.id_buku
     ORDER BY peminjaman.id_peminjaman DESC
     LIMIT 5"
);

function warnaStatus($status) {
    $status = strtolower(trim($status));

    if ($status == 'disetujui') return '#e1f2e5';
    if ($status == 'ditolak') return '#f8dede';
    if ($status == 'dikembalikan') return '#e4e8f5';

    return '#fff0d5';
}

function teksStatus($status) {
    $status = strtolower(trim($status));

    if ($status == 'disetujui') return '#237342';
    if ($status == 'ditolak') return '#a12b35';
    if ($status == 'dikembalikan') return '#465b91';

    return '#a66b15';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin | Perpustakaan ITBI</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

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
    color: #392d2d;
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

.navbar-toggler {
    padding: 5px 8px;
    border: 1px solid #681522;
    font-size: 14px;
}

.navbar-toggler:focus {
    box-shadow: none;
}

/* CONTENT */

.container-content {
    max-width: 1250px;
    margin: 35px auto;
    padding: 0 20px;
}

/* JUDUL HALAMAN */

.header-page {
    margin-bottom: 25px;
}

.header-page h1 {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 30px;
    margin-bottom: 8px;
}

.header-page p {
    color: #80676a;
    font-size: 13px;
    margin: 0;
}

/* STATISTIK */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
    border-left: 4px solid #8b2635;
}

.stat-card p {
    color: #766666;
    font-size: 13px;
    margin: 0 0 12px;
}

.stat-card h2 {
    color: #681522;
    font-size: 30px;
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
}

.stat-card a {
    display: inline-block;
    margin-top: 13px;
    color: #a12b3b;
    font-size: 12px;
    font-weight: bold;
    text-decoration: none;
}

/* PANEL */

.panel {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.panel h2 {
    color: #681522;
    font-size: 21px;
    margin: 0 0 20px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.panel-header a {
    text-decoration: none;
    color: #a12b3b;
    font-weight: bold;
    font-size: 12px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th {
    background: #681522;
    color: white;
    padding: 14px 12px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee6e2;
    font-size: 13px;
    vertical-align: middle;
}

tr:hover td {
    background: #fffaf7;
}

.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.empty {
    text-align: center;
    color: #766666;
    padding: 30px;
}

/* MENU CEPAT */

.quick-menu {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
}

.quick-menu a {
    background: #fffaf7;
    padding: 20px;
    border: 1px solid #eee3df;
    border-radius: 8px;
    text-decoration: none;
    color: #681522;
    font-size: 14px;
    font-weight: bold;
    transition: .2s;
}

.quick-menu a:hover {
    background: #681522;
    color: white;
    transform: translateY(-2px);
}

.quick-menu small {
    display: block;
    font-weight: normal;
    margin-top: 8px;
    font-size: 12px;
    opacity: .75;
}

/* FOOTER */

footer {
    background: #4e101b;
    color: #f5dfe1;
    text-align: center;
    padding: 22px;
    margin-top: 60px;
    font-size: 13px;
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
}

@media (max-width: 850px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .quick-menu {
        grid-template-columns: repeat(2, 1fr);
    }
}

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

    .container-content {
        margin: 25px auto;
        padding: 0 14px;
    }

    .header-page h1 {
        font-size: 25px;
    }

    .stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .panel {
        padding: 17px;
    }

    .quick-menu {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .quick-menu a {
        padding: 15px;
        font-size: 12px;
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
                    <a href="dashboard.php" class="nav-link active">DASHBOARD</a>
                </li>

                <li class="nav-item">
                    <a href="data_mahasiswa.php" class="nav-link">MAHASISWA</a>
                </li>

                <li class="nav-item">
                    <a href="data_kunjungan.php" class="nav-link">KUNJUNGAN</a>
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

<!-- CONTENT -->

<div class="container-content">

    <div class="header-page">
        <h1>Dashboard Admin</h1>
        <p>Ringkasan aktivitas dan pengelolaan Perpustakaan ITBI.</p>
    </div>

    <!-- STATISTIK -->

    <div class="stats">

        <div class="stat-card">
            <p>Total Mahasiswa</p>
            <h2><?php echo $total_mahasiswa; ?></h2>
            <a href="data_mahasiswa.php">Lihat Mahasiswa →</a>
        </div>

        <div class="stat-card">
            <p>Total Kunjungan</p>
            <h2><?php echo $total_kunjungan; ?></h2>
            <a href="data_kunjungan.php">Lihat Kunjungan →</a>
        </div>

        <div class="stat-card">
            <p>Total Judul Buku</p>
            <h2><?php echo $total_buku; ?></h2>
            <a href="data_buku.php">Kelola Buku →</a>
        </div>

        <div class="stat-card">
            <p>Pengajuan Menunggu</p>
            <h2><?php echo $total_menunggu; ?></h2>
            <a href="peminjaman.php?status=Menunggu">Periksa Pengajuan →</a>
        </div>

        <div class="stat-card">
            <p>Buku Sedang Dipinjam</p>
            <h2><?php echo $total_dipinjam; ?></h2>
            <a href="pengembalian.php?filter=aktif">Lihat Peminjaman →</a>
        </div>

        <div class="stat-card">
            <p>Buku Sudah Dikembalikan</p>
            <h2><?php echo $total_kembali; ?></h2>
            <a href="pengembalian.php?filter=selesai">Lihat Pengembalian →</a>
        </div>

    </div>

    <!-- MENU PENGELOLAAN -->

    <div class="panel">

        <h2>Menu Pengelolaan</h2>

        <div class="quick-menu">

            <a href="data_mahasiswa.php">
                Data Mahasiswa
                <small>Kelola identitas mahasiswa</small>
            </a>

            <a href="data_kunjungan.php">
                Data Kunjungan
                <small>Periksa catatan kehadiran</small>
            </a>

            <a href="data_buku.php">
                Data Buku
                <small>Tambah dan kelola koleksi</small>
            </a>

            <a href="peminjaman.php">
                Peminjaman
                <small>Setujui atau tolak pengajuan</small>
            </a>

            <a href="pengembalian.php">
                Pengembalian
                <small>Catat buku yang kembali</small>
            </a>

            <a href="laporan.php">
                Laporan
                <small>Lihat rekap aktivitas</small>
            </a>

        </div>

    </div>

    <!-- KUNJUNGAN TERBARU -->

    <div class="panel">

        <div class="panel-header">
            <h2>Kunjungan Terbaru</h2>
            <a href="data_kunjungan.php">Lihat Semua →</a>
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>Tanggal Kunjungan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $no = 1;

                if ($query_kunjungan && mysqli_num_rows($query_kunjungan) > 0) {
                    while ($data = mysqli_fetch_assoc($query_kunjungan)) {
                ?>

                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($data['nim'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($data['nama'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($data['program_studi'] ?? '-'); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($data['tanggal_kunjungan'])); ?></td>
                        <td><?php echo date('H:i', strtotime($data['waktu_kunjungan'])); ?></td>
                    </tr>

                <?php
                    }
                } else {
                ?>

                    <tr>
                        <td colspan="6" class="empty">Belum ada data kunjungan.</td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- PEMINJAMAN TERBARU -->

    <div class="panel">

        <div class="panel-header">
            <h2>Peminjaman Terbaru</h2>
            <a href="peminjaman.php">Lihat Semua →</a>
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>NIM</th>
                        <th>Mahasiswa</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $no = 1;

                if ($query_peminjaman && mysqli_num_rows($query_peminjaman) > 0) {
                    while ($data = mysqli_fetch_assoc($query_peminjaman)) {
                ?>

                    <tr>
                        <td><?php echo $no++; ?></td>

                        <td>
                            <?php echo htmlspecialchars($data['nim'] ?? '-'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['nama'] ?? '-'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['judul_buku'] ?? '-'); ?>
                        </td>

                        <td>
                            <?php echo date('d-m-Y H:i', strtotime($data['tanggal_pengajuan'])); ?>
                        </td>

                        <td>
                            <span class="status"
                                style="background:<?php echo warnaStatus($data['status']); ?>; color:<?php echo teksStatus($data['status']); ?>;">
                                <?php echo htmlspecialchars($data['status']); ?>
                            </span>
                        </td>
                    </tr>

                <?php
                    }
                } else {
                ?>

                    <tr>
                        <td colspan="6" class="empty">Belum ada data peminjaman.</td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- FOOTER -->

<footer>
    © <?php echo date('Y'); ?> Perpustakaan Institut Teknologi dan Bisnis Indonesia
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
