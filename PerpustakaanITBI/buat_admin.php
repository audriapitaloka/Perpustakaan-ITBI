<?php
include 'koneksi.php';

$nama_admin = "Administrator";
$username = "admin";
$password = password_hash("itbi", PASSWORD_DEFAULT);

$cek = mysqli_query($koneksi, "SELECT id_admin FROM admin WHERE username='$username' LIMIT 1");

if (mysqli_num_rows($cek) > 0) {
    $query = mysqli_query($koneksi, "UPDATE admin SET nama_admin='$nama_admin', password='$password' WHERE username='$username'");
} else {
    $query = mysqli_query($koneksi, "INSERT INTO admin (nama_admin, username, password) VALUES ('$nama_admin', '$username', '$password')");
}

if ($query) {
    echo "Akun admin berhasil dibuat!";
} else {
    echo "Gagal: " . mysqli_error($koneksi);
}
?>