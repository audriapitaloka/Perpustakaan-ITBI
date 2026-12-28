
<?php
session_start();
include 'koneksi.php';

$id_mahasiswa = isset($_SESSION['id_mahasiswa'])
    ? (int) $_SESSION['id_mahasiswa']
    : 0;

if ($id_mahasiswa == 0) {
    header("Location: index.php");
    exit;
}

// MENGAMBIL INFORMASI MAHASISWA
$query_mahasiswa = mysqli_query(
    $koneksi,
    "SELECT nim, nama, program_studi
     FROM mahasiswa
     WHERE id_mahasiswa='$id_mahasiswa'
     LIMIT 1"
);

$mahasiswa = mysqli_fetch_assoc($query_mahasiswa);

// MENGAMBIL RIWAYAT PEMINJAMAN
$query = mysqli_query(
    $koneksi,
    "SELECT peminjaman.*, buku.judul_buku, buku.penulis,
            kategori.nama_kategori
     FROM peminjaman
     LEFT JOIN buku ON peminjaman.id_buku = buku.id_buku
     LEFT JOIN kategori ON buku.id_kategori = kategori.id_kategori
     WHERE peminjaman.id_mahasiswa='$id_mahasiswa'
     ORDER BY peminjaman.id_peminjaman DESC"
);

// WARNA STATUS
function warnaStatus($status) {
    $status = strtolower(trim($status));

    if ($status == 'disetujui') {
        return '#dff3e5';
    } elseif ($status == 'ditolak') {
        return '#f8dede';
    } elseif ($status == 'dikembalikan') {
        return '#e4e8f5';
    }

    return '#fff0d5';
}

// TEKS STATUS
function teksStatus($status) {
    $status = strtolower(trim($status));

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
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Riwayat Peminjaman | Perpustakaan ITBI</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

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

/* HERO */
.hero {
    background: #681522;
    color: white;
    padding: 55px 8%;
}

.hero-content {
    max-width: 800px;
}

.hero-label {
    color: #e5b9b9;
    font-size: 11px;
    letter-spacing: 4px;
    margin-bottom: 17px;
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: 39px;
    font-weight: 600;
    margin: 0 0 12px;
}

.hero p {
    color: #f0dadd;
    font-size: 14px;
    line-height: 1.8;
    margin: 0;
}

/* CONTENT */
.container-content {
    max-width: 1100px;
    margin: 45px auto 70px;
    padding: 0 20px;
}

.section-title {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    font-weight: 700;
    margin-bottom: 20px;
}

/* KARTU */
.loan-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 18px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.loan-card h3 {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    font-weight: 700;
    margin: 0 0 17px;
}

.loan-card p {
    color: #655858;
    margin: 10px 0;
    font-size: 13px;
    line-height: 1.7;
}

/* STATUS */
.status {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    margin: 5px 0 10px;
}

/* INFORMASI DISETUJUI */
.info-disetujui {
    background: #f0f8f2;
    border-left: 4px solid #378653;
    border-radius: 7px;
    padding: 17px;
    margin-top: 18px;
}

.info-disetujui h4 {
    color: #237342;
    font-size: 14px;
    font-weight: 700;
    margin: 0 0 10px;
}

.info-disetujui p {
    color: #45634e;
    margin: 7px 0;
    font-size: 13px;
    line-height: 1.8;
}

/* INFORMASI STATUS LAINNYA */
.info-menunggu,
.info-ditolak,
.info-dikembalikan {
    padding: 14px 16px;
    border-radius: 7px;
    margin-top: 12px;
    font-size: 13px;
    line-height: 1.8;
}

.info-menunggu {
    background: #fff8e9;
    color: #95651b;
}

.info-ditolak {
    background: #fff0f0;
    color: #a12b35;
}

.info-dikembalikan {
    background: #f0f2fa;
    color: #465b91;
}

/* KOSONG */
.empty {
    background: white;
    padding: 45px 20px;
    border-radius: 12px;
    text-align: center;
    color: #756565;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.empty h3 {
    color: #681522;
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 12px;
}

.empty p {
    font-size: 13px;
    line-height: 1.8;
}

.btn-katalog {
    display: inline-block;
    background: #681522;
    color: white;
    padding: 11px 23px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    transition: .2s;
}

.btn-katalog:hover {
    background: #8b2635;
    color: white;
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
@media(max-width: 991px) {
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

@media(max-width: 550px) {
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
        padding: 45px 7%;
    }

    .hero h1 {
        font-size: 30px;
    }

    .hero-label {
        font-size: 9px;
        letter-spacing: 2px;
    }

    .hero p {
        font-size: 12px;
    }

    .container-content {
        margin-top: 30px;
        padding: 0 14px;
    }

    .loan-card {
        padding: 21px 18px;
    }

    .loan-card h3 {
        font-size: 19px;
    }

    .section-title {
        font-size: 22px;
    }

    .empty {
        padding: 35px 17px;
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
                    <a href="riwayat_peminjaman.php" class="nav-link active">RIWAYAT</a>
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
        <div class="hero-label">LIBRARY • BORROWING HISTORY</div>
        <h1>Riwayat Peminjaman</h1>
        <p>
            Pantau pengajuan dan status peminjaman buku
            perpustakaan melalui halaman ini.
        </p>
    </div>
</section>

<!-- CONTENT -->
<main class="container-content">

    <!-- INFORMASI PEMINJAM -->
    <h2 class="section-title">Informasi Peminjam</h2>

    <div class="loan-card">

        <p>
            <strong>Nama Mahasiswa:</strong>
            <?php echo htmlspecialchars($mahasiswa['nama'] ?? '-'); ?>
        </p>

        <p>
            <strong>NIM:</strong>
            <?php echo htmlspecialchars($mahasiswa['nim'] ?? '-'); ?>
        </p>

        <p>
            <strong>Program Studi:</strong>
            <?php echo htmlspecialchars($mahasiswa['program_studi'] ?? '-'); ?>
        </p>

    </div>

    <!-- DAFTAR PENGAJUAN -->
    <h2 class="section-title">Daftar Pengajuan Buku</h2>

    <?php if ($query && mysqli_num_rows($query) > 0) { ?>

        <?php while ($data = mysqli_fetch_assoc($query)) { ?>

            <?php
            $status = strtolower(trim($data['status'] ?? 'menunggu'));
            ?>

            <div class="loan-card">

                <h3>
                    <?php echo htmlspecialchars($data['judul_buku'] ?? '-'); ?>
                </h3>

                <p>
                    <strong>Penulis:</strong>
                    <?php echo htmlspecialchars($data['penulis'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Kategori:</strong>
                    <?php echo htmlspecialchars($data['nama_kategori'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Tanggal Pengajuan:</strong>
                    <?php
                    echo !empty($data['tanggal_pengajuan'])
                        ? date('d-m-Y H:i', strtotime($data['tanggal_pengajuan']))
                        : '-';
                    ?>
                </p>

                <span class="status"
                    style="background:<?php echo warnaStatus($status); ?>;
                    color:<?php echo teksStatus($status); ?>;">

                    <?php echo htmlspecialchars(ucfirst($status)); ?>

                </span>

                <?php if ($status == 'disetujui') { ?>

                    <div class="info-disetujui">

                        <h4>Pengajuan Peminjaman Disetujui</h4>

                        <p>
                            Pengajuan peminjaman buku kamu telah disetujui
                            oleh admin Perpustakaan ITBI.
                        </p>

                        <p>
                            <strong>Tanggal Disetujui:</strong>
                            <?php
                            echo !empty($data['tanggal_disetujui'])
                                ? date('d-m-Y', strtotime($data['tanggal_disetujui']))
                                : '-';
                            ?>
                        </p>

                        <p>
                            <strong>Batas Pengembalian:</strong>
                            <?php
                            echo !empty($data['tanggal_jatuh_tempo'])
                                ? date('d-m-Y', strtotime($data['tanggal_jatuh_tempo']))
                                : '-';
                            ?>
                        </p>

                        <p>
                            Silakan datang langsung ke Perpustakaan ITBI
                            untuk mengambil buku yang telah diajukan.
                            Tunjukkan identitas mahasiswa kepada petugas
                            perpustakaan saat pengambilan buku.
                        </p>

                        <p>
                            Mohon mengambil buku sesuai ketentuan yang berlaku
                            dan mengembalikannya paling lambat pada tanggal
                            batas pengembalian yang tertera di atas.
                        </p>

                    </div>

                <?php } elseif ($status == 'menunggu') { ?>

                    <div class="info-menunggu">
                        Pengajuan peminjaman kamu sedang menunggu konfirmasi
                        dari admin perpustakaan. Silakan periksa kembali
                        halaman riwayat ini secara berkala.
                    </div>

                <?php } elseif ($status == 'ditolak') { ?>

                    <div class="info-ditolak">
                        Mohon maaf, pengajuan peminjaman buku kamu belum
                        dapat disetujui oleh admin perpustakaan.
                    </div>

                <?php } elseif ($status == 'dikembalikan') { ?>

                    <div class="info-dikembalikan">
                        Buku telah dikembalikan ke Perpustakaan ITBI.
                        Terima kasih telah menggunakan layanan perpustakaan.
                    </div>

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="empty">

            <h3>Belum Ada Riwayat Peminjaman</h3>

            <p>
                Pengajuan peminjaman buku yang kamu lakukan
                akan muncul di halaman ini.
            </p>

            <a href="katalog.php" class="btn-katalog">
                Lihat Katalog Buku
            </a>

        </div>

    <?php } ?>

</main>

<!-- FOOTER -->
<footer class="footer">
    © <?php echo date('Y'); ?>
    PERPUSTAKAAN INSTITUT TEKNOLOGI DAN BISNIS INDONESIA
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
