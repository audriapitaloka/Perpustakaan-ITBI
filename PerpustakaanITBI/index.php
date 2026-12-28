
<?php
session_start();
include 'koneksi.php';

$error = "";
$pilihan = isset($_GET['pilihan']) ? $_GET['pilihan'] : "";

if (isset($_POST['akses_online'])) {

    $_SESSION['akses_online'] = true;

    unset($_SESSION['id_mahasiswa']);
    unset($_SESSION['id_kunjungan']);
    unset($_SESSION['nim']);
    unset($_SESSION['nama']);
    unset($_SESSION['program_studi']);

    header("Location: katalog.php");
    exit;
}

// FORM KUNJUNGAN LANGSUNG
if (isset($_POST['kirim'])) {

    $nim = mysqli_real_escape_string($koneksi, trim($_POST['nim']));
    $nama = mysqli_real_escape_string($koneksi, trim($_POST['nama']));
    $prodi = mysqli_real_escape_string($koneksi, trim($_POST['prodi']));
    $no_hp = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));

    if ($nim == "" || $nama == "" || $prodi == "" || $no_hp == "") {

        $error = "Semua data wajib diisi.";

    } else {

        $cek = mysqli_query($koneksi,
            "SELECT * FROM mahasiswa WHERE nim='$nim'"
        );

        if (!$cek) {

            $error = "Terjadi kesalahan saat memeriksa data mahasiswa.";

        } elseif (mysqli_num_rows($cek) > 0) {

            $mhs = mysqli_fetch_assoc($cek);
            $id = $mhs['id_mahasiswa'];

            $update = mysqli_query($koneksi, "
                UPDATE mahasiswa SET
                    nama='$nama',
                    program_studi='$prodi',
                    no_hp='$no_hp'
                WHERE nim='$nim'
            ");

            if (!$update) {
                $error = "Data mahasiswa gagal diperbarui.";
            }

        } else {

            $simpan = mysqli_query($koneksi, "
                INSERT INTO mahasiswa
                (nim, nama, program_studi, no_hp)
                VALUES
                ('$nim', '$nama', '$prodi', '$no_hp')
            ");

            if ($simpan) {
                $id = mysqli_insert_id($koneksi);
            } else {
                $error = "Data mahasiswa gagal disimpan.";
            }
        }

        if ($error == "") {

            $tanggal = date('Y-m-d');
            $waktu = date('H:i:s');

            $kunjungan = mysqli_query($koneksi, "
                INSERT INTO kunjungan
                (id_mahasiswa, tanggal_kunjungan, waktu_kunjungan)
                VALUES
                ('$id', '$tanggal', '$waktu')
            ");

            if ($kunjungan) {

                $_SESSION['id_mahasiswa'] = $id;
                $_SESSION['nim'] = $nim;
                $_SESSION['nama'] = $nama;
                $_SESSION['program_studi'] = $prodi;
                $_SESSION['id_kunjungan'] = mysqli_insert_id($koneksi);

                unset($_SESSION['akses_online']);

                header("Location: katalog.php");
                exit;

            } else {
                $error = "Kunjungan gagal disimpan.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Perpustakaan ITBI</title>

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
            font-family: 'DM Sans', sans-serif;
            background: #fbf7f2;
            color: #352529;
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
            min-height: 390px;
            padding: 75px 8% 105px;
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
            margin-bottom: 23px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 51px;
            line-height: 1.2;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .hero h1 span {
            color: #e8c4c4;
            font-style: italic;
        }

        .hero p {
            color: #e8d4d4;
            font-size: 14px;
            line-height: 1.9;
            max-width: 550px;
        }

        /* MAIN */

        .main-content {
            max-width: 1120px;
            margin: 35px auto 75px;
            padding: 0 25px;
            position: relative;
            z-index: 3;
        }

        /* FORM */

        .form-card {
            background: #fff;
            border-radius: 17px;
            padding: 38px;
            box-shadow: 0 12px 40px rgba(75,25,35,.08);
        }

        .form-top {
            margin-bottom: 27px;
        }

        .form-top .tag {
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
            font-size: 28px;
            margin-bottom: 8px;
        }

        .form-top p {
            font-size: 12px;
            color: #a08f8d;
            line-height: 1.7;
        }

        .form-label {
            display: block;
            color: #573b3e;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .form-control,
        .form-select {
            padding: 14px 15px;
            border: 1px solid #eadfdd;
            border-radius: 8px;
            background-color: #fdfaf8;
            color: #463638;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #963c4b;
            box-shadow: 0 0 0 3px rgba(129,45,59,.08);
        }

        .form-control::placeholder {
            color: #b8aaa8;
        }

        .btn-submit {
            width: 100%;
            border: none;
            background: #681522;
            color: white;
            padding: 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            cursor: pointer;
            transition: .25s;
        }

        .btn-submit:hover {
            background: #8b2635;
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(104,21,34,.18);
        }

        .alert-custom {
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 12px;
            background: #fbeaea;
            color: #9b3434;
        }

        /* PILIHAN LAYANAN */

        .choice-card {
            height: 100%;
            background: #fff;
            border: 1px solid #eee3e0;
            border-radius: 15px;
            padding: 32px 25px;
            text-align: center;
            transition: .25s;
        }

        .choice-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(75,25,35,.09);
        }

        .choice-icon {
            font-size: 42px;
            margin-bottom: 18px;
        }

        .choice-card h2 {
            font-family: 'Playfair Display', serif;
            color: #681522;
            font-size: 23px;
            margin-bottom: 12px;
        }

        .choice-card p {
            color: #998987;
            font-size: 12px;
            line-height: 1.8;
            min-height: 65px;
        }

        .btn-choice {
            display: block;
            width: 100%;
            padding: 13px;
            margin-top: 20px;
            background: #681522;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: .5px;
            cursor: pointer;
        }

        .btn-choice:hover {
            background: #8b2635;
            color: white;
        }

        .btn-back {
            display: inline-block;
            color: #812d3b;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            margin-top: 20px;
        }

        /* SERVICES */

        .services {
            margin-top: 55px;
            scroll-margin-top: 100px;
        }

        .section-heading {
            text-align: center;
            margin-bottom: 28px;
        }

        .section-heading small {
            color: #a16a70;
            font-size: 10px;
            letter-spacing: 3px;
            font-weight: 700;
        }

        .section-heading h2 {
            font-family: 'Playfair Display', serif;
            color: #681522;
            font-size: 29px;
            margin-top: 10px;
        }

        .section-heading p {
            color: #998987;
            font-size: 12px;
            line-height: 1.8;
        }

        .service {
            height: 100%;
            background: white;
            padding: 25px 22px;
            border: 1px solid #f0e6e3;
            border-radius: 12px;
            transition: .2s;
        }

        .service:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(75,25,35,.07);
        }

        .service-icon {
            width: 43px;
            height: 43px;
            background: #f5e8e8;
            color: #812d3b;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 21px;
            margin-bottom: 16px;
        }

        .service h3 {
            color: #681522;
            font-size: 14px;
            margin-bottom: 9px;
        }

        .service p {
            color: #998987;
            font-size: 12px;
            line-height: 1.8;
            margin-bottom: 0;
        }

        /* FOOTER */

        footer {
            background: #4e101b;
            padding: 29px 15px;
            color: #e9d4d5;
            text-align: center;
            font-size: 11px;
            line-height: 2;
        }

        footer strong {
            letter-spacing: 1px;
            color: white;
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

        @media (max-width: 768px) {

            .hero {
                min-height: auto;
                padding: 48px 7% 75px;
            }

            .hero-label {
                font-size: 9px;
                letter-spacing: 2px;
                margin-bottom: 18px;
            }

            .hero h1 {
                font-size: clamp(30px, 8vw, 40px);
            }

            .hero p {
                font-size: 12px;
            }

            .main-content {
                margin: 30px auto 50px;
                padding: 0 14px;
            }

            .form-card {
                padding: 25px 19px;
            }

            .form-top h2 {
                font-size: 25px;
            }

            .choice-card {
                padding: 27px 20px;
            }

            .choice-card h2 {
                font-size: 21px;
            }

            .choice-card p {
                min-height: auto;
            }

            .services {
                margin-top: 40px;
            }

            .section-heading h2 {
                font-size: 25px;
            }

            footer {
                padding: 24px 18px;
                font-size: 10px;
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
        }

        @media (max-width: 400px) {

            .hero h1 {
                font-size: 30px;
            }

            .form-card {
                padding: 22px 16px;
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
                        <a href="index.php" class="nav-link active">HOME</a>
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

            <div class="hero-label">
                LIBRARY • KNOWLEDGE • INSPIRATION
            </div>

            <h1>
                A Place to Read,<br>
                A Space to <span>Grow.</span>
            </h1>

            <p>
                Selamat datang di Perpustakaan ITBI. Temukan berbagai
                sumber pengetahuan, jelajahi koleksi buku, dan nikmati
                layanan perpustakaan dengan lebih mudah.
            </p>

        </div>

    </section>

    <!-- MAIN -->

    <main class="main-content">

        <?php if ($pilihan == "datang") { ?>

            <!-- FORM KUNJUNGAN -->

            <div class="row justify-content-center">

                <div class="col-lg-9 col-md-11">

                    <div class="form-card">

                        <div class="form-top">

                            <div class="tag">
                                DIGITAL VISITOR FORM
                            </div>

                            <h2>Catat Kunjungan</h2>

                            <p>
                                Silakan lengkapi identitas mahasiswa
                                sebelum memulai kunjungan ke perpustakaan.
                            </p>

                        </div>

                        <?php if ($error != "") { ?>

                            <div class="alert-custom">
                                <?php echo htmlspecialchars($error); ?>
                            </div>

                        <?php } ?>

                        <form method="POST">

                            <div class="mb-3">

                                <label class="form-label">
                                    Nomor Induk Mahasiswa
                                </label>

                                <input type="text"
                                    name="nim"
                                    class="form-control"
                                    placeholder="Masukkan NIM kamu"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Nama Lengkap
                                </label>

                                <input type="text"
                                    name="nama"
                                    class="form-control"
                                    placeholder="Masukkan nama lengkap"
                                    required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Program Studi
                                </label>

                                <select name="prodi" class="form-select" required>

                                    <option value="">Pilih program studi</option>
                                    <option value="Teknik Informatika">Teknik Informatika</option>
                                    <option value="Sistem Informasi">Sistem Informasi</option>
                                    <option value="Sistem Informasi">Teknologi Informasi</option>
                                    <option value="Sistem Informasi">Rekayasa Perangkat Lunak</option>
                                    <option value="Manajemen">Manajemen</option>
                                    <option value="Akuntansi">Akuntansi</option>

                                </select>

                            </div>

                            <div class="mb-4">

                                <label class="form-label">
                                    Nomor HP / WhatsApp
                                </label>

                                <input type="tel"
                                    name="no_hp"
                                    class="form-control"
                                    placeholder="Masukkan nomor HP aktif"
                                    required>

                            </div>

                            <button type="submit"
                                name="kirim"
                                class="btn-submit">

                                KIRIM DATA KUNJUNGAN &nbsp; →

                            </button>

                        </form>

                        <div class="text-center">

                            <a href="index.php" class="btn-back">
                                ← Kembali ke pilihan layanan
                            </a>

                        </div>

                    </div>

                </div>

            </div>

        <?php } else { ?>

            <!-- PILIHAN LAYANAN -->

            <div class="row justify-content-center">

                <div class="col-lg-10">

                    <div class="section-heading">

                        <small>WELCOME TO OUR LIBRARY</small>

                        <h2>Bagaimana Kamu Mengakses Perpustakaan?</h2>

                        <p>
                            Silakan pilih layanan sesuai kebutuhanmu.
                        </p>

                    </div>

                    <div class="row g-4">

                        <!-- PILIHAN DATANG -->

                        <div class="col-md-6">

                            <div class="choice-card">

                                <div class="choice-icon">🏛️</div>

                                <h2>Datang ke Perpustakaan</h2>

                                <p>
                                    Ingin berkunjung, membaca buku,
                                    atau belajar langsung di perpustakaan?
                                    Silakan isi data kunjungan terlebih dahulu.
                                </p>

                                <a href="index.php?pilihan=datang"
                                    class="btn-choice">

                                    ISI DATA KUNJUNGAN →

                                </a>

                            </div>

                        </div>

                        <!-- PILIHAN ONLINE -->

                        <div class="col-md-6">

                            <div class="choice-card">

                                <div class="choice-icon">💻</div>

                                <h2>Tidak Datang ke Perpustakaan</h2>

                                <p>
                                    Ingin melihat koleksi buku atau
                                    mengajukan peminjaman secara online?
                                    Kamu bisa mengakses katalog dari sini.
                                </p>

                                <form method="POST">

                                    <button type="submit"
                                        name="akses_online"
                                        class="btn-choice">

                                        LIHAT KATALOG ONLINE →

                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        <?php } ?>

        <!-- LAYANAN -->

        <section class="services" id="layanan">

            <div class="section-heading">

                <small>OUR LIBRARY SERVICES</small>

                <h2>Jelajahi Layanan Kami</h2>

            </div>

            <div class="row g-3">

                <div class="col-lg-4 col-md-6">

                    <div class="service">

                        <div class="service-icon">📖</div>

                        <h3>Koleksi Buku</h3>

                        <p>
                            Temukan berbagai koleksi buku untuk
                            mendukung kegiatan belajar.
                        </p>

                    </div>

                </div>

                <div class="col-lg-4 col-md-6">

                    <div class="service">

                        <div class="service-icon">⌕</div>

                        <h3>Pencarian Buku</h3>

                        <p>
                            Cari judul buku dan periksa ketersediaannya
                            melalui katalog digital.
                        </p>

                    </div>

                </div>

                <div class="col-lg-4 col-md-12">

                    <div class="service">

                        <div class="service-icon">♧</div>

                        <h3>Peminjaman Buku</h3>

                        <p>
                            Ajukan peminjaman buku dan pantau
                            status persetujuan petugas.
                        </p>

                    </div>

                </div>

            </div>

        </section>

    </main>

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
