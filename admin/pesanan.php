<?php
session_start();
include '../includes/koneksi.php';

// Cek autentikasi dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$pesan = '';

// 1. Proses Perubahan Status Pesanan
if (isset($_POST['update_status'])) {
    $id_pesanan = escape($_POST['id_pesanan']);
    $status_baru = escape($_POST['status_baru']);

    $q_update = "UPDATE pesanan SET status_pesanan = '$status_baru' WHERE id_pesanan = $id_pesanan";
    
    if (mysqli_query($koneksi, $q_update)) {
        $pesan = "<div class='alert alert-success'>Status Pesanan #$id_pesanan berhasil diubah menjadi **" . strtoupper($status_baru) . "**</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal mengubah status: " . mysqli_error($koneksi) . "</div>";
    }
}

// 2. Ambil Semua Data Pesanan
$q_pesanan = "SELECT p.*, u.nama_lengkap 
              FROM pesanan p
              JOIN users u ON p.id_user = u.id_user
              ORDER BY p.tanggal_pesanan DESC";
$r_pesanan = mysqli_query($koneksi, $q_pesanan);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin - Kelola Pesanan</title>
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
                <li class="nav-item"><a class="nav-link active" href="pesanan.php">Kelola Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">Kelola User</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Statistik Penjualan</a></li>
                <li class="nav-item"><hr></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto col-lg-10 px-md-4">
            <h1 class="mt-4 mb-4">Kelola Pesanan Pelanggan</h1>
            
            <?php echo $pesan; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pesanan = mysqli_fetch_assoc($r_pesanan)): ?>
                        <tr>
                            <td>#<?php echo $pesanan['id_pesanan']; ?></td>
                            <td><?php echo htmlspecialchars($pesanan['nama_lengkap']); ?></td>
                            <td><?php echo date('d M Y H:i', strtotime($pesanan['tanggal_pesanan'])); ?></td>
                            <td class="fw-bold">Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    if ($pesanan['status_pesanan'] == 'pending') echo 'warning';
                                    else if ($pesanan['status_pesanan'] == 'diproses') echo 'info';
                                    else if ($pesanan['status_pesanan'] == 'dikirim') echo 'primary';
                                    else if ($pesanan['status_pesanan'] == 'selesai') echo 'success';
                                    else echo 'danger';
                                ?>">
                                    <?php echo strtoupper($pesanan['status_pesanan']); ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-info" 
                                    data-bs-toggle="modal" data-bs-target="#detailModal" 
                                    data-id="<?php echo $pesanan['id_pesanan']; ?>">
                                    Detail
                                </button>
                                
                                <form method="POST" class="d-inline-block">
                                    <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                                    <select name="status_baru" class="form-select form-select-sm d-inline-block w-auto">
                                        <option value="pending" <?php if ($pesanan['status_pesanan'] == 'pending') echo 'selected'; ?>>PENDING</option>
                                        <option value="diproses" <?php if ($pesanan['status_pesanan'] == 'diproses') echo 'selected'; ?>>DIPROSES</option>
                                        <option value="dikirim" <?php if ($pesanan['status_pesanan'] == 'dikirim') echo 'selected'; ?>>DIKIRIM</option>
                                        <option value="selesai" <?php if ($pesanan['status_pesanan'] == 'selesai') echo 'selected'; ?>>SELESAI</option>
                                        <option value="dibatalkan" <?php if ($pesanan['status_pesanan'] == 'dibatalkan') echo 'selected'; ?>>DIBATALKAN</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-success">Ubah</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail Pesanan #<span id="orderId"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modal-body-content">
                Loading...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const detailModal = document.getElementById('detailModal');
        detailModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-id');
            const modalBody = document.getElementById('modal-body-content');
            document.getElementById('orderId').textContent = orderId;
            modalBody.innerHTML = 'Memuat detail...';

            // Kirim request AJAX untuk mengambil detail_pesanan
            fetch('get_detail_pesanan.php?id=' + orderId)
                .then(response => response.text())
                .then(html => {
                    modalBody.innerHTML = html;
                })
                .catch(error => {
                    modalBody.innerHTML = '<div class="alert alert-danger">Gagal memuat detail pesanan.</div>';
                    console.error('Error fetching detail:', error);
                });
        });
    });
</script>
</body>
</html>