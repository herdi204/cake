<?php
session_start();
include '../includes/koneksi.php';

// Cek autentikasi dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$pesan = '';

// 1. Proses Hapus User
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id_user = (int)$_GET['id'];

    // PENTING: Dalam aplikasi nyata, Anda harus cek apakah user ini memiliki pesanan aktif sebelum dihapus.
    // Jika ada pesanan, gunakan FOREIGN KEY ON DELETE SET NULL atau batalkan penghapusan.
    
    $q_hapus = "DELETE FROM users WHERE id_user = $id_user AND role != 'admin'"; // Admin tidak bisa menghapus admin lain melalui ini
    
    if (mysqli_query($koneksi, $q_hapus)) {
        $pesan = "<div class='alert alert-success'>User ID #$id_user berhasil dihapus.</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menghapus user: " . mysqli_error($koneksi) . "</div>";
    }
}

// 2. Proses Edit Role User (Contoh sederhana: Ubah ke Admin atau User biasa)
if (isset($_POST['edit_role'])) {
    $id_user = escape($_POST['id_user']);
    $role_baru = escape($_POST['role_baru']);

    $q_update = "UPDATE users SET role = '$role_baru' WHERE id_user = $id_user";
    
    if (mysqli_query($koneksi, $q_update)) {
        $pesan = "<div class='alert alert-success'>Role User ID #$id_user berhasil diubah menjadi **" . strtoupper($role_baru) . "**</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal mengubah role: " . mysqli_error($koneksi) . "</div>";
    }
}

// 3. Ambil Semua Data User (Hanya role 'user')
$q_users = "SELECT id_user, username, nama_lengkap, email, no_telp, role, alamat
            FROM users 
            ORDER BY id_user DESC";
$r_users = mysqli_query($koneksi, $q_users);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin - Kelola User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 col-lg-2 d-md-block bg-light sidebar vh-100 p-3">
            <h4 class="text-danger">Admin Panel</h4>
            <hr>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="produk.php">Kelola Cake</a></li>
                <li class="nav-item"><a class="nav-link" href="pesanan.php">Kelola Pesanan</a></li>
                <li class="nav-item"><a class="nav-link active" href="users.php">Kelola User</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Statistik Penjualan</a></li>
                <li class="nav-item"><hr></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto col-lg-10 px-md-4">
            <h1 class="mt-4 mb-4">Kelola Pengguna Sistem</h1>
            
            <?php echo $pesan; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>No. Telp</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = mysqli_fetch_assoc($r_users)): ?>
                        <tr>
                            <td><?php echo $user['id_user']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['no_telp']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($user['role'] == 'admin' ? 'danger' : 'success'); ?>">
                                    <?php echo strtoupper($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-inline-block me-2">
                                    <input type="hidden" name="id_user" value="<?php echo $user['id_user']; ?>">
                                    <select name="role_baru" class="form-select form-select-sm d-inline-block w-auto">
                                        <option value="user" <?php if ($user['role'] == 'user') echo 'selected'; ?>>User</option>
                                        <option value="admin" <?php if ($user['role'] == 'admin') echo 'selected'; ?>>Admin</option>
                                    </select>
                                    <button type="submit" name="edit_role" class="btn btn-sm btn-primary" <?php if ($user['id_user'] == $_SESSION['user_id']) echo 'disabled'; ?>>Ubah Role</button>
                                </form>

                                <a href="users.php?action=hapus&id=<?php echo $user['id_user']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Apakah Anda yakin ingin menghapus user <?php echo $user['username']; ?>?')"
                                   <?php if ($user['id_user'] == $_SESSION['user_id']) echo 'disabled'; // Tidak bisa hapus diri sendiri ?>>
                                    Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>