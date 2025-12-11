<?php
include 'includes/koneksi.php'; 

// Tidak memanggil header.php di sini karena ini adalah halaman standalone (mirip login.php)
// Kita hanya menggunakan koneksi dan CSS/JS dasar Bootstrap

$pesan_status = '';

if (isset($_POST['register'])) {
    $username = escape($_POST['username']);
    $email = escape($_POST['email']);
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    $nama_lengkap = escape($_POST['nama_lengkap']);
    $alamat = escape($_POST['alamat']);
    $no_telp = escape($_POST['no_telp']);
    
    // Validasi Sederhana
    if (empty($username) || empty($email) || empty($password) || empty($nama_lengkap)) {
        $pesan_status = '<div class="alert alert-danger">Semua kolom wajib diisi.</div>';
    } elseif ($password !== $konfirmasi_password) {
        $pesan_status = '<div class="alert alert-danger">Konfirmasi password tidak cocok.</div>';
    } elseif (strlen($password) < 6) {
        $pesan_status = '<div class="alert alert-danger">Password minimal 6 karakter.</div>';
    } else {
        // Cek apakah username atau email sudah terdaftar
        $q_check = "SELECT id_user FROM users WHERE username = '$username' OR email = '$email'";
        $r_check = mysqli_query($koneksi, $q_check);

        if (mysqli_num_rows($r_check) > 0) {
            $pesan_status = '<div class="alert alert-warning">Username atau Email sudah terdaftar.</div>';
        } else {
            // Amankan password menggunakan hashing
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; // Default role adalah user
            
            // Query Insert Data
            $q_insert = "INSERT INTO users (username, email, password, nama_lengkap, alamat, no_telp, role) 
                         VALUES ('$username', '$email', '$hashed_password', '$nama_lengkap', '$alamat', '$no_telp', '$role')";
            
            if (mysqli_query($koneksi, $q_insert)) {
                $pesan_status = '<div class="alert alert-success">Registrasi berhasil! Silakan <a href="login.php">Login</a>.</div>';
            } else {
                $pesan_status = '<div class="alert alert-danger">Registrasi gagal: ' . mysqli_error($koneksi) . '</div>';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Cake Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container d-flex justify-content-center align-items-center py-5">
    <div class="card p-4 shadow" style="width: 550px;">
        <h3 class="text-center mb-4">Daftar Akun Baru</h3>
        
        <?php echo $pesan_status; ?>

        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" required
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label for="konfirmasi_password" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" required>
                </div>
            </div>

            <hr>

            <div class="mb-3">
                <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required
                       value="<?php echo isset($_POST['nama_lengkap']) ? htmlspecialchars($_POST['nama_lengkap']) : ''; ?>">
            </div>

            <div class="mb-3">
                <label for="no_telp" class="form-label">Nomor Telepon</label>
                <input type="tel" class="form-control" id="no_telp" name="no_telp"
                       value="<?php echo isset($_POST['no_telp']) ? htmlspecialchars($_POST['no_telp']) : ''; ?>">
            </div>
            
            <div class="mb-4">
                <label for="alamat" class="form-label">Alamat Lengkap</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="2"><?php echo isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : ''; ?></textarea>
            </div>
            
            <button type="submit" name="register" class="btn btn-primary w-100">Daftar Sekarang</button>
            
            <p class="mt-3 text-center">Sudah punya akun? <a href="login.php">Login di sini</a></p>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>