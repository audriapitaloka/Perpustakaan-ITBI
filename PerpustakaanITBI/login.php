
<?php
session_start();
include 'koneksi.php';

$error = "";

if (isset($_SESSION['id_admin'])) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_POST['login'])) {

    $username = mysqli_real_escape_string(
        $koneksi,
        trim($_POST['username'])
    );

    $password = $_POST['password'];

    if ($username == "" || $password == "") {
        $error = "Username dan password wajib diisi.";
    } else {

        $query = mysqli_query(
            $koneksi,
            "SELECT * FROM admin WHERE username='$username' LIMIT 1"
        );

        if ($query && mysqli_num_rows($query) > 0) {

            $admin = mysqli_fetch_assoc($query);

            if (password_verify($password, $admin['password'])) {

                session_regenerate_id(true);

                $_SESSION['id_admin'] = $admin['id_admin'];
                $_SESSION['username'] = $admin['username'];

                header("Location: dashboard.php");
                exit;

            } else {
                $error = "Username atau password salah.";
            }

        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login Admin | Perpustakaan ITBI</title>

<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    background: #fbf7f2;
    font-family: Arial, sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 430px;
}

.login-card {
    background: white;
    padding: 40px 35px;
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(70, 20, 30, 0.09);
}

.logo {
    text-align: center;
    margin-bottom: 25px;
}

.logo img {
    width: 75px;
    height: 75px;
    object-fit: contain;
    margin-bottom: 12px;
}

.logo h3 {
    color: #681522;
    font-weight: bold;
    letter-spacing: 1px;
    margin: 5px 0;
}

.logo p {
    color: #80676a;
    font-size: 13px;
}

.login-card h2 {
    color: #681522;
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 8px;
}

.description {
    color: #80676a;
    font-size: 13px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    color: #4e3034;
    font-size: 13px;
    margin-bottom: 8px;
}

.form-control {
    height: 46px;
    border: 1px solid #e4d5d6;
    border-radius: 7px;
    box-shadow: none;
    padding: 10px 13px;
}

.form-control:focus {
    border-color: #8b2635;
    box-shadow: 0 0 0 2px rgba(104, 21, 34, 0.08);
}

.btn-login {
    width: 100%;
    height: 46px;
    background: #681522;
    color: white;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    margin-top: 8px;
}

.btn-login:hover {
    background: #8b2635;
    color: white;
}

.error {
    background: #f9e5e7;
    color: #8b2635;
    padding: 12px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 18px;
}

.back-home {
    display: block;
    text-align: center;
    margin-top: 22px;
    color: #681522;
    text-decoration: none;
    font-size: 13px;
}

.back-home:hover {
    color: #8b2635;
    text-decoration: none;
}

.footer-text {
    text-align: center;
    color: #a18b8d;
    font-size: 11px;
    margin-top: 25px;
}

@media(max-width: 480px) {
    .login-card {
        padding: 30px 22px;
    }
}
</style>
</head>

<body>

<div class="login-container">

    <div class="login-card">

        <div class="logo">
            <img src="images (1).png" alt="Logo ITBI">

            <h3>PERPUSTAKAAN ITBI.</h3>
            <p>Sistem Informasi Manajemen Perpustakaan</p>
        </div>

        <h2>Login Administrator</h2>

        <p class="description">
            Silakan masuk untuk mengelola data perpustakaan.
        </p>

        <?php if ($error != "") { ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <form method="POST">

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" name="login" class="btn-login">
                MASUK
            </button>

        </form>

        <a href="index.php" class="back-home">
            ← Kembali ke halaman utama
        </a>

    </div>

    <div class="footer-text">
        © <?php echo date('Y'); ?> Perpustakaan Institut Teknologi dan Bisnis Indonesia
    </div>

</div>

</body>
</html>
