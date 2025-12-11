<?php
// Pastikan sesi sudah dimulai sebelum mencoba menghancurkannya
session_start();

// 1. Menghapus semua variabel sesi
// Ini akan menghapus semua data yang tersimpan di $_SESSION
$_SESSION = array(); 

// 2. Jika Anda menggunakan cookies sesi (seperti PHPSESSID), 
// hapus juga cookie tersebut.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Menghancurkan sesi
// Ini secara permanen menghapus file sesi dari server
session_destroy();

// 4. Arahkan pengguna kembali ke halaman utama atau halaman login
header('Location: index.php'); // Atau ganti ke login.php jika Anda ingin user kembali ke halaman login
exit();
?>