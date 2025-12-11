<?php
include '../includes/koneksi.php';

// Cek apakah ID Pesanan dikirim
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo "ID Pesanan tidak ditemukan.";
    exit();
}

$id_pesanan = (int)$_GET['id'];

// Ambil Detail Produk dalam Pesanan
$q_detail = "SELECT dp.*, p.nama_produk, p.gambar
             FROM detail_pesanan dp
             JOIN produk p ON dp.id_produk = p.id_produk
             WHERE dp.id_pesanan = $id_pesanan";
$r_detail = mysqli_query($koneksi, $q_detail);

// Ambil Informasi Pengguna
$q_user_info = "SELECT u.nama_lengkap, u.alamat, u.no_telp 
                FROM pesanan p
                JOIN users u ON p.id_user = u.id_user
                WHERE p.id_pesanan = $id_pesanan";
$r_user_info = mysqli_query($koneksi, $q_user_info);
$user_info = mysqli_fetch_assoc($r_user_info);

?>

<h4>Informasi Pengiriman</h4>
<p>
    <strong>Nama Penerima:</strong> <?php echo htmlspecialchars($user_info['nama_lengkap']); ?><br>
    <strong>No. Telepon:</strong> <?php echo htmlspecialchars($user_info['no_telp']); ?><br>
    <strong>Alamat:</strong> <?php echo htmlspecialchars($user_info['alamat']); ?>
</p>

<h4>Daftar Produk</h4>
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Gambar</th>
            <th>Nama Produk</th>
            <th>Harga Satuan</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $total_pesanan = 0;
        while ($detail = mysqli_fetch_assoc($r_detail)):
            $subtotal = $detail['harga_satuan'] * $detail['jumlah'];
            $total_pesanan += $subtotal;
        ?>
        <tr>
            <td><img src="../assets/img/<?php echo $detail['gambar']; ?>" alt="<?php echo $detail['nama_produk']; ?>" style="width: 50px; height: 50px; object-fit: cover;"></td>
            <td><?php echo htmlspecialchars($detail['nama_produk']); ?></td>
            <td>Rp <?php echo number_format($detail['harga_satuan'], 0, ',', '.'); ?></td>
            <td><?php echo $detail['jumlah']; ?></td>
            <td>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" class="text-end fw-bold">TOTAL BAYAR</td>
            <td class="fw-bold text-danger">Rp <?php echo number_format($total_pesanan, 0, ',', '.'); ?></td>
        </tr>
    </tfoot>
</table>