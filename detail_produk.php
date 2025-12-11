<?php
include 'includes/header.php'; 

// --- 1. Ambil ID Produk dari URL ---
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Jika ID produk tidak ada, redirect atau tampilkan pesan error
    header('Location: katalog.php');
    exit();
}

$id_produk = (int)$_GET['id'];

// --- 2. Query Detail Produk ---
$q_produk = "SELECT p.*, k.nama_kategori 
             FROM produk p 
             JOIN kategori k ON p.id_kategori = k.id_kategori
             WHERE p.id_produk = $id_produk";
             
$r_produk = mysqli_query($koneksi, $q_produk);
$produk = mysqli_fetch_assoc($r_produk);

// Cek jika produk tidak ditemukan
if (!$produk) {
    echo '<div class="alert alert-danger text-center mt-5">Produk tidak ditemukan!</div>';
    include 'includes/footer.php';
    exit();
}

?>

<h1 class="mb-4 text-center text-danger"><?php echo htmlspecialchars($produk['nama_produk']); ?></h1>
<hr>

<div class="row">
    <div class="col-md-5 mb-4">
        <div class="card shadow-sm">
            <img src="assets/img/<?php echo htmlspecialchars($produk['gambar']); ?>" 
                 class="card-img-top" 
                 alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>" 
                 style="height: 400px; object-fit: cover;">
        </div>
    </div>

    <div class="col-md-7 mb-4">
        <h2 class="text-primary">Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></h2>
        
        <table class="table table-borderless table-sm mt-3">
            <tr>
                <td class="fw-bold">Kategori</td>
                <td>:</td>
                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($produk['nama_kategori']); ?></span></td>
            </tr>
            <tr>
                <td class="fw-bold">Stok Tersedia</td>
                <td>:</td>
                <td>
                    <span class="fw-bold <?php echo ($produk['stok'] > 0 ? 'text-success' : 'text-danger'); ?>">
                        <?php echo $produk['stok'] > 0 ? $produk['stok'] . ' buah' : 'HABIS'; ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td class="fw-bold align-top">Deskripsi</td>
                <td>:</td>
                <td><?php echo nl2br(htmlspecialchars($produk['deskripsi'])); ?></td>
            </tr>
        </table>

        <hr>

        <?php if ($produk['stok'] > 0): ?>
            <form method="GET" action="keranjang.php" class="d-flex align-items-center">
                <input type="hidden" name="action" value="tambah">
                <input type="hidden" name="id" value="<?php echo $produk['id_produk']; ?>">
                
                <div class="input-group me-3" style="width: 150px;">
                    <span class="input-group-text">Jumlah</span>
                    <input type="number" name="jumlah" class="form-control text-center" 
                           value="1" min="1" max="<?php echo $produk['stok']; ?>" required>
                </div>

                <button type="submit" class="btn btn-lg btn-danger">
                    <i class="fas fa-shopping-cart me-2"></i> Tambah ke Keranjang
                </button>
            </form>
        <?php else: ?>
            <button class="btn btn-lg btn-secondary" disabled>Stok Habis</button>
        <?php endif; ?>

    </div>
</div>

<div class="mt-5">
    <h3>Produk Terkait</h3>
    </div>


<?php include 'includes/footer.php'; ?>