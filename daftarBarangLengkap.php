<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

$barang_id = isset($_GET['barang_id']) ? intval($_GET['barang_id']) : 0;
$mode = $barang_id > 0 ? 'detail' : 'list'; // Mode detail atau list

// Proses update barang
if (isset($_POST['update'])) {
    $barang_id = intval($_POST['barang_id']);
    $kode_barang = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kategori_id = intval($_POST['kategori_id']);
    $merek_id = $_POST['merek_id'] ? intval($_POST['merek_id']) : "NULL";
    $warna_id = $_POST['warna_id'] ? intval($_POST['warna_id']) : "NULL";
    $ukuran_id = $_POST['ukuran_id'] ? intval($_POST['ukuran_id']) : "NULL";
    $satuan_id = intval($_POST['satuan_id']);

    mysqli_query($conn, "UPDATE barang SET 
        kode_barang='$kode_barang', 
        nama_barang='$nama_barang', 
        kategori_id=$kategori_id, 
        merek_id=$merek_id, 
        warna_id=$warna_id, 
        ukuran_id=$ukuran_id, 
        satuan_id=$satuan_id 
        WHERE barang_id=$barang_id");
    
    $_SESSION['success'] = "Data barang berhasil diupdate!";
    header("Location: daftarBarangLengkap.php?barang_id=$barang_id");
    exit;
}

// Cek apakah kolom status_id, harga, dan tgl_kadaluarsa ada di tabel barang_masuk
$checkColumns = mysqli_query($conn, "
  SELECT 
    SUM(CASE WHEN COLUMN_NAME = 'status_id' THEN 1 ELSE 0 END) as has_status_id,
    SUM(CASE WHEN COLUMN_NAME = 'harga' THEN 1 ELSE 0 END) as has_harga,
    SUM(CASE WHEN COLUMN_NAME = 'tgl_kadaluarsa' THEN 1 ELSE 0 END) as has_tgl_kadaluarsa
  FROM information_schema.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'barang_masuk' 
  AND COLUMN_NAME IN ('status_id', 'harga', 'tgl_kadaluarsa')
");
$colChecks = mysqli_fetch_assoc($checkColumns);
$hasStatusId = ($colChecks['has_status_id'] > 0);
$hasHarga = ($colChecks['has_harga'] > 0);
$hasTglKadaluarsa = ($colChecks['has_tgl_kadaluarsa'] > 0);

// Buat query dinamis berdasarkan kolom yang ada
$statusField = $hasStatusId ? "bm_latest.status_id" : "NULL as status_id";
$hargaField = $hasHarga ? "bm_latest.harga" : "0 as harga";
$tglKadaluarsaField = $hasTglKadaluarsa ? "bm_latest.tgl_kadaluarsa" : "NULL as tgl_kadaluarsa";

$selectFields = "bm1.barang_id, bm1.supplier_id, bm1.user_id, bm1.tgl_masuk, bm1.jumlah";
if ($hasStatusId) $selectFields .= ", bm1.status_id";
if ($hasHarga) $selectFields .= ", bm1.harga";
if ($hasTglKadaluarsa) $selectFields .= ", bm1.tgl_kadaluarsa";
if (!$hasStatusId) $selectFields .= ", NULL as status_id";
if (!$hasHarga) $selectFields .= ", 0 as harga";
if (!$hasTglKadaluarsa) $selectFields .= ", NULL as tgl_kadaluarsa";

// Query untuk ambil data barang
// Pastikan setiap barang_id hanya muncul sekali dengan stok dari tabel barang langsung
$query = "
    SELECT b.barang_id,
           b.kode_barang,
           b.nama_barang,
           b.stok,
           b.kategori_id,
           b.merek_id,
           b.warna_id,
           b.ukuran_id,
           b.satuan_id,
           k.nama_kategori, 
           m.nama_merek, 
           w.nama_warna, 
           u.nama_ukuran, 
           s.nama_satuan,
           $statusField,
           bm_latest.supplier_id,
           $hargaField,
           $tglKadaluarsaField,
           sb.nama_status,
           sup.nama_supplier
    FROM barang b
    LEFT JOIN kategori k ON b.kategori_id = k.kategori_id
    LEFT JOIN merek m ON b.merek_id = m.merek_id
    LEFT JOIN warna w ON b.warna_id = w.warna_id
    LEFT JOIN ukuran u ON b.ukuran_id = u.ukuran_id
    LEFT JOIN satuan s ON b.satuan_id = s.satuan_id
    LEFT JOIN (
        SELECT $selectFields
        FROM barang_masuk bm1
        INNER JOIN (
            SELECT barang_id, MAX(masuk_id) as max_id
            FROM barang_masuk
            GROUP BY barang_id
        ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
    ) bm_latest ON b.barang_id = bm_latest.barang_id
    LEFT JOIN status_barang sb ON bm_latest.status_id = sb.status_id
    LEFT JOIN supplier sup ON bm_latest.supplier_id = sup.supplier_id
";

if ($mode == 'detail') {
    $query .= " WHERE b.barang_id = $barang_id";
    $result = mysqli_query($conn, $query);
    $barang = mysqli_fetch_assoc($result);
    
    if (!$barang) {
        header("Location: daftarBarangLengkap.php");
        exit;
    }
} else {
    // Mode list - ambil semua barang
    // Pastikan setiap barang_id hanya muncul sekali (tidak ada duplikasi)
    $query .= " GROUP BY b.barang_id ORDER BY b.barang_id ASC";
    $result = mysqli_query($conn, $query);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Barang Lengkap</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

  <!-- Navbar -->
  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?></span>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3"><?= $mode == 'detail' ? 'Detail Barang Lengkap' : 'Daftar Barang Lengkap' ?></h3>
        <?php 
        if(isset($_SESSION['success'])) {
            echo "<div class='alert alert-success'>".$_SESSION['success']."</div>";
            unset($_SESSION['success']);
        }
        ?>
        <?php if($mode == 'detail'): ?>
          <a href="daftarBarangLengkap.php" class="btn btn-info me-2"><i class="bi bi-list-ul"></i> Lihat Semua</a>
          <a href="barangList.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Data Barang</a>
        <?php else: ?>
          <a href="barangList.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Data Barang</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">
        <?php if($mode == 'detail'): ?>
        <!-- Mode Detail - Tampilkan Form Edit -->
        <div class="card">
          <div class="card-header">
            <h5>Edit Data Barang</h5>
          </div>
          <div class="card-body">
            <form method="POST">
              <input type="hidden" name="barang_id" value="<?= $barang['barang_id'] ?>">
              <div class="row mb-3">
                <div class="col-md-2">
                  <label>ID Barang</label>
                  <input type="text" class="form-control" value="<?= $barang['barang_id'] ?>" disabled>
                </div>
                <div class="col-md-3">
                  <label>Kode Barang</label>
                  <input type="text" name="kode_barang" class="form-control" value="<?= $barang['kode_barang'] ?>" required>
                </div>
                <div class="col-md-4">
                  <label>Nama Barang</label>
                  <input type="text" name="nama_barang" class="form-control" value="<?= $barang['nama_barang'] ?>" required>
                </div>
                <div class="col-md-3">
                  <label>Kategori</label>
                  <select name="kategori_id" class="form-control" required>
                    <?php
                    $kategori = mysqli_query($conn, "SELECT * FROM kategori");
                    while ($k = mysqli_fetch_assoc($kategori)) {
                        $selected = ($k['kategori_id'] == $barang['kategori_id']) ? "selected" : "";
                        echo "<option value='{$k['kategori_id']}' $selected>{$k['nama_kategori']}</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-3">
                  <label>Merek</label>
                  <select name="merek_id" class="form-control">
                    <option value="">Pilih</option>
                    <?php
                    $merek = mysqli_query($conn, "SELECT * FROM merek");
                    while ($m = mysqli_fetch_assoc($merek)) {
                        $selected = ($m['merek_id'] == $barang['merek_id']) ? "selected" : "";
                        echo "<option value='{$m['merek_id']}' $selected>{$m['nama_merek']}</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-2">
                  <label>Warna</label>
                  <select name="warna_id" class="form-control">
                    <option value="">Pilih</option>
                    <?php
                    $warna = mysqli_query($conn, "SELECT * FROM warna");
                    while ($w = mysqli_fetch_assoc($warna)) {
                        $selected = ($w['warna_id'] == $barang['warna_id']) ? "selected" : "";
                        echo "<option value='{$w['warna_id']}' $selected>{$w['nama_warna']}</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-2">
                  <label>Ukuran</label>
                  <select name="ukuran_id" class="form-control">
                    <option value="">Pilih</option>
                    <?php
                    $ukuran = mysqli_query($conn, "SELECT * FROM ukuran");
                    while ($u = mysqli_fetch_assoc($ukuran)) {
                        $selected = ($u['ukuran_id'] == $barang['ukuran_id']) ? "selected" : "";
                        echo "<option value='{$u['ukuran_id']}' $selected>{$u['nama_ukuran']}</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-2">
                  <label>Satuan</label>
                  <select name="satuan_id" class="form-control" required>
                    <?php
                    $satuan = mysqli_query($conn, "SELECT * FROM satuan");
                    while ($s = mysqli_fetch_assoc($satuan)) {
                        $selected = ($s['satuan_id'] == $barang['satuan_id']) ? "selected" : "";
                        echo "<option value='{$s['satuan_id']}' $selected>{$s['nama_satuan']}</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <label>Jumlah Stok</label>
                  <input type="text" class="form-control" value="<?= $barang['stok'] ?>" disabled>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-3">
                  <label>Status (dari barang masuk terbaru)</label>
                  <input type="text" class="form-control" value="<?= $barang['nama_status'] ?? '-' ?>" disabled>
                </div>
                <div class="col-md-3">
                  <label>Supplier (dari barang masuk terbaru)</label>
                  <input type="text" class="form-control" value="<?= $barang['nama_supplier'] ?? '-' ?>" disabled>
                </div>
                <div class="col-md-3">
                  <label>Harga Per Unit (dari barang masuk terbaru)</label>
                  <input type="text" class="form-control" value="Rp <?= number_format($barang['harga'] ?? 0, 0, ',', '.') ?>" disabled>
                </div>
                <div class="col-md-3">
                  <label>Tgl Kadaluarsa (dari barang masuk terbaru)</label>
                  <input type="text" class="form-control" value="<?= $barang['tgl_kadaluarsa'] ? date('d-m-Y', strtotime($barang['tgl_kadaluarsa'])) : '-' ?>" disabled>
                </div>
              </div>

              <button type="submit" name="update" class="btn btn-primary">Update Data Barang</button>
            </form>
          </div>
        </div>
        <?php else: ?>
        <!-- Mode List - Tampilkan Tabel Semua Barang -->
        <div class="card">
          <div class="card-header">
            <h5>Daftar Semua Barang Lengkap</h5>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead class="table-secondary">
                  <tr>
                    <th>No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Merek</th>
                    <th>Warna</th>
                    <th>Ukuran</th>
                    <th>Satuan</th>
                    <th>Status</th>
                    <th>Supplier</th>
                    <th>Harga Per Unit</th>
                    <th>Stok</th>
                    <th>Tgl Kadaluarsa</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $no = 1;
                  if (mysqli_num_rows($result) > 0) {
                      while ($row = mysqli_fetch_assoc($result)) {
                          echo "<tr>
                            <td>".$no."</td>
                            <td>".$row['kode_barang']."</td>
                            <td>".$row['nama_barang']."</td>
                            <td>".$row['nama_kategori']."</td>
                            <td>".($row['nama_merek'] ?? '-')."</td>
                            <td>".($row['nama_warna'] ?? '-')."</td>
                            <td>".($row['nama_ukuran'] ?? '-')."</td>
                            <td>".$row['nama_satuan']."</td>
                            <td>".($row['nama_status'] ?? '-')."</td>
                            <td>".($row['nama_supplier'] ?? '-')."</td>
                            <td>Rp ".number_format($row['harga'] ?? 0, 0, ',', '.')."</td>
                            <td>".$row['stok']."</td>
                            <td>".($row['tgl_kadaluarsa'] ? date('d-m-Y', strtotime($row['tgl_kadaluarsa'])) : '-')."</td>
                            <td>
                              <a href='daftarBarangLengkap.php?barang_id=".$row['barang_id']."' class='btn btn-info btn-sm'><i class='bi bi-eye'></i> Detail</a>
                            </td>
                          </tr>";
                          $no++;
                      }
                  } else {
                      echo "<tr><td colspan='14' class='text-center'>Belum ada data barang</td></tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <footer class="app-footer text-center">
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
</body>
</html>

