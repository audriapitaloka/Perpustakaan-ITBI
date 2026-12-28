
<?php
session_start();
include 'koneksi.php';

// Pengamanan admin
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

$id_admin = (int) $_SESSION['id_admin'];
$pesan = "";
$jenis_pesan = "";

// ==================================
// PROSES PENGEMBALIAN BUKU
// ==================================
if (isset($_POST['konfirmasi_kembali'])) {

    $id_peminjaman = (int) $_POST['id_peminjaman'];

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
            throw new Exception("Data peminjaman tidak ditemukan.");
        }

        if (strtolower(trim($pinjam['status'])) != 'disetujui') {
            throw new Exception("Peminjaman ini sudah diproses atau tidak dapat dikembalikan.");
        }

        $id_buku = (int) $pinjam['id_buku'];

        // Periksa data buku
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

        // Cek apakah pengembalian sudah tercatat
        $cek_pengembalian = mysqli_query(
            $koneksi,
            "SELECT * FROM pengembalian
             WHERE id_peminjaman='$id_peminjaman'
             LIMIT 1"
        );

        if (!$cek_pengembalian) {
            throw new Exception(mysqli_error($koneksi));
        }

        if (mysqli_num_rows($cek_pengembalian) > 0) {
            throw new Exception("Pengembalian buku ini sudah tercatat.");
        }

        // Ubah status peminjaman
        $update_status = mysqli_query(
            $koneksi,
            "UPDATE peminjaman
             SET status='Dikembalikan'
             WHERE id_peminjaman='$id_peminjaman'
             AND LOWER(status)='disetujui'"
        );

        if (!$update_status || mysqli_affected_rows($koneksi) != 1) {
            throw new Exception("Status peminjaman gagal diperbarui.");
        }

        // Tambahkan stok buku
        $update_stok = mysqli_query(
            $koneksi,
            "UPDATE buku
             SET stok=stok+1
             WHERE id_buku='$id_buku'"
        );

        if (!$update_stok || mysqli_affected_rows($koneksi) != 1) {
            throw new Exception("Stok buku gagal diperbarui.");
        }

        // Simpan catatan pengembalian
        $tanggal_pengembalian = date('Y-m-d H:i:s');

        $simpan_pengembalian = mysqli_query(
            $koneksi,
            "INSERT INTO pengembalian
            (id_peminjaman, id_admin, tanggal_pengembalian)
            VALUES
            ('$id_peminjaman', '$id_admin', '$tanggal_pengembalian')"
        );

        if (!$simpan_pengembalian) {
            throw new Exception("Data pengembalian gagal disimpan: " . mysqli_error($koneksi));
        }

        mysqli_commit($koneksi);

        header("Location: pengembalian.php?pesan=berhasil");
        exit;

    } catch (Exception $e) {

        mysqli_rollback($koneksi);

        $pesan = $e->getMessage();
        $jenis_pesan = "danger";
    }
}

// ==================================
// PESAN BERHASIL
// ==================================
if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil') {
    $pesan = "Pengembalian berhasil dicatat. Status peminjaman dan stok buku telah diperbarui.";
    $jenis_pesan = "success";
}

// ==================================
// FILTER DATA
// ==================================
$filter = "";

if (isset($_GET['filter'])) {
    $pilihan = $_GET['filter'];

    if ($pilihan == 'aktif' || $pilihan == 'selesai') {
        $filter = $pilihan;
    }
}

// ==================================
// DATA PEMINJAMAN
// ==================================
$sql = "SELECT
            peminjaman.*,
            mahasiswa.nim,
            mahasiswa.nama,
            mahasiswa.program_studi,
            buku.judul_buku,
            buku.penulis,
            pengembalian.tanggal_pengembalian
        FROM peminjaman
        LEFT JOIN mahasiswa
            ON peminjaman.id_mahasiswa = mahasiswa.id_mahasiswa
        LEFT JOIN buku
            ON peminjaman.id_buku = buku.id_buku
        LEFT JOIN pengembalian
            ON peminjaman.id_peminjaman = pengembalian.id_peminjaman";

if ($filter == 'aktif') {
    $sql .= " WHERE LOWER(peminjaman.status)='disetujui'";
} elseif ($filter == 'selesai') {
    $sql .= " WHERE LOWER(peminjaman.status)='dikembalikan'";
} else {
    $sql .= " WHERE LOWER(peminjaman.status) IN ('disetujui','dikembalikan')";
}

$sql .= " ORDER BY peminjaman.id_peminjaman DESC";

$query = mysqli_query($koneksi, $sql);

// ==================================
// HITUNG DATA
// ==================================
$query_aktif = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM peminjaman
     WHERE LOWER(status)='disetujui'"
);

$total_aktif = mysqli_fetch_assoc($query_aktif)['total'];

$query_selesai = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM peminjaman
     WHERE LOWER(status)='dikembalikan'"
);

$total_selesai = mysqli_fetch_assoc($query_selesai)['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengembalian Buku | Perpustakaan ITBI</title>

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
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 13px;
}

.alert-success {
    background: #e1f2e5;
    color: #237342;
}

.alert-danger {
    background: #f8dede;
    color: #a12b35;
}

/* STATISTIK */

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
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
    font-size: 21px;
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

/* TOMBOL */

.btn {
    border: none;
    display: inline-block;
    padding: 10px 13px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.btn-kembali {
    background: #e1f2e5;
    color: #237342;
}

.btn-kembali:hover {
    background: #cce8d3;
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

    .page-heading {
        margin: 27px 0 18px;
    }

    .page-heading h1 {
        font-size: 24px;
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
                    <a href="peminjaman.php" class="nav-link">PEMINJAMAN</a>
                </li>

                <li class="nav-item">
                    <a href="pengembalian.php" class="nav-link active">PENGEMBALIAN</a>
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
        <h1>Manajemen Pengembalian</h1>
        <p>Catat pengembalian buku dan perbarui ketersediaan koleksi perpustakaan.</p>
    </div>

    <?php if ($pesan != "") { ?>
        <div class="alert alert-<?php echo $jenis_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php } ?>

    <!-- STATISTIK -->

    <div class="stats">

        <div class="stat-card">
            <p>Buku Sedang Dipinjam</p>
            <h2><?php echo $total_aktif; ?></h2>
        </div>

        <div class="stat-card">
            <p>Buku Sudah Dikembalikan</p>
            <h2><?php echo $total_selesai; ?></h2>
        </div>

    </div>

    <!-- DAFTAR PENGEMBALIAN -->

    <div class="panel">

        <h2>Daftar Pengembalian Buku</h2>

        <!-- FILTER -->

        <div class="filter">

            <a href="pengembalian.php"
               class="<?php echo $filter == '' ? 'active' : ''; ?>">
                Semua
            </a>

            <a href="pengembalian.php?filter=aktif"
               class="<?php echo $filter == 'aktif' ? 'active' : ''; ?>">
                Sedang Dipinjam
            </a>

            <a href="pengembalian.php?filter=selesai"
               class="<?php echo $filter == 'selesai' ? 'active' : ''; ?>">
                Sudah Dikembalikan
            </a>

        </div>

        <!-- TABEL -->

        <div class="table-wrap">
            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Mahasiswa</th>
                        <th>NIM</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Batas Pengembalian</th>
                        <th>Tanggal Kembali</th>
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
                            <?php
                            echo !empty($data['tanggal_pengembalian'])
                                ? date('d-m-Y H:i', strtotime($data['tanggal_pengembalian']))
                                : '-';
                            ?>
                        </td>

                        <td>
                            <?php if (strtolower(trim($data['status'])) == 'disetujui') { ?>

                                <span class="status"
                                      style="background:#fff0d5;color:#a66b15;">
                                    Sedang Dipinjam
                                </span>

                            <?php } else { ?>

                                <span class="status"
                                      style="background:#e1f2e5;color:#237342;">
                                    Dikembalikan
                                </span>

                            <?php } ?>
                        </td>

                        <td>
                            <?php if (strtolower(trim($data['status'])) == 'disetujui') { ?>

                                <form method="POST"
                                      onsubmit="return confirm('Konfirmasi bahwa buku sudah dikembalikan?');">

                                    <input type="hidden"
                                           name="id_peminjaman"
                                           value="<?php echo $data['id_peminjaman']; ?>">

                                    <button type="submit"
                                            name="konfirmasi_kembali"
                                            class="btn btn-kembali">
                                        Konfirmasi Kembali
                                    </button>

                                </form>

                            <?php } else { ?>

                                <span style="color:#237342;font-weight:700;">
                                    Selesai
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
                            Belum ada data peminjaman buku.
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
