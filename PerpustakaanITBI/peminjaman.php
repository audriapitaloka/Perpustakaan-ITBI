
<?php
session_start();
include 'koneksi.php';

// PENGAMANAN ADMIN
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

$pesan = "";
$jenis_pesan = "";

// ===============================
// PROSES PERSETUJUAN / PENOLAKAN
// ===============================
if (isset($_POST['proses_peminjaman'])) {

    $id_peminjaman = (int) $_POST['id_peminjaman'];
    $aksi = $_POST['aksi'];

    if ($aksi == 'setujui' || $aksi == 'tolak') {

        mysqli_begin_transaction($koneksi);

        try {

            $query_pinjam = mysqli_query(
                $koneksi,
                "SELECT * FROM peminjaman
                 WHERE id_peminjaman='$id_peminjaman'
                 FOR UPDATE"
            );

            if (!$query_pinjam) {
                throw new Exception(mysqli_error($koneksi));
            }

            $pinjam = mysqli_fetch_assoc($query_pinjam);

            if (!$pinjam) {
                throw new Exception("Data pengajuan tidak ditemukan.");
            }

            if (strtolower($pinjam['status']) != 'menunggu') {
                throw new Exception("Pengajuan ini sudah pernah diproses.");
            }

            if ($aksi == 'setujui') {

                $id_buku = (int) $pinjam['id_buku'];

                $query_buku = mysqli_query(
                    $koneksi,
                    "SELECT * FROM buku
                     WHERE id_buku='$id_buku'
                     FOR UPDATE"
                );

                if (!$query_buku) {
                    throw new Exception(mysqli_error($koneksi));
                }

                $buku = mysqli_fetch_assoc($query_buku);

                if (!$buku) {
                    throw new Exception("Data buku tidak ditemukan.");
                }

                if ((int) $buku['stok'] <= 0) {
                    throw new Exception("Stok buku sudah habis.");
                }

                // Kurangi stok buku
                $kurangi_stok = mysqli_query(
                    $koneksi,
                    "UPDATE buku
                     SET stok = stok - 1
                     WHERE id_buku='$id_buku'
                     AND stok > 0"
                );

                if (!$kurangi_stok || mysqli_affected_rows($koneksi) != 1) {
                    throw new Exception("Stok buku gagal diperbarui.");
                }

                // Tanggal persetujuan dan batas pengembalian
                $tanggal_disetujui = date('Y-m-d');
                $tanggal_jatuh_tempo = date('Y-m-d', strtotime('+7 days'));

                $update = mysqli_query(
                    $koneksi,
                    "UPDATE peminjaman SET
                        status='Disetujui',
                        tanggal_disetujui='$tanggal_disetujui',
                        tanggal_jatuh_tempo='$tanggal_jatuh_tempo'
                     WHERE id_peminjaman='$id_peminjaman'
                     AND LOWER(status)='menunggu'"
                );

                if (!$update || mysqli_affected_rows($koneksi) != 1) {
                    throw new Exception("Status peminjaman gagal diperbarui: " . mysqli_error($koneksi));
                }

                mysqli_commit($koneksi);

                header("Location: peminjaman.php?pesan=disetujui");
                exit;

            } else {

                // Tolak pengajuan tanpa mengurangi stok
                $update = mysqli_query(
                    $koneksi,
                    "UPDATE peminjaman SET
                        status='Ditolak'
                     WHERE id_peminjaman='$id_peminjaman'
                     AND LOWER(status)='menunggu'"
                );

                if (!$update || mysqli_affected_rows($koneksi) != 1) {
                    throw new Exception("Pengajuan gagal ditolak: " . mysqli_error($koneksi));
                }

                mysqli_commit($koneksi);

                header("Location: peminjaman.php?pesan=ditolak");
                exit;
            }

        } catch (Exception $e) {

            mysqli_rollback($koneksi);

            $pesan = $e->getMessage();
            $jenis_pesan = "danger";
        }
    }
}

// ===============================
// PESAN HASIL PROSES
// ===============================
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] == 'disetujui') {
        $pesan = "Pengajuan berhasil disetujui. Stok buku berkurang dan batas pengembalian sudah ditentukan.";
        $jenis_pesan = "success";

    } elseif ($_GET['pesan'] == 'ditolak') {
        $pesan = "Pengajuan peminjaman berhasil ditolak.";
        $jenis_pesan = "warning";
    }
}

// ===============================
// FILTER STATUS
// ===============================
$status_filter = "";

if (isset($_GET['status'])) {

    $pilihan_status = $_GET['status'];

    $daftar_status = array(
        'Menunggu',
        'Disetujui',
        'Ditolak',
        'Dikembalikan'
    );

    if (in_array($pilihan_status, $daftar_status, true)) {
        $status_filter = mysqli_real_escape_string(
            $koneksi,
            $pilihan_status
        );
    }
}

// ===============================
// DATA PEMINJAMAN
// ===============================
$sql = "SELECT
            peminjaman.*,
            mahasiswa.nim,
            mahasiswa.nama,
            mahasiswa.program_studi,
            buku.judul_buku,
            buku.penulis
        FROM peminjaman
        LEFT JOIN mahasiswa
            ON peminjaman.id_mahasiswa = mahasiswa.id_mahasiswa
        LEFT JOIN buku
            ON peminjaman.id_buku = buku.id_buku";

if ($status_filter != "") {
    $sql .= " WHERE LOWER(peminjaman.status)=LOWER('$status_filter')";
}

$sql .= " ORDER BY
          CASE
              WHEN LOWER(peminjaman.status)='menunggu' THEN 1
              ELSE 2
          END,
          peminjaman.id_peminjaman DESC";

$query = mysqli_query($koneksi, $sql);

// ===============================
// HITUNG JUMLAH STATUS
// ===============================
$query_menunggu = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='menunggu'"
);

$total_menunggu = mysqli_fetch_assoc($query_menunggu)['total'];

$query_disetujui = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='disetujui'"
);

$total_disetujui = mysqli_fetch_assoc($query_disetujui)['total'];

$query_ditolak = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman
     WHERE LOWER(status)='ditolak'"
);

$total_ditolak = mysqli_fetch_assoc($query_ditolak)['total'];

// ===============================
// WARNA STATUS
// ===============================
function warnaStatus($status) {
    $status = strtolower($status);

    if ($status == 'disetujui') {
        return '#e1f2e5';
    } elseif ($status == 'ditolak') {
        return '#f8dede';
    } elseif ($status == 'dikembalikan') {
        return '#e4e8f5';
    }

    return '#fff0d5';
}

function teksStatus($status) {
    $status = strtolower($status);

    if ($status == 'disetujui') {
        return '#237342';
    } elseif ($status == 'ditolak') {
        return '#a12b35';
    } elseif ($status == 'dikembalikan') {
        return '#465b91';
    }

    return '#a66b15';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Peminjaman | Perpustakaan ITBI</title>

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
    color: #3d2528;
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

/* JUDUL HALAMAN */

.page-heading {
    margin: 35px 0 22px;
}

.page-heading h1 {
    font-family: 'Playfair Display', serif;
    color: #681522;
    font-size: 27px;
    font-weight: 700;
    margin-bottom: 6px;
}

.page-heading p {
    color: #806c6d;
    font-size: 13px;
    margin: 0;
}

/* KONTEN */

.container-content {
    max-width: 1250px;
    margin: 0 auto 35px;
    padding: 0 20px;
}

/* ALERT */

.alert {
    padding: 14px 17px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

.alert-success {
    background: #e1f2e5;
    color: #237342;
}

.alert-warning {
    background: #fff0d5;
    color: #8b601d;
}

.alert-danger {
    background: #f8dede;
    color: #a12b35;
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
    padding: 22px;
    border-radius: 9px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
    border-left: 4px solid #8b2635;
}

.stat-card p {
    color: #766666;
    font-size: 13px;
    margin: 0 0 10px;
}

.stat-card h2 {
    color: #681522;
    font-size: 29px;
    margin: 0;
    font-weight: 700;
}

/* PANEL */

.panel {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.panel h2 {
    font-family: 'Playfair Display', serif;
    color: #681522;
    font-size: 22px;
    margin: 0 0 20px;
}

/* FILTER */

.filter {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.filter a {
    text-decoration: none;
    padding: 10px 15px;
    border-radius: 5px;
    background: #f4ece8;
    color: #681522;
    font-size: 12px;
    font-weight: 700;
}

.filter a.active {
    background: #681522;
    color: white;
}

.filter a:hover {
    background: #8b2635;
    color: white;
}

/* TABEL */

.table-wrap {
    overflow-x: auto;
    border-radius: 7px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th {
    background: #681522;
    color: white;
    padding: 14px 12px;
    text-align: left;
    font-size: 12px;
    white-space: nowrap;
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

td small {
    color: #907f7f;
    font-size: 11px;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* AKSI */

.aksi {
    display: flex;
    gap: 7px;
}

.aksi form {
    margin: 0;
}

.btn-aksi {
    border: none;
    display: inline-block;
    padding: 9px 12px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.btn-setuju {
    background: #e1f2e5;
    color: #237342;
}

.btn-setuju:hover {
    background: #cce8d3;
}

.btn-tolak {
    background: #f8dede;
    color: #a12b35;
}

.btn-tolak:hover {
    background: #f1caca;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #766666;
}

/* FOOTER */

footer {
    background: #4e101b;
    color: #f5dfe1;
    text-align: center;
    padding: 23px 15px;
    margin-top: 60px;
    font-size: 12px;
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

@media (max-width: 800px) {

    .stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .panel {
        padding: 17px;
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

    .page-heading {
        margin: 27px 0 18px;
    }

    .page-heading h1 {
        font-size: 23px;
    }

    .page-heading p {
        font-size: 12px;
        line-height: 1.8;
    }

    .container-content {
        padding: 0 13px;
        margin-bottom: 25px;
    }

    .stat-card {
        padding: 18px;
    }

    .stat-card h2 {
        font-size: 25px;
    }

    .filter {
        gap: 7px;
    }

    .filter a {
        padding: 9px 11px;
        font-size: 11px;
    }

    .panel h2 {
        font-size: 19px;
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
                    <a href="peminjaman.php" class="nav-link active">PEMINJAMAN</a>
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

<div class="container-content">

    <div class="page-heading">
        <h1>Manajemen Peminjaman</h1>
        <p>Periksa dan kelola pengajuan peminjaman buku mahasiswa.</p>
    </div>

    <?php if ($pesan != "") { ?>

        <div class="alert alert-<?php echo $jenis_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>

    <?php } ?>

    <!-- STATISTIK -->

    <div class="stats">

        <div class="stat-card">
            <p>Pengajuan Menunggu</p>
            <h2><?php echo $total_menunggu; ?></h2>
        </div>

        <div class="stat-card">
            <p>Peminjaman Disetujui</p>
            <h2><?php echo $total_disetujui; ?></h2>
        </div>

        <div class="stat-card">
            <p>Pengajuan Ditolak</p>
            <h2><?php echo $total_ditolak; ?></h2>
        </div>

    </div>

    <!-- DAFTAR PEMINJAMAN -->

    <div class="panel">

        <h2>Daftar Pengajuan Peminjaman</h2>

        <!-- FILTER STATUS -->

        <div class="filter">

            <a href="peminjaman.php"
               class="<?php echo $status_filter == '' ? 'active' : ''; ?>">
                Semua
            </a>

            <a href="peminjaman.php?status=Menunggu"
               class="<?php echo $status_filter == 'Menunggu' ? 'active' : ''; ?>">
                Menunggu
            </a>

            <a href="peminjaman.php?status=Disetujui"
               class="<?php echo $status_filter == 'Disetujui' ? 'active' : ''; ?>">
                Disetujui
            </a>

            <a href="peminjaman.php?status=Ditolak"
               class="<?php echo $status_filter == 'Ditolak' ? 'active' : ''; ?>">
                Ditolak
            </a>

            <a href="peminjaman.php?status=Dikembalikan"
               class="<?php echo $status_filter == 'Dikembalikan' ? 'active' : ''; ?>">
                Dikembalikan
            </a>

        </div>

        <!-- TABEL -->

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Mahasiswa</th>
                        <th>NIM</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Tanggal Disetujui</th>
                        <th>Batas Kembali</th>
                        <th>Status</th>
                        <th>Aksi</th>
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
                            <strong>
                                <?php echo htmlspecialchars($data['nama'] ?? '-'); ?>
                            </strong>
                            <br>
                            <small>
                                <?php echo htmlspecialchars($data['program_studi'] ?? '-'); ?>
                            </small>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($data['nim'] ?? '-'); ?>
                        </td>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($data['judul_buku'] ?? '-'); ?>
                            </strong>
                            <br>
                            <small>
                                <?php echo htmlspecialchars($data['penulis'] ?? '-'); ?>
                            </small>
                        </td>

                        <td>
                            <?php
                            echo !empty($data['tanggal_pengajuan'])
                                ? date('d-m-Y H:i', strtotime($data['tanggal_pengajuan']))
                                : '-';
                            ?>
                        </td>

                        <td>
                            <?php
                            echo !empty($data['tanggal_disetujui'])
                                ? date('d-m-Y', strtotime($data['tanggal_disetujui']))
                                : '-';
                            ?>
                        </td>

                        <td>
                            <?php
                            echo !empty($data['tanggal_jatuh_tempo'])
                                ? date('d-m-Y', strtotime($data['tanggal_jatuh_tempo']))
                                : '-';
                            ?>
                        </td>

                        <td>

                            <span class="status"
                                style="background:<?php echo warnaStatus($data['status']); ?>;
                                color:<?php echo teksStatus($data['status']); ?>;">

                                <?php echo htmlspecialchars($data['status']); ?>

                            </span>

                        </td>

                        <td>

                            <?php if (strtolower($data['status']) == 'menunggu') { ?>

                                <div class="aksi">

                                    <form method="POST"
                                        onsubmit="return confirm('Setujui pengajuan peminjaman buku ini?');">

                                        <input type="hidden"
                                            name="id_peminjaman"
                                            value="<?php echo $data['id_peminjaman']; ?>">

                                        <input type="hidden"
                                            name="aksi"
                                            value="setujui">

                                        <button type="submit"
                                            name="proses_peminjaman"
                                            value="1"
                                            class="btn-aksi btn-setuju">
                                            Setujui
                                        </button>

                                    </form>

                                    <form method="POST"
                                        onsubmit="return confirm('Yakin ingin menolak pengajuan ini?');">

                                        <input type="hidden"
                                            name="id_peminjaman"
                                            value="<?php echo $data['id_peminjaman']; ?>">

                                        <input type="hidden"
                                            name="aksi"
                                            value="tolak">

                                        <button type="submit"
                                            name="proses_peminjaman"
                                            value="1"
                                            class="btn-aksi btn-tolak">
                                            Tolak
                                        </button>

                                    </form>

                                </div>

                            <?php } else { ?>

                                <span style="color:#999; font-size:12px;">
                                    Sudah diproses
                                </span>

                            <?php } ?>

                        </td>

                    </tr>

                <?php
                    }

                } else {
                ?>

                    <tr>
                        <td colspan="9" class="empty">
                            Belum ada data peminjaman.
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
    © <?php echo date('Y'); ?>
    Perpustakaan Institut Teknologi dan Bisnis Indonesia
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
