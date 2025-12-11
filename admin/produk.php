<?php
session_start();
// Pastikan path ke koneksi.php sudah benar
include '../includes/koneksi.php'; 

// --- Cek Autentikasi dan Role ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit();
}

$pesan = '';
$action = isset($_GET['action']) ? $_GET['action'] : 'view';
$id_edit = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$data_edit = null;

// --- FUNGSI PENGOLAHAN GAMBAR ---
function handle_upload($file_array, $old_file = null) {
    $folder_tujuan = "../assets/img/";
    
    // Cek apakah ada file yang benar-benar di-upload
    if (!isset($file_array) || !is_array($file_array) || $file_array['error'] == UPLOAD_ERR_NO_FILE) {
        return ['status' => true, 'filename' => $old_file]; 
    }

    // Jika ada error upload selain "no file"
    if ($file_array['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'pesan' => "Error saat upload: " . $file_array['error']];
    }

    $nama_gambar = $file_array['name'];
    $tmp_gambar = $file_array['tmp_name'];
    $ekstensi = strtolower(pathinfo($nama_gambar, PATHINFO_EXTENSION));

    // Validasi ekstensi
    if (!in_array($ekstensi, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        return ['status' => false, 'pesan' => "Ekstensi file tidak valid: " . $ekstensi];
    }

    $path_gambar = uniqid() . '-' . time() . '.' . $ekstensi;
    $target = $folder_tujuan . $path_gambar;

    if (move_uploaded_file($tmp_gambar, $target)) {
        // Hapus file lama jika ada
        if ($old_file && $old_file !== '') {
            $file_path_lama = $folder_tujuan . $old_file;
            if (file_exists($file_path_lama)) {
                @unlink($file_path_lama);
            }
        }
        return ['status' => true, 'filename' => $path_gambar];
    } else {
        return ['status' => false, 'pesan' => "Gagal menyimpan file ke folder tujuan."];
    }

}


// ===================================================================
// 1. LOGIKA CRUD
// ===================================================================

// --- CREATE (Tambah Produk) ---
if (isset($_POST['tambah_produk'])) {
    $nama = escape($_POST['nama_produk']);
    $deskripsi = escape($_POST['deskripsi']);
    $harga = escape($_POST['harga']);
    $stok = escape($_POST['stok']);
    $kategori = escape($_POST['id_kategori']);
    
    // Tambahkan 'status_aktif' default 'aktif'
    $upload_result = handle_upload($_FILES['gambar']);

    if ($upload_result['status']) {
        $path_gambar = $upload_result['filename'];
        $query = "INSERT INTO produk (id_kategori, nama_produk, deskripsi, harga, stok, gambar, status_aktif) 
                  VALUES ('$kategori', '$nama', '$deskripsi', '$harga', '$stok', '$path_gambar', 'aktif')";
        
        if (mysqli_query($koneksi, $query)) {
            $pesan = "<div class='alert alert-success'>Produk berhasil ditambahkan!</div>";
        } else {
            $pesan = "<div class='alert alert-danger'>Gagal menambahkan produk: " . mysqli_error($koneksi) . "</div>";
        }
    } else {
        $pesan = "<div class='alert alert-warning'>" . $upload_result['pesan'] . "</div>";
    }
}


// --- READ (Ambil Data Edit) ---
if ($action == 'edit' && $id_edit > 0) {
    $q_edit = "SELECT * FROM produk WHERE id_produk = $id_edit";
    $r_edit = mysqli_query($koneksi, $q_edit);
    $data_edit = mysqli_fetch_assoc($r_edit);

    if (!$data_edit) {
        $pesan = "<div class='alert alert-warning'>Data produk tidak ditemukan.</div>";
        $action = 'view';
    }
}


// --- UPDATE (Edit Produk) ---
if (isset($_POST['edit_produk']) && $id_edit > 0) {
    $nama = escape($_POST['nama_produk']);
    $deskripsi = escape($_POST['deskripsi']);
    $harga = escape($_POST['harga']);
    $stok = escape($_POST['stok']);
    $kategori = escape($_POST['id_kategori']);
    $gambar_lama = escape($_POST['gambar_lama']);
    $status_aktif = escape($_POST['status_aktif'] ?? 'aktif'); // Ambil status_aktif baru

    $upload_result = handle_upload($_FILES['gambar'], $gambar_lama);

    if ($upload_result['status']) {
        $path_gambar = $upload_result['filename'];
        $query = "UPDATE produk SET 
                    id_kategori = '$kategori', 
                    nama_produk = '$nama', 
                    deskripsi = '$deskripsi', 
                    harga = '$harga', 
                    stok = '$stok', 
                    gambar = '$path_gambar',
                    status_aktif = '$status_aktif'
                  WHERE id_produk = $id_edit";
        
        if (mysqli_query($koneksi, $query)) {
            // Redirect ke halaman view setelah sukses
            header('Location: produk.php?pesan=update_sukses');
            exit();
        } else {
            $pesan = "<div class='alert alert-danger'>Gagal mengupdate produk: " . mysqli_error($koneksi) . "</div>";
        }
    } else {
        $pesan = "<div class='alert alert-warning'>" . $upload_result['pesan'] . "</div>";
    }
}


// --- DELETE (Hapus/Deaktivasi Produk) ---
if ($action == 'hapus' && $id_edit> 0) {
    
    // Cek apakah produk sudah ada di detail pesanan
    $q_cek_pesanan = "SELECT COUNT(*) AS total FROM detail_pesanan WHERE id_produk = $id_edit";
    $r_cek_pesanan = mysqli_fetch_assoc(mysqli_query($koneksi, $q_cek_pesanan))['total'];

    if ($r_cek_pesanan > 0) {
        // Jika sudah ada pesanan, lakukan DEAKTIVASI (Soft Delete)
        $q_deaktivasi = "UPDATE produk SET status_aktif = 'nonaktif' WHERE id_produk = $id_edit";
        if (mysqli_query($koneksi, $q_deaktivasi)) {
            $pesan_msg = 'deaktivasi_sukses';
        } else {
            $pesan_msg = 'deaktivasi_gagal';
        }
    } else {
        // Jika belum ada pesanan, Hapus permanen
        $q_get_img = "SELECT gambar FROM produk WHERE id_produk = $id_edit";
        $data_img = mysqli_fetch_assoc(mysqli_query($koneksi, $q_get_img));
        $file_path = $data_img ? "../assets/img/" . $data_img['gambar'] : null;
        
        if (mysqli_query($koneksi, "DELETE FROM produk WHERE id_produk = $id_edit")){
             if ($file_path && file_exists($file_path)) { @unlink($file_path); }
             $pesan_msg = 'hapus_permanen_sukses';
        } else {
             $pesan_msg = 'hapus_permanen_gagal';
        }
    }
    
    header('Location: produk.php?pesan=' . $pesan_msg);
    exit();
}

// Tampilkan pesan setelah redirect
if (isset($_GET['pesan'])) {
    switch ($_GET['pesan']) {
        case 'update_sukses':
            $pesan = "<div class='alert alert-success'>Produk berhasil diupdate!</div>";
            break;
        case 'deaktivasi_sukses':
            $pesan = "<div class='alert alert-warning'>Produk berhasil dinonaktifkan (Soft Delete) karena sudah ada dalam riwayat pesanan.</div>";
            break;
        case 'deaktivasi_gagal':
            $pesan = "<div class='alert alert-danger'>Gagal menonaktifkan produk.</div>";
            break;
        case 'hapus_permanen_sukses':
            $pesan = "<div class='alert alert-success'>Produk berhasil dihapus permanen.</div>";
            break;
        case 'hapus_permanen_gagal':
            $pesan = "<div class='alert alert-danger'>Gagal menghapus permanen.</div>";
            break;
    }
}


// --- Ambil Kategori untuk Form ---
$q_kategori = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$res_kategori = mysqli_query($koneksi, $q_kategori);
$list_kategori = [];
while ($kat = mysqli_fetch_assoc($res_kategori)) {
    $list_kategori[] = $kat;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin - Kelola Produk</title>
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
                <li class="nav-item"><a class="nav-link active" href="produk.php">Kelola Cake</a></li>
                <li class="nav-item"><a class="nav-link" href="pesanan.php">Kelola Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">Kelola User</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Statistik Penjualan</a></li>
                <li class="nav-item"><hr></li>
                <li class="nav-item"><a class="nav-link text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </nav>

        <main class="col-md-10 ms-sm-auto col-lg-10 px-md-4">
            <h1 class="mt-4 mb-4">Kelola Produk Cake</h1>
            
            <?php echo $pesan; ?>

            <?php 
            // ===================================================================
            // 2. TAMPILAN FORM TAMBAH / EDIT
            // ===================================================================
            if ($action == 'tambah' || $action == 'edit'): 
                $is_edit = ($action == 'edit' && $data_edit);
                $form_title = $is_edit ? "Edit Cake: " . htmlspecialchars($data_edit['nama_produk']) : "Tambah Produk Baru";
                $button_text = $is_edit ? "Update Produk" : "Simpan Produk";
                $form_action = $is_edit ? "produk.php?action=edit&id=$id_edit" : "produk.php?action=tambah";
            ?>
                <h3><?php echo $form_title; ?></h3>
                
                <form method="POST" action="<?php echo $form_action; ?>" enctype="multipart/form-data">
                    
                    <?php if ($is_edit): ?>
                        <input type="hidden" name="gambar_lama" value="<?php echo htmlspecialchars($data_edit['gambar']); ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6">
                            
                            <div class="mb-3">
                                <label for="nama_produk" class="form-label">Nama Cake</label>
                                <input type="text" class="form-control" id="nama_produk" name="nama_produk" required 
                                    value="<?php echo $is_edit ? htmlspecialchars($data_edit['nama_produk']) : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="id_kategori" class="form-label">Kategori</label>
                                <select class="form-select" id="id_kategori" name="id_kategori" required>
                                    <?php foreach ($list_kategori as $kat): ?>
                                    <option value="<?php echo $kat['id_kategori']; ?>" 
                                        <?php if ($is_edit && $data_edit['id_kategori'] == $kat['id_kategori']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="harga" class="form-label">Harga (Rp)</label>
                                <input type="number" class="form-control" id="harga" name="harga" required min="0"
                                    value="<?php echo $is_edit ? htmlspecialchars($data_edit['harga']) : ''; ?>">
                            </div>

                            <div class="mb-3">
                                <label for="stok" class="form-label">Stok</label>
                                <input type="number" class="form-control" id="stok" name="stok" required min="0"
                                    value="<?php echo $is_edit ? htmlspecialchars($data_edit['stok']) : ''; ?>">
                            </div>
                            
                            <?php if ($is_edit): ?>
                                <div class="mb-3">
                                    <label for="status_aktif" class="form-label">Status Produk</label>
                                    <select class="form-select" id="status_aktif" name="status_aktif" required>
                                        <option value="aktif" <?php if ($data_edit['status_aktif'] == 'aktif') echo 'selected'; ?>>Aktif (Dijual)</option>
                                        <option value="nonaktif" <?php if ($data_edit['status_aktif'] == 'nonaktif') echo 'selected'; ?>>Nonaktif (Tidak Dijual)</option>
                                    </select>
                                </div>
                            <?php endif; ?>

                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="deskripsi" class="form-label">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo $is_edit ? htmlspecialchars($data_edit['deskripsi']) : ''; ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="gambar" class="form-label">Upload Gambar Cake <?php echo $is_edit ? '(Kosongkan jika tidak diubah)' : ''; ?></label>
                                <input class="form-control" type="file" id="gambar" name="gambar" accept="image/*" <?php echo !$is_edit ? 'required' : ''; ?>>
                            </div>

                            <?php if ($is_edit && $data_edit['gambar']): ?>
                                <div class="mb-3">
                                    <label class="form-label">Gambar Saat Ini</label><br>
                                    <img src="../assets/img/<?php echo htmlspecialchars($data_edit['gambar']); ?>" style="width: 100px; height: 100px; object-fit: cover;">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <button type="submit" name="<?php echo $is_edit ? 'edit_produk' : 'tambah_produk'; ?>" class="btn btn-primary mt-3"><?php echo $button_text; ?></button>
                    <a href="produk.php" class="btn btn-secondary mt-3">Batal</a>
                </form>

            <?php 
            // ===================================================================
            // 3. TAMPILAN DAFTAR PRODUK (VIEW)
            // ===================================================================
            else: 
            ?>
                <a href="produk.php?action=tambah" class="btn btn-success mb-3">Tambah Cake Baru</a>
                
                <h3>Daftar Semua Cake</h3>

                <?php 
                // Query untuk READ semua produk
                $q_list_produk = "SELECT p.*, k.nama_kategori 
                                  FROM produk p
                                  JOIN kategori k ON p.id_kategori = k.id_kategori
                                  ORDER BY p.id_produk DESC";
                $r_list_produk = mysqli_query($koneksi, $q_list_produk);
                
                if (mysqli_num_rows($r_list_produk) > 0) {
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Gambar</th>
                                <th>Nama Cake</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($prod = mysqli_fetch_assoc($r_list_produk)): ?>
                            <tr>
                                <td><?php echo $prod['id_produk']; ?></td>
                                <td>
                                    <img src="../assets/img/<?php echo $prod['gambar']; ?>" alt="<?php echo $prod['nama_produk']; ?>" style="width: 70px; height: 70px; object-fit: cover;">
                                </td>
                                <td><?php echo htmlspecialchars($prod['nama_produk']); ?></td>
                                <td><?php echo htmlspecialchars($prod['nama_kategori']); ?></td>
                                <td>Rp <?php echo number_format($prod['harga'], 0, ',', '.'); ?></td>
                                <td><span class="badge bg-<?php echo ($prod['stok'] > 10 ? 'success' : ($prod['stok'] > 0 ? 'warning' : 'danger')); ?>"><?php echo $prod['stok']; ?></span></td>
                                <td>
                                    <span class="badge bg-<?php echo ($prod['status_aktif'] == 'aktif' ? 'primary' : 'secondary'); ?>">
                                        <?php echo ucfirst($prod['status_aktif']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="produk.php?action=edit&id=<?php echo $prod['id_produk']; ?>" class="btn btn-sm btn-info text-white me-2">Edit</a>
                                    
                                    <a href="produk.php?action=hapus&id=<?php echo $prod['id_produk']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('PERINGATAN! Tindakan ini akan menghapus permanen jika belum ada pesanan, atau menonaktifkan jika sudah ada pesanan. Lanjutkan?')">
                                        Hapus/Nonaktif
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php 
                } else {
                    echo '<div class="alert alert-info">Belum ada data produk cake yang ditambahkan.</div>';
                }
            endif; 
            ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>