<?php
// Konfigurasi Database
$host = "localhost";
$user = "root"; // Ganti dengan user database Anda
$pass = ""; // Ganti dengan password database Anda
$db = "cake-shop2"; //ean nama database Anda

// Membuat koneksi
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Fungsi untuk membersihkan input (Sanitasi)
function escape($data) {
    global $koneksi;
    return mysqli_real_escape_string($koneksi, $data);
}
?>