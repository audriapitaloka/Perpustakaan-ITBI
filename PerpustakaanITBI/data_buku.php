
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
// TAMBAH KATEGORI
// ===============================
if (isset($_POST['tambah_kategori'])) {

    $nama_kategori = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['nama_kategori'])
    );

    if ($nama_kategori != "") {

        $cek_kategori = mysqli_query(
            $koneksi,
            "SELECT * FROM kategori WHERE nama_kategori='$nama_kategori'"
        );

        if (mysqli_num_rows($cek_kategori) > 0) {
            $pesan = "Kategori tersebut sudah tersedia.";
            $jenis_pesan = "warning";
        } else {

            $simpan_kategori = mysqli_query(
                $koneksi,
                "INSERT INTO kategori (nama_kategori)
                 VALUES ('$nama_kategori')"
            );

            if ($simpan_kategori) {
                $pesan = "Kategori berhasil ditambahkan.";
                $jenis_pesan = "success";
            } else {
                $pesan = "Kategori gagal ditambahkan.";
                $jenis_pesan = "danger";
            }
        }
    }
}

// ===============================
// TAMBAH DAN EDIT BUKU
// ===============================
if (isset($_POST['simpan_buku'])) {

    $id_buku = (int) ($_POST['id_buku'] ?? 0);
    $id_kategori = (int) $_POST['id_kategori'];

    $judul = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['judul_buku'])
    );

    $penulis = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['penulis'])
    );

    $penerbit = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['penerbit'])
    );

    $tahun = (int) $_POST['tahun_terbit'];
    $stok = (int) $_POST['stok'];

    if (
        $judul == "" ||
        $penulis == "" ||
        $id_kategori <= 0 ||
        $tahun < 1901 ||
        $tahun > (int) date('Y') ||
        $stok < 0
    ) {
        $pesan = "Periksa kembali data buku yang kamu masukkan.";
        $jenis_pesan = "warning";

    } else {

        $cek_kategori = mysqli_query(
            $koneksi,
            "SELECT id_kategori FROM kategori
             WHERE id_kategori='$id_kategori'"
        );

        if (mysqli_num_rows($cek_kategori) == 0) {

            $pesan = "Kategori buku tidak ditemukan.";
            $jenis_pesan = "danger";

        } else {

            if ($id_buku > 0) {

                $query = mysqli_query(
                    $koneksi,
                    "UPDATE buku SET
                        id_kategori='$id_kategori',
                        judul_buku='$judul',
                        penulis='$penulis',
                        penerbit='$penerbit',
                        tahun_terbit='$tahun',
                        stok='$stok'
                     WHERE id_buku='$id_buku'"
                );

                if ($query) {
                    header("Location: data_buku.php?pesan=edit");
                    exit;
                } else {
                    $pesan = "Data buku gagal diperbarui.";
                    $jenis_pesan = "danger";
                }

            } else {

                $query = mysqli_query(
                    $koneksi,
                    "INSERT INTO buku
                    (id_kategori, judul_buku, penulis, penerbit, tahun_terbit, stok)
                    VALUES
                    ('$id_kategori', '$judul', '$penulis', '$penerbit', '$tahun', '$stok')"
                );

                if ($query) {
                    header("Location: data_buku.php?pesan=tambah");
                    exit;
                } else {
                    $pesan = "Buku gagal ditambahkan.";
                    $jenis_pesan = "danger";
                }
            }
        }
    }
}

// ===============================
// HAPUS BUKU
// ===============================
if (isset($_POST['hapus_buku'])) {

    $id_hapus = (int) $_POST['id_hapus'];

    $cek_peminjaman = mysqli_query(
        $koneksi,
        "SELECT id_peminjaman FROM peminjaman
         WHERE id_buku='$id_hapus'
         LIMIT 1"
    );

    if (mysqli_num_rows($cek_peminjaman) > 0) {

        $pesan = "Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.";
        $jenis_pesan = "warning";

    } else {

        $hapus = mysqli_query(
            $koneksi,
            "DELETE FROM buku WHERE id_buku='$id_hapus'"
        );

        if ($hapus) {
            header("Location: data_buku.php?pesan=hapus");
            exit;
        } else {
            $pesan = "Buku gagal dihapus.";
            $jenis_pesan = "danger";
        }
    }
}

// ===============================
// PESAN BERHASIL
// ===============================
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] == 'tambah') {
        $pesan = "Buku berhasil ditambahkan ke katalog.";
        $jenis_pesan = "success";

    } elseif ($_GET['pesan'] == 'edit') {
        $pesan = "Data buku berhasil diperbarui.";
        $jenis_pesan = "success";

    } elseif ($_GET['pesan'] == 'hapus') {
        $pesan = "Buku berhasil dihapus.";
        $jenis_pesan = "success";
    }
}

// ===============================
// DATA BUKU UNTUK EDIT
// ===============================
$edit = null;

if (isset($_GET['edit'])) {

    $id_edit = (int) $_GET['edit'];

    $query_edit = mysqli_query(
        $koneksi,
        "SELECT * FROM buku WHERE id_buku='$id_edit'"
    );

    $edit = mysqli_fetch_assoc($query_edit);

    if (!$edit) {
        header("Location: data_buku.php");
        exit;
    }
}

// ===============================
// DATA KATEGORI
// ===============================
$query_kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// ===============================
// PENCARIAN BUKU
// ===============================
$cari = "";

if (isset($_GET['cari'])) {
    $cari = mysqli_real_escape_string(
        $koneksi,
        trim($_GET['cari'])
    );
}

$sql_buku = "SELECT buku.*, kategori.nama_kategori
             FROM buku
             LEFT JOIN kategori
             ON buku.id_kategori = kategori.id_kategori";

if ($cari != "") {
    $sql_buku .= " WHERE buku.judul_buku LIKE '%$cari%'
                   OR buku.penulis LIKE '%$cari%'";
}

$sql_buku .= " ORDER BY buku.id_buku DESC";

$query_buku = mysqli_query($koneksi, $sql_buku);
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Buku | Perpustakaan ITBI</title>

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

/* JUDUL HALAMAN */

.container-content {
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
    margin: 0;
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
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    font-weight: 700;
    margin: 0 0 20px;
}

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
    color: #514343;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #e2d7d5;
    border-radius: 6px;
    outline: none;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #8b2635;
    box-shadow: 0 0 0 3px rgba(129,45,59,.08);
}

/* TOMBOL */

.btn {
    display: inline-block;
    border: none;
    padding: 11px 19px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 700;
    text-decoration: none;
    font-size: 12px;
}

.btn-primary {
    background: #681522;
    color: white;
}

.btn-primary:hover {
    background: #8b2635;
    color: white;
}

.btn-secondary {
    background: #f5e8e8;
    color: #681522;
}

.btn-secondary:hover {
    background: #ead4d5;
    color: #681522;
}

.btn-edit {
    background: #f4e7d2;
    color: #80541d;
}

.btn-edit:hover {
    background: #ebd9b9;
    color: #80541d;
}

.btn-delete {
    background: #f8e0e0;
    color: #a12b35;
}

.btn-delete:hover {
    background: #f1cccc;
    color: #a12b35;
}

/* ALERT */

.alert {
    padding: 13px 16px;
    border-radius: 6px;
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

/* PENCARIAN */

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-form input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #e2d7d5;
    border-radius: 6px;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
}

.search-form input:focus {
    outline: none;
    border-color: #963c4b;
    box-shadow: 0 0 0 3px rgba(129,45,59,.08);
}

/* TABEL */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #681522;
    color: white;
    padding: 14px 12px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee6e2;
    font-size: 13px;
    color: #514343;
    vertical-align: middle;
}

tr:hover td {
    background: #fffaf7;
}

/* STOK */

.stok {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #e1f2e5;
    color: #237342;
    font-weight: 700;
    font-size: 11px;
    white-space: nowrap;
}

.stok-habis {
    background: #f8dede;
    color: #a12b35;
}

/* AKSI */

.aksi {
    display: flex;
    gap: 6px;
    align-items: center;
}

.aksi form {
    margin: 0;
}

/* KATEGORI */

.kategori-box {
    background: #fffaf7;
    padding: 18px;
    border-radius: 8px;
    margin-top: 20px;
}

.kategori-box h3 {
    color: #681522;
    margin: 0 0 15px;
    font-size: 16px;
    font-weight: 700;
}

.kategori-form {
    display: flex;
    gap: 10px;
}

.kategori-form input {
    flex: 1;
    min-width: 0;
    padding: 11px;
    border: 1px solid #e2d7d5;
    border-radius: 6px;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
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
}

/* RESPONSIVE HALAMAN */

@media (max-width: 800px) {

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .panel {
        padding: 18px;
    }

    .search-form,
    .kategori-form {
        flex-direction: column;
    }

    .search-form input,
    .search-form button,
    .search-form a,
    .kategori-form input,
    .kategori-form button {
        width: 100%;
        text-align: center;
    }

    .aksi {
        flex-direction: column;
        align-items: flex-start;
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
        width: 95%;
        margin: 22px auto;
    }

    .header-page h1 {
        font-size: 25px;
    }

    .panel {
        padding: 15px;
    }

    .panel h2 {
        font-size: 19px;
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
                    <a href="data_kunjungan.php" class="nav-link">KUNJUNGAN</a>
                </li>

                <li class="nav-item">
                    <a href="data_buku.php" class="nav-link active">DATA BUKU</a>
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

<div class="container-content">

    <div class="header-page">

        <h1>Manajemen Data Buku</h1>

        <p>
            Kelola koleksi buku dan ketersediaan buku Perpustakaan ITBI.
        </p>

    </div>

    <?php if ($pesan != "") { ?>

        <div class="alert alert-<?php echo $jenis_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>

    <?php } ?>

    <!-- FORM BUKU -->

    <div class="panel">

        <h2>
            <?php echo $edit ? "Edit Data Buku" : "Tambah Buku Baru"; ?>
        </h2>

        <?php if (mysqli_num_rows($query_kategori) > 0) { ?>

        <form method="POST" action="">

            <input type="hidden" name="id_buku"
                value="<?php echo $edit ? $edit['id_buku'] : ''; ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Judul Buku</label>

                    <input type="text" name="judul_buku"
                        placeholder="Masukkan judul buku"
                        value="<?php echo $edit ? htmlspecialchars($edit['judul_buku']) : ''; ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Penulis</label>

                    <input type="text" name="penulis"
                        placeholder="Nama penulis"
                        value="<?php echo $edit ? htmlspecialchars($edit['penulis']) : ''; ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Penerbit</label>

                    <input type="text" name="penerbit"
                        placeholder="Nama penerbit"
                        value="<?php echo $edit ? htmlspecialchars($edit['penerbit'] ?? '') : ''; ?>">
                </div>

                <div class="form-group">
                    <label>Kategori</label>

                    <select name="id_kategori" required>

                        <option value="">-- Pilih Kategori --</option>

                        <?php
                        mysqli_data_seek($query_kategori, 0);

                        while ($kat = mysqli_fetch_assoc($query_kategori)) {
                        ?>

                            <option value="<?php echo $kat['id_kategori']; ?>"
                                <?php
                                if ($edit && $edit['id_kategori'] == $kat['id_kategori']) {
                                    echo "selected";
                                }
                                ?>>
                                <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                            </option>

                        <?php } ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Tahun Terbit</label>

                    <input type="number" name="tahun_terbit"
                        min="1901" max="<?php echo date('Y'); ?>"
                        placeholder="Contoh: 2024"
                        value="<?php echo $edit ? htmlspecialchars($edit['tahun_terbit']) : ''; ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Jumlah Stok</label>

                    <input type="number" name="stok"
                        min="0"
                        placeholder="Jumlah buku tersedia"
                        value="<?php echo $edit ? htmlspecialchars($edit['stok']) : '1'; ?>"
                        required>
                </div>

            </div>

            <button type="submit" name="simpan_buku" class="btn btn-primary">
                <?php echo $edit ? "Simpan Perubahan" : "Tambah Buku"; ?>
            </button>

            <?php if ($edit) { ?>

                <a href="data_buku.php" class="btn btn-secondary">
                    Batal
                </a>

            <?php } ?>

        </form>

        <?php } else { ?>

            <div class="alert alert-warning">
                Belum ada kategori buku. Tambahkan kategori terlebih dahulu di bagian bawah.
            </div>

        <?php } ?>

        <!-- TAMBAH KATEGORI -->

        <div class="kategori-box">

            <h3>Tambah Kategori Buku</h3>

            <form method="POST" class="kategori-form">

                <input type="text" name="nama_kategori"
                    placeholder="Contoh: Teknologi, Novel, Pendidikan"
                    required>

                <button type="submit" name="tambah_kategori"
                    class="btn btn-primary">
                    Tambah Kategori
                </button>

            </form>

        </div>

    </div>

    <!-- DAFTAR BUKU -->

    <div class="panel">

        <h2>Daftar Koleksi Buku</h2>

        <form method="GET" class="search-form">

            <input type="text" name="cari"
                placeholder="Cari judul buku atau penulis..."
                value="<?php echo htmlspecialchars($cari); ?>">

            <button type="submit" class="btn btn-primary">
                Cari Buku
            </button>

            <a href="data_buku.php" class="btn btn-secondary">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $no = 1;

                if (mysqli_num_rows($query_buku) > 0) {

                    while ($buku = mysqli_fetch_assoc($query_buku)) {
                ?>

                    <tr>

                        <td><?php echo $no++; ?></td>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($buku['judul_buku']); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($buku['penulis']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($buku['penerbit'] ?? '-'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($buku['nama_kategori'] ?? '-'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($buku['tahun_terbit']); ?>
                        </td>

                        <td>

                            <?php if ($buku['stok'] > 0) { ?>

                                <span class="stok">
                                    <?php echo $buku['stok']; ?> tersedia
                                </span>

                            <?php } else { ?>

                                <span class="stok stok-habis">
                                    Habis
                                </span>

                            <?php } ?>

                        </td>

                        <td>

                            <div class="aksi">

                                <a href="data_buku.php?edit=<?php echo $buku['id_buku']; ?>"
                                    class="btn btn-edit">
                                    Edit
                                </a>

                                <form method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus buku ini?');">

                                    <input type="hidden" name="id_hapus"
                                        value="<?php echo $buku['id_buku']; ?>">

                                    <button type="submit" name="hapus_buku"
                                        class="btn btn-delete">
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php
                    }
                } else {
                ?>

                    <tr>
                        <td colspan="8" style="text-align:center;padding:30px;">
                            Belum ada data buku.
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
