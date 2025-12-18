<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

$barang_id = isset($_GET['barang_id']) ? intval($_GET['barang_id']) : 0;

if ($barang_id == 0) {
    header("Location: barangList.php");
    exit;
}

// Ambil data barang
$barang_query = mysqli_query($conn, "SELECT * FROM barang WHERE barang_id = $barang_id");
$barang = mysqli_fetch_assoc($barang_query);

if (!$barang) {
    header("Location: barangList.php");
    exit;
}

// Ambil history transaksi barang
$history_query = "
    SELECT 'MASUK' as tipe, bm.masuk_id as transaksi_id, bm.tgl_masuk as tanggal, bm.jumlah, 
           s.nama_supplier, sb.nama_status, bm.harga, bm.tgl_kadaluarsa, u.username,
           'Barang Masuk' as keterangan
    FROM barang_masuk bm
    LEFT JOIN supplier s ON bm.supplier_id = s.supplier_id
    LEFT JOIN status_barang sb ON bm.status_id = sb.status_id
    JOIN users u ON bm.user_id = u.user_id
    WHERE bm.barang_id = $barang_id
    
    UNION ALL
    
    SELECT 'KELUAR' as tipe, bk.keluar_id as transaksi_id, bk.tgl_keluar as tanggal, bk.jumlah,
           NULL as nama_supplier, NULL as nama_status, NULL as harga, NULL as tgl_kadaluarsa, u.username,
           bk.keterangan
    FROM barang_keluar bk
    JOIN users u ON bk.user_id = u.user_id
    WHERE bk.barang_id = $barang_id
    
    UNION ALL
    
    SELECT 'RETUR' as tipe, rb.retur_id as transaksi_id, rb.tanggal_retur as tanggal, rb.jumlah,
           NULL as nama_supplier, NULL as nama_status, NULL as harga, NULL as tgl_kadaluarsa, u.username,
           rb.keterangan
    FROM retur rb
    JOIN users u ON rb.user_id = u.user_id
    WHERE rb.barang_id = $barang_id
    
    UNION ALL
    
    SELECT 'OPNAME' as tipe, so.opname_id as transaksi_id, so.tanggal_opname as tanggal, so.selisih as jumlah,
           NULL as nama_supplier, NULL as nama_status, NULL as harga, NULL as tgl_kadaluarsa, u.username,
           CONCAT('Stok Fisik: ', so.stok_fisik, ', Stok Sistem: ', so.stok_sistem) as keterangan
    FROM stok_opname so
    JOIN users u ON so.user_id = u.user_id
    WHERE so.barang_id = $barang_id
    
    ORDER BY tanggal DESC, transaksi_id DESC
";

$history = mysqli_query($conn, $history_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>History Transaksi - <?= $barang['nama_barang'] ?></title>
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
        <h3 class="mb-3">History Transaksi - <?= $barang['nama_barang'] ?></h3>
        <a href="barangMasuk.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Barang Masuk</a>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">
        <!-- Info Barang -->
        <div class="card mb-3">
          <div class="card-header">
            <h5 class="mb-0">Informasi Barang</h5>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-3"><strong>ID Barang:</strong> <?= $barang['barang_id'] ?></div>
              <div class="col-md-3"><strong>Kode Barang:</strong> <?= $barang['kode_barang'] ?></div>
              <div class="col-md-3"><strong>Nama Barang:</strong> <?= $barang['nama_barang'] ?></div>
              <div class="col-md-3"><strong>Stok Saat Ini:</strong> <?= $barang['stok'] ?></div>
            </div>
          </div>
        </div>

        <!-- History Transaksi -->
        <div class="card">
          <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> History Transaksi</h5>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead class="table-secondary">
                  <tr>
                    <th>Tanggal</th>
                    <th>Tipe</th>
                    <th>ID Transaksi</th>
                    <th>Jumlah</th>
                    <th>Supplier</th>
                    <th>Status</th>
                    <th>Harga</th>
                    <th>Tgl Kadaluarsa</th>
                    <th>Keterangan</th>
                    <th>User</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  if (mysqli_num_rows($history) > 0) {
                      while ($row = mysqli_fetch_assoc($history)) {
                          $badge_class = '';
                          switch($row['tipe']) {
                              case 'MASUK': $badge_class = 'bg-success'; break;
                              case 'KELUAR': $badge_class = 'bg-danger'; break;
                              case 'RETUR': $badge_class = 'bg-warning'; break;
                              case 'OPNAME': $badge_class = 'bg-info'; break;
                          }
                          echo "<tr>
                            <td>".date('d-m-Y', strtotime($row['tanggal']))."</td>
                            <td><span class='badge $badge_class'>".$row['tipe']."</span></td>
                            <td>".$row['transaksi_id']."</td>
                            <td>".$row['jumlah']."</td>
                            <td>".($row['nama_supplier'] ?? '-')."</td>
                            <td>".($row['nama_status'] ?? '-')."</td>
                            <td>".($row['harga'] ? 'Rp '.number_format($row['harga'], 0, ',', '.') : '-')."</td>
                            <td>".($row['tgl_kadaluarsa'] ? date('d-m-Y', strtotime($row['tgl_kadaluarsa'])) : '-')."</td>
                            <td>".($row['keterangan'] ?? '-')."</td>
                            <td>".$row['username']."</td>
                          </tr>";
                      }
                  } else {
                      echo "<tr><td colspan='10' class='text-center'>Belum ada history transaksi</td></tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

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

