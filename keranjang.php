<?php
include 'includes/header.php'; // Mulai session_start() di header.php

// 1. Tambah Produk ke Keranjang (Dipanggil dari detail_produk.php)
if (isset($_GET['action']) && $_GET['action'] == 'tambah' && isset($_GET['id'])) {
    $id_produk = $_GET['id'];
    $jumlah = isset($_GET['jumlah']) ? (int)$_GET['jumlah'] : 1;
    
    // Ambil data produk
    $query = "SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = $id_produk";
    $result = mysqli_query($koneksi, $query);
    $produk = mysqli_fetch_assoc($result);

    if ($produk) {
        // Inisialisasi keranjang jika belum ada
        if (!isset($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = array();
        }

        if (isset($_SESSION['keranjang'][$id_produk])) {
            // Produk sudah ada, tambah jumlah
            $_SESSION['keranjang'][$id_produk]['jumlah'] += $jumlah;
        } else {
            // Produk baru
            $_SESSION['keranjang'][$id_produk] = array(
                'id_produk' => $id_produk,
                'nama' => $produk['nama_produk'],
                'harga' => $produk['harga'],
                'jumlah' => $jumlah
            );
        }
    }
    header('Location: keranjang.php'); // Redirect untuk menghindari resubmission
    exit();
}

// 2. Hapus Produk dari Keranjang
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id_produk = $_GET['id'];
    if (isset($_SESSION['keranjang'][$id_produk])) {
        unset($_SESSION['keranjang'][$id_produk]);
    }
    header('Location: keranjang.php');
    exit();
}

// 3. Proses Checkout (Jika user sudah login)
$pesan_checkout = '';
if (isset($_POST['checkout']) && isset($_SESSION['user_id']) && !empty($_SESSION['keranjang'])) {
    $user_id = $_SESSION['user_id'];
    $total_semua = 0;
    
    // Hitung total harga
    foreach ($_SESSION['keranjang'] as $item) {
        $total_semua += ($item['harga'] * $item['jumlah']);
    }

    // 1. Masukkan ke tabel 'pesanan'
    $q_pesanan = "INSERT INTO pesanan (id_user, total_harga, status_pesanan) 
                  VALUES ($user_id, $total_semua, 'pending')";
                  
    if (mysqli_query($koneksi, $q_pesanan)) {
        $id_pesanan_baru = mysqli_insert_id($koneksi); // Ambil ID pesanan yang baru dibuat

        // 2. Masukkan ke tabel 'detail_pesanan'
        foreach ($_SESSION['keranjang'] as $item) {
            $id_prod = $item['id_produk'];
            $jml = $item['jumlah'];
            $harga_satuan = $item['harga'];
            
            $q_detail = "INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga_satuan) 
                         VALUES ($id_pesanan_baru, $id_prod, $jml, $harga_satuan)";
            mysqli_query($koneksi, $q_detail);
            
            // 3. Kurangi Stok Produk (Penting!)
            $q_stok = "UPDATE produk SET stok = stok - $jml WHERE id_produk = $id_prod";
            mysqli_query($koneksi, $q_stok);
        }

        // 3. Bersihkan keranjang
        unset($_SESSION['keranjang']);
        $pesan_checkout = "<div class='alert alert-success'>Pesanan Anda (ID: #$id_pesanan_baru) berhasil dibuat! Silakan tunggu konfirmasi admin.</div>";
    } else {
        $pesan_checkout = "<div class='alert alert-danger'>Gagal membuat pesanan: " . mysqli_error($koneksi) . "</div>";
    }
}
?>

<h1 class="mb-4">Keranjang Belanja Anda</h1>

<?php 
if (!isset($_SESSION['keranjang']) || empty($_SESSION['keranjang'])) {
    echo "<div class='alert alert-info'>Keranjang belanja Anda kosong. <a href='katalog.php'>Ayo Belanja!</a></div>";
} else {
    echo $pesan_checkout;
?>
<div class="table-responsive">
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>No</th>
                <th>Produk</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $grand_total = 0;
            foreach ($_SESSION['keranjang'] as $id => $item):
                $subtotal = $item['harga'] * $item['jumlah'];
                $grand_total += $subtotal;
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($item['nama']); ?></td>
                <td>Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                <td><?php echo $item['jumlah']; ?></td>
                <td>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                <td>
                    <a href="keranjang.php?action=hapus&id=<?php echo $id; ?>" class="btn btn-sm btn-danger">Hapus</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-end fw-bold">Grand Total</td>
                <td colspan="2" class="text-start fw-bold text-danger">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>
</div>

<?php if (isset($_SESSION['user_id'])): ?>
    <form method="POST" class="text-end mt-3">
        <button type="submit" name="checkout" class="btn btn-success btn-lg">Proses Checkout</button>
    </form>
<?php else: ?>
    <div class="alert alert-warning text-center mt-3">
        Anda harus <a href="login.php">Login</a> untuk melanjutkan ke proses Checkout.
    </div>
<?php endif; ?>

<?php
} // Akhir else keranjang tidak kosong
include 'includes/footer.php';
?>