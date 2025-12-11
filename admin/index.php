<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    // Jika belum login, arahkan ke halaman login
    header('Location: ../login.php');
    exit();
}

// Cek apakah user yang login memiliki role 'admin'
if ($_SESSION['role'] !== 'admin') {
    // Jika bukan admin (misalnya role-nya 'user'), 
    // arahkan kembali ke halaman utama atau tampilkan pesan error
    header('Location: ../index.php');
    exit();
}

// Jika user sudah login dan role-nya adalah 'admin',
// arahkan ke halaman utama dashboard admin
header('Location: dashboard.php');
exit();

?>