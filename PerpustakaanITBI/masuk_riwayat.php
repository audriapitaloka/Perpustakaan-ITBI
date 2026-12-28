
<?php
session_start();
include 'koneksi.php';

$error = "";

if (isset($_POST['masuk'])) {

    $nim = trim($_POST['nim'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM mahasiswa WHERE nim = ? AND no_hp = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "ss", $nim, $no_hp);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);

    if ($hasil && mysqli_num_rows($hasil) > 0) {

        $mahasiswa = mysqli_fetch_assoc($hasil);

        session_regenerate_id(true);

        $_SESSION['id_mahasiswa'] = (int)$mahasiswa['id_mahasiswa'];
        $_SESSION['nim'] = $mahasiswa['nim'];
        $_SESSION['nama'] = $mahasiswa['nama'];
        $_SESSION['program_studi'] = $mahasiswa['program_studi'];

        header("Location: riwayat_peminjaman.php");
        exit;

    } else {
        $error = "NIM atau nomor HP tidak sesuai dengan data mahasiswa.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk Riwayat Peminjaman</title>
<style>
body {
    margin: 0;
    background: #fbf7f2;
    font-family: Arial, sans-serif;
    color: #352529;
}
.container {
    max-width: 420px;
    margin: 80px auto;
    padding: 30px;
    background: white;
    border-radius: 14px;
    box-shadow: 0 5px 25px rgba(0,0,0,.08);
}
h2 {
    color: #681522;
    margin-top: 0;
}
p {
    color: #777;
    font-size: 14px;
    line-height: 1.6;
}
label {
    display: block;
    margin: 17px 0 7px;
    font-size: 13px;
    font-weight: bold;
}
input {
    width: 100%;
    padding: 12px;
    box-sizing: border-box;
    border: 1px solid #ddd;
    border-radius: 7px;
}
button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #681522;
    color: white;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}
.error {
    background: #fbeaea;
    color: #9b3434;
    padding: 12px;
    border-radius: 7px;
    font-size: 13px;
}
.back {
    display: block;
    text-align: center;
    margin-top: 18px;
    color: #681522;
    text-decoration: none;
    font-size: 13px;
}
</style>
</head>
<body>

<div class="container">
    <h2>Masuk Riwayat Peminjaman</h2>
    <p>Masukkan NIM dan nomor HP yang digunakan saat mengajukan peminjaman.</p>

    <?php if ($error != "") { ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <form method="POST">
        <label>NIM</label>
        <input type="text" name="nim" required>

        <label>Nomor HP / WhatsApp</label>
        <input type="tel" name="no_hp" required>

        <button type="submit" name="masuk">LIHAT RIWAYAT →</button>
    </form>

    <a href="index.php" class="back">← Kembali ke HOME</a>
</div>

</body>
</html>
