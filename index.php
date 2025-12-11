<?php 
include 'includes/header.php'; 

// Ambil 6 produk terbaru
$query = "SELECT * FROM produk ORDER BY id_produk DESC LIMIT 6";
$result = mysqli_query($koneksi, $query);
?>

<h1 class="mb-4">Selamat Datang di Cake Shop!</h1>
<p class="lead">Temukan kue-kue terbaik untuk setiap momen spesial Anda.</p>

<hr>

<h2 class="mt-5 mb-4">🍰 Produk Terbaru</h2>

<div class="row">
    <?php while($produk = mysqli_fetch_assoc($result)): ?>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100 shadow-sm">
            <img src="assets/img/<?php echo $produk['gambar']; ?>" class="card-img-top" alt="<?php echo $produk['nama_produk']; ?>" style="height: 200px; object-fit: cover;">
            <div class="card-body d-flex flex-column">
                <h5 class="card-title"><?php echo $produk['nama_produk']; ?></h5>
                <p class="card-text text-danger fw-bold">Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></p>
                <a href="detail_produk.php?id=<?php echo $produk['id_produk']; ?>" class="btn btn-primary mt-auto">Lihat Detail</a>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php include 'includes/footer.php'; ?>