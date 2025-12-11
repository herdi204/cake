<?php
session_start();
include '../includes/koneksi.php';

// Cek autentikasi dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

// 1. Ambil Data Statistik Cepat
$data_stats = [];

// Total Produk
$q_produk = "SELECT COUNT(id_produk) AS total_produk FROM produk";
$r_produk = mysqli_query($koneksi, $q_produk);
$data_stats['total_produk'] = mysqli_fetch_assoc($r_produk)['total_produk'];

// Total Pesanan Pending
$q_pending = "SELECT COUNT(id_pesanan) AS total_pending FROM pesanan WHERE status_pesanan = 'pending'";
$r_pending = mysqli_query($koneksi, $q_pending);
$data_stats['total_pending'] = mysqli_fetch_assoc($r_pending)['total_pending'];

// Total Penjualan (Pesanan Selesai)
$q_penjualan = "SELECT SUM(total_harga) AS total_pendapatan FROM pesanan WHERE status_pesanan = 'selesai'";
$r_penjualan = mysqli_query($koneksi, $q_penjualan);
$data_stats['total_pendapatan'] = mysqli_fetch_assoc($r_penjualan)['total_pendapatan'] ?? 0;

// Total User Terdaftar
$q_user = "SELECT COUNT(id_user) AS total_user FROM users WHERE role = 'user'";
$r_user = mysqli_query($koneksi, $q_user);
$data_stats['total_user'] = mysqli_fetch_assoc($r_user)['total_user'];

// 2. Statistik Produk Terlaris (Contoh Sederhana)
$q_laris = "SELECT p.nama_produk, SUM(dp.jumlah) AS total_terjual 
            FROM detail_pesanan dp
            JOIN produk p ON dp.id_produk = p.id_produk
            GROUP BY p.id_produk
            ORDER BY total_terjual DESC
            LIMIT 5";
$r_laris = mysqli_query($koneksi, $q_laris);

// 3. Ambil 5 Pesanan Terbaru
$q_recent_orders = "SELECT p.*, u.nama_lengkap 
                    FROM pesanan p
                    JOIN users u ON p.id_user = u.id_user
                    ORDER BY p.tanggal_pesanan DESC 
                    LIMIT 5";
$r_recent_orders = mysqli_query($koneksi, $q_recent_orders);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 col-lg-2 d-md-block bg-light sidebar vh-100 p-3">
            <h4 class="text-danger">Admin Panel</h4>
            <hr>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="produk.php">Kelola Cake</a></li>
                <li class="nav-item"><a class="nav-link" href="pesanan.php">Kelola Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">Kelola User</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Statistik Penjualan</a></li>
                <li class="nav-item"><hr></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto col-lg-10 px-md-4">
            <h1 class="mt-4 mb-4">Dashboard Admin</h1>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Produk</h5>
                            <p class="card-text fs-3"><?php echo $data_stats['total_produk']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Pesanan Pending</h5>
                            <p class="card-text fs-3"><?php echo $data_stats['total_pending']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Pendapatan</h5>
                            <p class="card-text fs-3">Rp <?php echo number_format($data_stats['total_pendapatan'], 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total User</h5>
                            <p class="card-text fs-3"><?php echo $data_stats['total_user']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h3>5 Pesanan Terbaru</h3>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($order = mysqli_fetch_assoc($r_recent_orders)): ?>
                                <tr>
                                    <td><?php echo $order['id_pesanan']; ?></td>
                                    <td><?php echo htmlspecialchars($order['nama_lengkap']); ?></td>
                                    <td>Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?></td>
                                    <td><span class="badge bg-<?php echo ($order['status_pesanan'] == 'pending' ? 'warning' : ($order['status_pesanan'] == 'selesai' ? 'success' : 'primary')); ?>"><?php echo ucfirst($order['status_pesanan']); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-md-6">
                    <h3>Produk Terlaris (Top 5)</h3>
                    <ul class="list-group">
                        <?php while ($laris = mysqli_fetch_assoc($r_laris)): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo htmlspecialchars($laris['nama_produk']); ?>
                            <span class="badge bg-primary rounded-pill"><?php echo $laris['total_terjual']; ?> terjual</span>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>