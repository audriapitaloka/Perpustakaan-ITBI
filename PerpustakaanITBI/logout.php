
<?php
session_start();

// Hapus session khusus admin saja
unset($_SESSION['id_admin']);

// Kembali ke halaman login admin
header("Location: login.php");
exit;
?>
