<?php
session_start();
if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}
// Validasi role harus gudang (staff)
if ($_SESSION['role'] != 'gudang') {
    header("Location: login.php");
    exit;
}
include "config.php";

// Filter
$where = [];
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.nama_barang LIKE '%$cari%' OR b.kode_barang LIKE '%$cari%' OR k.nama_kategori LIKE '%$cari%' OR m.nama_merek LIKE '%$cari%')";
}
if (isset($_GET['kategori_id']) && $_GET['kategori_id'] != "") {
    $kategori_id = intval($_GET['kategori_id']);
    $where[] = "b.kategori_id = $kategori_id";
}
if (isset($_GET['status_id']) && $_GET['status_id'] != "") {
    $status_id = intval($_GET['status_id']);
    $where[] = "bm_latest.status_id = $status_id";
}
if (isset($_GET['filter_stok']) && $_GET['filter_stok'] != "") {
    $filter_stok = mysqli_real_escape_string($conn, $_GET['filter_stok']);
    if ($filter_stok == 'rendah') {
        $where[] = "b.stok <= 5";
    } elseif ($filter_stok == 'sedang') {
        $where[] = "b.stok > 5 AND b.stok <= 10";
    } elseif ($filter_stok == 'aman') {
        $where[] = "b.stok > 10";
    }
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Query menampilkan barang beserta info lengkap (view only)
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
       u.nama_ukuran, 
       w.nama_warna, 
       s.nama_satuan,
       bm_latest.status_id,
       bm_latest.supplier_id,
       bm_latest.harga,
       bm_latest.tgl_kadaluarsa,
       sb.nama_status,
       sup.nama_supplier
FROM barang b
LEFT JOIN kategori k ON b.kategori_id = k.kategori_id
LEFT JOIN merek m ON b.merek_id = m.merek_id
LEFT JOIN ukuran u ON b.ukuran_id = u.ukuran_id
LEFT JOIN warna w ON b.warna_id = w.warna_id
LEFT JOIN satuan s ON b.satuan_id = s.satuan_id
LEFT JOIN (
    SELECT bm1.barang_id, bm1.status_id, bm1.supplier_id, bm1.harga, bm1.tgl_kadaluarsa
    FROM barang_masuk bm1
    INNER JOIN (
        SELECT barang_id, MAX(masuk_id) as max_id
        FROM barang_masuk
        GROUP BY barang_id
    ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
) bm_latest ON b.barang_id = bm_latest.barang_id
LEFT JOIN status_barang sb ON bm_latest.status_id = sb.status_id
LEFT JOIN supplier sup ON bm_latest.supplier_id = sup.supplier_id
$where_clause
GROUP BY b.barang_id
ORDER BY b.barang_id ASC
";
$result = mysqli_query($conn, $query);

// Untuk dropdown filter
$kategori_list = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$status_list = mysqli_query($conn, "SELECT * FROM status_barang ORDER BY nama_status ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Info Stok & Cari Barang</title>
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
        <span class="nav-link"><i class="bi bi-person-circle"></i> <?= $_SESSION['username'] ?></span>
      </li>
      <li class="nav-item">
        <a class="nav-link text-danger" href="logout.php">Logout</a>
      </li>
    </ul>
  </div>
</nav>

<?php $active_page = 'infoStok'; include 'include/sidebar_dynamic.php'; ?>

<!-- Main Content -->
<main class="app-main">
<div class="app-content-header">
  <div class="container-fluid">
    <h3 class="mb-3">Info Stok & Cari Barang</h3>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">

    <!-- Filter -->
    <div class="card mb-3">
      <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter</h5>
      </div>
      <div class="card-body">
        <form method="GET" class="row g-2">
          <div class="col-md-3">
            <label>Cari Barang</label>
            <input type="text" name="cari" class="form-control" placeholder="Cari nama/kode barang..." value="<?= isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : '' ?>">
          </div>
          <div class="col-md-2">
            <label>Kategori</label>
            <select name="kategori_id" class="form-control">
              <option value="">Semua Kategori</option>
              <?php while($kat = mysqli_fetch_assoc($kategori_list)): ?>
                <option value="<?= $kat['kategori_id'] ?>" <?= (isset($_GET['kategori_id']) && $_GET['kategori_id'] == $kat['kategori_id']) ? 'selected' : '' ?>>
                  <?= $kat['nama_kategori'] ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label>Status</label>
            <select name="status_id" class="form-control">
              <option value="">Semua Status</option>
              <?php 
              mysqli_data_seek($status_list, 0);
              while($stat = mysqli_fetch_assoc($status_list)): ?>
                <option value="<?= $stat['status_id'] ?>" <?= (isset($_GET['status_id']) && $_GET['status_id'] == $stat['status_id']) ? 'selected' : '' ?>>
                  <?= $stat['nama_status'] ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label>Filter Stok</label>
            <select name="filter_stok" class="form-control">
              <option value="">Semua Stok</option>
              <option value="rendah" <?= (isset($_GET['filter_stok']) && $_GET['filter_stok'] == 'rendah') ? 'selected' : '' ?>>Stok Rendah (≤5)</option>
              <option value="sedang" <?= (isset($_GET['filter_stok']) && $_GET['filter_stok'] == 'sedang') ? 'selected' : '' ?>>Stok Sedang (6-10)</option>
              <option value="aman" <?= (isset($_GET['filter_stok']) && $_GET['filter_stok'] == 'aman') ? 'selected' : '' ?>>Stok Aman (>10)</option>
            </select>
          </div>
          <div class="col-md-1">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button>
          </div>
          <div class="col-md-1">
            <label>&nbsp;</label>
            <a href="barangGudang.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- Tabel Stok -->
    <table class="table table-bordered table-striped">
      <thead class="table-secondary">
        <tr>
          <th>ID</th>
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
        </tr>
      </thead>
      <tbody>
      <?php
      if ($result && mysqli_num_rows($result) > 0) {
          while ($row = mysqli_fetch_assoc($result)) {
              $stok_class = $row['stok'] <= 5 ? 'text-danger' : ($row['stok'] <= 10 ? 'text-warning' : '');
              echo "<tr>
                      <td>".$row['barang_id']."</td>
                      <td>".$row['kode_barang']."</td>
                      <td>".$row['nama_barang']."</td>
                      <td>".($row['nama_kategori'] ?? '-')."</td>
                      <td>".($row['nama_merek'] ?? '-')."</td>
                      <td>".($row['nama_warna'] ?? '-')."</td>
                      <td>".($row['nama_ukuran'] ?? '-')."</td>
                      <td>".($row['nama_satuan'] ?? '-')."</td>
                      <td>".($row['nama_status'] ?? '-')."</td>
                      <td>".($row['nama_supplier'] ?? '-')."</td>
                      <td>".($row['harga'] ? 'Rp '.number_format($row['harga'], 0, ',', '.') : '-')."</td>
                      <td class='$stok_class'><strong>".$row['stok']."</strong></td>
                      <td>".($row['tgl_kadaluarsa'] ? date('d-m-Y', strtotime($row['tgl_kadaluarsa'])) : '-')."</td>
                    </tr>";
          }
      } else {
          echo "<tr><td colspan='13' class='text-center'>Data tidak ditemukan</td></tr>";
      }
      ?>
      </tbody>
    </table>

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
