<?php 
include 'includes/header.php'; 

// --- 1. Mendefinisikan Variabel Query ---
$query_parts = [];
$keyword = '';
$kategori_id = '';

// 1a. Logika Pencarian (Search)
if (isset($_GET['keyword']) && !empty($_GET['keyword'])) {
    $keyword = escape($_GET['keyword']);
    // Mencari di nama produk dan deskripsi
    $query_parts[] = "nama_produk LIKE '%$keyword%' OR deskripsi LIKE '%$keyword%'";
    echo '<h4 class="mb-4">Hasil Pencarian untuk: **' . htmlspecialchars($keyword) . '**</h4>';
}

// 1b. Logika Filter Kategori
if (isset($_GET['kategori']) && !empty($_GET['kategori'])) {
    $kategori_id = (int)$_GET['kategori'];
    $query_parts[] = "id_kategori = $kategori_id";
    
    // Ambil nama kategori untuk ditampilkan
    $q_kat_nama = "SELECT nama_kategori FROM kategori WHERE id_kategori = $kategori_id";
    $r_kat_nama = mysqli_query($koneksi, $q_kat_nama);
    $nama_kat = mysqli_fetch_assoc($r_kat_nama)['nama_kategori'] ?? 'Kategori Tidak Ditemukan';
    echo '<h4 class="mb-4">Filter Berdasarkan Kategori: **' . htmlspecialchars($nama_kat) . '**</h4>';
}


// --- 2. Membangun Query SQL Akhir ---
$sql = "SELECT * FROM produk";

if (!empty($query_parts)) {
    // Gabungkan semua kondisi WHERE
    $sql .= " WHERE " . implode(' AND ', $query_parts);
}

$sql .= " ORDER BY id_produk DESC"; // Urutkan berdasarkan ID produk terbaru

$result = mysqli_query($koneksi, $sql);
$jumlah_produk = mysqli_num_rows($result);

// Ambil semua kategori untuk sidebar filter
$q_kategori_list = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$r_kategori_list = mysqli_query($koneksi, $q_kategori_list);
?>

<div class="row">
    <div class="col-lg-3">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0">Filter Kategori</h5>
            </div>
            <ul class="list-group list-group-flush">
                <a href="katalog.php" class="list-group-item list-group-item-action <?php echo empty($kategori_id) ? 'active' : ''; ?>">
                    Semua Produk
                </a>
                
                <?php while ($kat = mysqli_fetch_assoc($r_kategori_list)): ?>
                <a href="katalog.php?kategori=<?php echo $kat['id_kategori']; ?>" 
                   class="list-group-item list-group-item-action 
                   <?php echo ($kategori_id == $kat['id_kategori']) ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                </a>
                <?php endwhile; ?>
            </ul>
        </div>
        
        <form action="katalog.php" method="GET" class="mb-4">
            <div class="input-group">
                <input type="text" class="form-control" placeholder="Cari disini..." name="keyword" value="<?php echo htmlspecialchars($keyword); ?>">
                <button class="btn btn-outline-secondary" type="submit">Cari</button>
            </div>
        </form>
        
    </div>

    <div class="col-lg-9">
        <h2 class="mb-4">Daftar Produk Cake (<?php echo $jumlah_produk; ?> ditemukan)</h2>
        
        <div class="row">
            <?php if ($jumlah_produk > 0): ?>
                <?php while($produk = mysqli_fetch_assoc($result)): ?>
                <div class="col-md-4 col-sm-6 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="assets/img/<?php echo $produk['gambar']; ?>" class="card-img-top" alt="<?php echo $produk['nama_produk']; ?>" style="height: 200px; object-fit: cover;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($produk['nama_produk']); ?></h5>
                            <p class="card-text text-danger fw-bold">Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></p>
                            <span class="badge bg-secondary mb-2 w-auto">Stok: <?php echo $produk['stok']; ?></span>
                            <a href="detail_produk.php?id=<?php echo $produk['id_produk']; ?>" class="btn btn-primary mt-auto">Lihat Detail</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning" role="alert">
                        Maaf, produk yang Anda cari tidak ditemukan.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>