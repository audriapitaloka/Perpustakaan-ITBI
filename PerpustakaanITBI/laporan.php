
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

// Filter tanggal
$tanggal_mulai = "";
$tanggal_selesai = "";

if (isset($_GET['tanggal_mulai'])) {
    $tanggal_mulai = $_GET['tanggal_mulai'];
}

if (isset($_GET['tanggal_selesai'])) {
    $tanggal_selesai = $_GET['tanggal_selesai'];
}

// Validasi format tanggal
if ($tanggal_mulai != "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai)) {
    $tanggal_mulai = "";
}

if ($tanggal_selesai != "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) {
    $tanggal_selesai = "";
}

if ($tanggal_mulai != "" && $tanggal_selesai != "" && $tanggal_mulai > $tanggal_selesai) {
    $temp = $tanggal_mulai;
    $tanggal_mulai = $tanggal_selesai;
    $tanggal_selesai = $temp;
}

// Kondisi filter kunjungan
$filter_kunjungan = "";

if ($tanggal_mulai != "") {
    $filter_kunjungan .= " AND tanggal_kunjungan >= '$tanggal_mulai'";
}

if ($tanggal_selesai != "") {
    $filter_kunjungan .= " AND tanggal_kunjungan <= '$tanggal_selesai'";
}

// Kondisi filter peminjaman berdasarkan tanggal pengajuan
$filter_peminjaman = "";

if ($tanggal_mulai != "") {
    $filter_peminjaman .= " AND DATE(tanggal_pengajuan) >= '$tanggal_mulai'";
}

if ($tanggal_selesai != "") {
    $filter_peminjaman .= " AND DATE(tanggal_pengajuan) <= '$tanggal_selesai'";
}

// Total mahasiswa dan buku
$q_mahasiswa = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM mahasiswa");
$d_mahasiswa = mysqli_fetch_assoc($q_mahasiswa);
$total_mahasiswa = $d_mahasiswa['total'];

$q_buku = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM buku");
$d_buku = mysqli_fetch_assoc($q_buku);
$total_buku = $d_buku['total'];

// Total kunjungan sesuai periode
$q_kunjungan = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM kunjungan WHERE 1=1 $filter_kunjungan"
);
$d_kunjungan = mysqli_fetch_assoc($q_kunjungan);
$total_kunjungan = $d_kunjungan['total'];

// Total peminjaman sesuai periode
$q_peminjaman = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman WHERE 1=1 $filter_peminjaman"
);
$d_peminjaman = mysqli_fetch_assoc($q_peminjaman);
$total_peminjaman = $d_peminjaman['total'];

// Status peminjaman
$q_menunggu = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='menunggu' $filter_peminjaman"
);
$d_menunggu = mysqli_fetch_assoc($q_menunggu);
$total_menunggu = $d_menunggu['total'];

$q_disetujui = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='disetujui' $filter_peminjaman"
);
$d_disetujui = mysqli_fetch_assoc($q_disetujui);
$total_disetujui = $d_disetujui['total'];

$q_ditolak = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='ditolak' $filter_peminjaman"
);
$d_ditolak = mysqli_fetch_assoc($q_ditolak);
$total_ditolak = $d_ditolak['total'];

$q_dikembalikan = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='dikembalikan' $filter_peminjaman"
);
$d_dikembalikan = mysqli_fetch_assoc($q_dikembalikan);
$total_dikembalikan = $d_dikembalikan['total'];

// Detail kunjungan
$sql_detail_kunjungan = "
    SELECT kunjungan.*, mahasiswa.nim, mahasiswa.nama,
           mahasiswa.program_studi
    FROM kunjungan
    JOIN mahasiswa ON kunjungan.id_mahasiswa = mahasiswa.id_mahasiswa
    WHERE 1=1 $filter_kunjungan
    ORDER BY kunjungan.tanggal_kunjungan DESC,
             kunjungan.waktu_kunjungan DESC
";

$query_detail_kunjungan = mysqli_query($koneksi, $sql_detail_kunjungan);

// Detail peminjaman
$sql_detail_peminjaman = "
    SELECT peminjaman.*, mahasiswa.nim, mahasiswa.nama,
           buku.judul_buku
    FROM peminjaman
    JOIN mahasiswa ON peminjaman.id_mahasiswa = mahasiswa.id_mahasiswa
    JOIN buku ON peminjaman.id_buku = buku.id_buku
    WHERE 1=1 $filter_peminjaman
    ORDER BY peminjaman.tanggal_pengajuan DESC
";

$query_detail_peminjaman = mysqli_query($koneksi, $sql_detail_peminjaman);

function tanggalIndonesia($tanggal) {
    if (!$tanggal || $tanggal == '0000-00-00') {
        return "-";
    }

    return date('d-m-Y', strtotime($tanggal));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Laporan | Perpustakaan ITBI</title>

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
   NAVBAR SAMA SEPERTI DATA BUKU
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

/* KONTEN */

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
    font-size: 30px;
}

.header-page p {
    color: #80676a;
    font-size: 13px;
}

.btn-back {
    display: inline-block;
    margin-bottom: 20px;
    color: #681522;
    font-weight: 700;
    text-decoration: none;
    font-size: 13px;
}

.btn-back:hover {
    color: #a12b3b;
}

/* FILTER */

.filter-box,
.report-box {
    background: white;
    border-radius: 12px;
    padding: 23px;
    box-shadow: 0 4px 18px rgba(70, 20, 30, 0.06);
    margin-bottom: 25px;
}

.filter-box h4,
.report-box h3 {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    margin-top: 0;
}

.filter-form {
    display: flex;
    align-items: end;
    gap: 15px;
    flex-wrap: wrap;
}

.filter-form .field {
    flex: 1;
    min-width: 180px;
}

.filter-form label {
    display: block;
    margin-bottom: 7px;
    font-size: 12px;
    font-weight: 700;
}

.filter-form input {
    width: 100%;
    height: 42px;
    border: 1px solid #e4d5d6;
    border-radius: 6px;
    padding: 10px;
    font-family: 'DM Sans', sans-serif;
}

.btn-red {
    background: #681522;
    color: white;
    border: none;
    border-radius: 6px;
    padding: 12px 20px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

.btn-red:hover {
    background: #8b2635;
    color: white;
}

/* RINGKASAN */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    border-top: 4px solid #681522;
    box-shadow: 0 4px 15px rgba(70, 20, 30, 0.05);
}

.summary-card small {
    color: #80676a;
    font-size: 12px;
}

.summary-card h2 {
    color: #681522;
    font-weight: 700;
    font-size: 29px;
    margin: 10px 0 0;
}

/* STATUS */

.status-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 25px;
}

.status-card {
    background: #fff;
    border: 1px solid #eadcdd;
    border-radius: 9px;
    padding: 17px;
}

.status-card small {
    color: #80676a;
    font-size: 12px;
}

.status-card h3 {
    color: #681522;
    font-size: 25px;
    font-weight: 700;
    margin: 8px 0 0;
}

/* TABEL */

.report-box h3 {
    margin-bottom: 20px;
    font-size: 21px;
}

.table-responsive {
    border-radius: 7px;
}

.table {
    margin-bottom: 0;
    font-size: 12px;
    min-width: 650px;
}

.table thead {
    background: #681522;
    color: white;
}

.table thead th {
    background: #681522;
    color: white;
    padding: 13px 12px;
    border-color: #8b2635;
    white-space: nowrap;
}

.table th,
.table td {
    vertical-align: middle !important;
    padding: 12px;
}

.table tbody tr:hover {
    background: #fff8f3;
}

.empty {
    text-align: center;
    padding: 25px !important;
    color: #80676a;
}

.print-note {
    color: #80676a;
    font-size: 12px;
    margin-top: 10px;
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
}

/* RESPONSIVE KONTEN */

@media(max-width: 900px) {

    .summary-grid,
    .status-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 768px) {

    .container-main {
        width: 95%;
        margin: 22px auto;
    }

    .filter-box,
    .report-box {
        padding: 15px;
    }

    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }

    .filter-form .field {
        width: 100%;
    }
}

@media(max-width: 600px) {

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

    .header-page h1 {
        font-size: 25px;
    }

    .summary-card {
        padding: 17px;
    }

    .summary-card h2 {
        font-size: 25px;
    }

    .status-card {
        padding: 14px;
    }

    .status-card h3 {
        font-size: 22px;
    }

    .report-box h3 {
        font-size: 19px;
    }
}

/* CETAK LAPORAN */

@media print {

    body {
        background: white;
    }

    .navbar-custom,
    .btn-back,
    .filter-box,
    .no-print {
        display: none !important;
    }

    .container-main {
        width: 100%;
        margin: 0;
    }

    .summary-card,
    .status-card,
    .report-box {
        box-shadow: none;
        break-inside: avoid;
    }

    .report-box {
        border: 1px solid #ddd;
    }

    .table {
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
                    <a href="laporan.php" class="nav-link active">LAPORAN</a>
                </li>

                <li class="nav-item">
                    <a href="logout.php" class="nav-link">KELUAR</a>
                </li>

            </ul>

        </div>

    </div>

</nav>

<div class="container-main">

    <a href="dashboard.php" class="btn-back">
        ← Kembali ke Dashboard
    </a>

    <div class="header-page">
        <h1>Laporan Perpustakaan</h1>
        <p>Rekap data mahasiswa, kunjungan, koleksi buku, dan aktivitas peminjaman perpustakaan ITBI.</p>
    </div>

    <!-- FILTER TANGGAL -->

    <div class="filter-box no-print">

        <h4>Filter Periode Laporan</h4>

        <form method="GET" class="filter-form">

            <div class="field">
                <label>Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai"
                       value="<?php echo htmlspecialchars($tanggal_mulai); ?>">
            </div>

            <div class="field">
                <label>Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai"
                       value="<?php echo htmlspecialchars($tanggal_selesai); ?>">
            </div>

            <button type="submit" class="btn-red">
                Tampilkan Laporan
            </button>

            <a href="laporan.php" class="btn btn-outline-secondary"
               style="padding:11px 18px; font-size:12px;">
                Reset
            </a>

        </form>

    </div>

    <!-- RINGKASAN -->

    <div class="summary-grid">

        <div class="summary-card">
            <small>Total Mahasiswa Terdaftar</small>
            <h2><?php echo $total_mahasiswa; ?></h2>
        </div>

        <div class="summary-card">
            <small>Total Kunjungan</small>
            <h2><?php echo $total_kunjungan; ?></h2>
        </div>

        <div class="summary-card">
            <small>Total Koleksi Buku</small>
            <h2><?php echo $total_buku; ?></h2>
        </div>

        <div class="summary-card">
            <small>Total Pengajuan Peminjaman</small>
            <h2><?php echo $total_peminjaman; ?></h2>
        </div>

    </div>

    <!-- STATUS PEMINJAMAN -->

    <div class="status-grid">

        <div class="status-card">
            <small>Menunggu Persetujuan</small>
            <h3><?php echo $total_menunggu; ?></h3>
        </div>

        <div class="status-card">
            <small>Disetujui</small>
            <h3><?php echo $total_disetujui; ?></h3>
        </div>

        <div class="status-card">
            <small>Ditolak</small>
            <h3><?php echo $total_ditolak; ?></h3>
        </div>

        <div class="status-card">
            <small>Dikembalikan</small>
            <h3><?php echo $total_dikembalikan; ?></h3>
        </div>

    </div>

    <div class="no-print" style="margin-bottom:20px;">
        <button onclick="window.print()" class="btn-red">
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- LAPORAN KUNJUNGAN -->

    <div class="report-box">

        <h3>Rekap Data Kunjungan</h3>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>No</th>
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

                if ($query_detail_kunjungan &&
                    mysqli_num_rows($query_detail_kunjungan) > 0) {

                    while ($data = mysqli_fetch_assoc($query_detail_kunjungan)) {
                ?>

                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($data['nim']); ?></td>
                        <td><?php echo htmlspecialchars($data['nama']); ?></td>
                        <td><?php echo htmlspecialchars($data['program_studi']); ?></td>
                        <td><?php echo tanggalIndonesia($data['tanggal_kunjungan']); ?></td>
                        <td><?php echo htmlspecialchars($data['waktu_kunjungan']); ?></td>
                    </tr>

                <?php
                    }
                } else {
                ?>

                    <tr>
                        <td colspan="6" class="empty">
                            Belum ada data kunjungan pada periode ini.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- LAPORAN PEMINJAMAN -->

    <div class="report-box">

        <h3>Rekap Data Peminjaman</h3>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Tanggal Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $no = 1;

                if ($query_detail_peminjaman &&
                    mysqli_num_rows($query_detail_peminjaman) > 0) {

                    while ($data = mysqli_fetch_assoc($query_detail_peminjaman)) {
                ?>

                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($data['nim']); ?></td>
                        <td><?php echo htmlspecialchars($data['nama']); ?></td>
                        <td><?php echo htmlspecialchars($data['judul_buku']); ?></td>
                        <td>
                            <?php
                            echo !empty($data['tanggal_pengajuan'])
                                ? date('d-m-Y H:i', strtotime($data['tanggal_pengajuan']))
                                : '-';
                            ?>
                        </td>
                        <td><?php echo tanggalIndonesia($data['tanggal_disetujui']); ?></td>
                        <td><?php echo tanggalIndonesia($data['tanggal_jatuh_tempo']); ?></td>
                        <td><?php echo htmlspecialchars($data['status']); ?></td>
                    </tr>

                <?php
                    }
                } else {
                ?>

                    <tr>
                        <td colspan="8" class="empty">
                            Belum ada data peminjaman pada periode ini.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

    <p class="print-note">
        Keterangan: Data mahasiswa dan koleksi buku merupakan jumlah keseluruhan.
        Data kunjungan dan peminjaman mengikuti periode tanggal yang dipilih.
    </p>

</div>

<!-- BOOTSTRAP JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
