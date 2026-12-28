
<?php
session_start();
include 'koneksi.php';

$cari = "";
$kategori = "";

if (isset($_GET['cari'])) {
    $cari = mysqli_real_escape_string($koneksi, trim($_GET['cari']));
}

if (isset($_GET['kategori'])) {
    $kategori = mysqli_real_escape_string($koneksi, $_GET['kategori']);
}

$sql = "SELECT buku.*, kategori.nama_kategori
        FROM buku
        LEFT JOIN kategori
        ON buku.id_kategori = kategori.id_kategori
        WHERE 1=1";

if ($cari != "") {
    $sql .= " AND (buku.judul_buku LIKE '%$cari%'
              OR buku.penulis LIKE '%$cari%')";
}

if ($kategori != "") {
    $sql .= " AND buku.id_kategori = '$kategori'";
}

$sql .= " ORDER BY buku.judul_buku ASC";

$query_buku = mysqli_query($koneksi, $sql);

$query_kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Katalog Buku | Perpustakaan ITBI</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    background: #fbf7f2;
    color: #443638;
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

/* HEADER */
.hero-katalog {
    background: linear-gradient(120deg, #681522, #8b2635);
    color: white;
    padding: 65px 20px;
    text-align: center;
}

.hero-katalog h1 {
    font-family: 'Playfair Display', serif;
    font-size: 38px;
    font-weight: 700;
    margin-bottom: 12px;
}

.hero-katalog p {
    font-size: 14px;
    margin: 0;
    color: #f4dfe1;
}

/* KONTEN */
.container-katalog {
    width: 90%;
    max-width: 1150px;
    margin: 45px auto 70px;
}

.judul-section {
    font-family: 'Playfair Display', serif;
    color: #681522;
    font-size: 27px;
    font-weight: 700;
    margin-bottom: 8px;
}

.deskripsi-section {
    color: #887779;
    font-size: 13px;
    margin-bottom: 25px;
}

/* PENCARIAN */
.search-box {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(70,30,30,.05);
    margin-bottom: 35px;
}

.form-control,
.form-select {
    min-height: 43px;
    border: 1px solid #e7d9d8;
    border-radius: 7px;
    font-size: 13px;
}

.form-control:focus,
.form-select:focus {
    border-color: #8b2635;
    box-shadow: 0 0 0 3px rgba(139,38,53,.10);
}

.btn-cari {
    background: #681522;
    color: white;
    border: none;
    border-radius: 7px;
    min-height: 43px;
    width: 100%;
    font-size: 13px;
    font-weight: 700;
}

.btn-cari:hover {
    background: #8b2635;
    color: white;
}

.btn-reset {
    display: inline-block;
    color: #8b2635;
    text-decoration: none;
    font-size: 12px;
    margin-top: 12px;
}

/* KARTU BUKU */
.book-card {
    height: 100%;
    background: white;
    border: 1px solid #eee5e0;
    border-radius: 12px;
    overflow: hidden;
    transition: .3s;
    box-shadow: 0 4px 15px rgba(70,30,30,.04);
}

.book-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 9px 22px rgba(70,30,30,.10);
}

/* FOTO BUKU - LAPTOP */
.book-cover {
    height: 250px;
    background: #fbf7f2;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
    overflow: hidden;
}

.book-cover img {
    width: auto;
    height: 100%;
    max-width: 100%;
    object-fit: contain;
    padding: 0;
    border-radius: 3px;
}

.no-cover {
    color: #8b2635;
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    font-weight: 700;
}

.book-content {
    padding: 19px;
}

.book-category {
    display: inline-block;
    background: #f8e9e9;
    color: #8b2635;
    padding: 5px 9px;
    border-radius: 5px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 10px;
}

.book-title {
    font-family: 'Playfair Display', serif;
    font-size: 17px;
    color: #4e2028;
    font-weight: 700;
    margin-bottom: 8px;
    min-height: 42px;
}

.book-info {
    color: #887779;
    font-size: 12px;
    margin-bottom: 6px;
}

.book-stock {
    font-size: 12px;
    font-weight: 700;
    margin: 13px 0;
}

.stock-ada {
    color: #39834d;
}

.stock-habis {
    color: #b52e3c;
}

.btn-pinjam {
    display: block;
    text-align: center;
    background: #681522;
    color: white;
    padding: 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.btn-pinjam:hover {
    background: #8b2635;
    color: white;
}

.btn-disabled {
    display: block;
    text-align: center;
    background: #ddd;
    color: #777;
    padding: 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
}

.empty-box {
    background: white;
    padding: 45px 20px;
    text-align: center;
    border-radius: 12px;
    color: #887779;
    border: 1px solid #eee5e0;
}

.empty-box h4 {
    font-family: 'Playfair Display', serif;
    color: #681522;
    margin-bottom: 10px;
}

/* FOOTER */
footer {
    background: #4e101b;
    color: #f5e8e8;
    text-align: center;
    padding: 23px 15px;
    font-size: 12px;
}

footer p {
    margin: 0;
}

/* TABLET */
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

    .book-cover {
        height: 230px;
        padding: 14px;
    }

    .book-cover img {
        max-width: 100%;
        height: 100%;
    }
}

/* HP */
@media (max-width: 576px) {
    .logo {
        font-size: 14px;
        gap: 7px;
    }

    .logo img {
        width: 32px;
        height: 32px;
    }

    .hero-katalog {
        padding: 48px 15px;
    }

    .hero-katalog h1 {
        font-size: 29px;
    }

    .hero-katalog p {
        font-size: 12px;
    }

    .container-katalog {
        width: 92%;
        margin-top: 32px;
    }

    .judul-section {
        font-size: 23px;
    }

    .search-box {
        padding: 16px;
    }

    .book-cover {
        height: 190px;
        padding: 12px;
    }

    .book-cover img {
        width: auto;
        height: 100%;
        max-width: 100%;
        object-fit: contain;
    }

    .book-content {
        padding: 13px;
    }

    .book-title {
        font-size: 15px;
        min-height: 40px;
    }

    .book-info {
        font-size: 11px;
    }

    .book-stock {
        font-size: 11px;
    }

    .btn-pinjam,
    .btn-disabled {
        font-size: 10px;
        padding: 9px 5px;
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
                    <a href="katalog.php" class="nav-link active">KATALOG</a>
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

<!-- HEADER -->
<section class="hero-katalog">
    <h1>Katalog Buku</h1>
    <p>Temukan berbagai koleksi buku yang tersedia di Perpustakaan ITBI.</p>
</section>

<!-- KONTEN -->
<div class="container-katalog">

    <h2 class="judul-section">Jelajahi Koleksi Buku</h2>

    <p class="deskripsi-section">
        Cari buku berdasarkan judul, penulis, atau kategori yang tersedia.
    </p>

    <!-- PENCARIAN -->
    <div class="search-box">
        <form method="GET" action="katalog.php">
            <div class="row g-2">

                <div class="col-md-6">
                    <input type="text" name="cari"
                           class="form-control"
                           placeholder="Cari judul buku atau nama penulis..."
                           value="<?php echo htmlspecialchars($cari); ?>">
                </div>

                <div class="col-md-4">
                    <select name="kategori" class="form-select">
                        <option value="">Semua Kategori</option>

                        <?php
                        if ($query_kategori) {
                            while ($kat = mysqli_fetch_assoc($query_kategori)) {
                        ?>
                            <option value="<?php echo $kat['id_kategori']; ?>"
                                <?php echo ($kategori == $kat['id_kategori']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                            </option>
                        <?php
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn-cari">CARI BUKU</button>
                </div>

            </div>

            <a href="katalog.php" class="btn-reset">Reset pencarian</a>
        </form>
    </div>

    <!-- DAFTAR BUKU -->
    <div class="row g-4">

        <?php if ($query_buku && mysqli_num_rows($query_buku) > 0) { ?>

            <?php while ($buku = mysqli_fetch_assoc($query_buku)) { ?>

                <div class="col-lg-4 col-md-6 col-sm-6">
                    <div class="book-card">

                        <div class="book-cover">
                            <?php if (!empty($buku['gambar'])) { ?>
                                <img
                                    src="images/buku/<?php echo htmlspecialchars($buku['gambar']); ?>"
                                    alt="Sampul <?php echo htmlspecialchars($buku['judul_buku']); ?>"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <span class="no-cover" style="display:none;">SAMPUL BUKU</span>
                            <?php } else { ?>
                                <span class="no-cover">SAMPUL BUKU</span>
                            <?php } ?>
                        </div>

                        <div class="book-content">

                            <span class="book-category">
                                <?php echo htmlspecialchars($buku['nama_kategori'] ?? 'Umum'); ?>
                            </span>

                            <h5 class="book-title">
                                <?php echo htmlspecialchars($buku['judul_buku']); ?>
                            </h5>

                            <p class="book-info">
                                Penulis:
                                <?php echo htmlspecialchars($buku['penulis']); ?>
                            </p>

                            <p class="book-info">
                                Penerbit:
                                <?php echo htmlspecialchars($buku['penerbit']); ?>
                            </p>

                            <p class="book-info">
                                Tahun Terbit:
                                <?php echo htmlspecialchars($buku['tahun_terbit']); ?>
                            </p>

                            <?php if ($buku['stok'] > 0) { ?>
                                <p class="book-stock stock-ada">
                                    Stok tersedia: <?php echo $buku['stok']; ?>
                                </p>

                                <a href="ajukan_peminjaman.php?id=<?php echo $buku['id_buku']; ?>"
                                   class="btn-pinjam">
                                    AJUKAN PEMINJAMAN
                                </a>
                            <?php } else { ?>
                                <p class="book-stock stock-habis">
                                    Stok sedang habis
                                </p>

                                <span class="btn-disabled">
                                    BUKU TIDAK TERSEDIA
                                </span>
                            <?php } ?>

                        </div>
                    </div>
                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="col-12">
                <div class="empty-box">
                    <h4>Buku Tidak Ditemukan</h4>
                    <p>
                        Maaf, buku yang kamu cari belum tersedia.
                        Silakan coba kata kunci lainnya.
                    </p>
                    <a href="katalog.php" class="btn-pinjam d-inline-block px-4">
                        Lihat Semua Buku
                    </a>
                </div>
            </div>

        <?php } ?>

    </div>
</div>

<!-- FOOTER -->
<footer>
    <p>© <?php echo date('Y'); ?> Perpustakaan ITBI. All Rights Reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
