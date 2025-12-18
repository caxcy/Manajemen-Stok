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
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Dashboard Staff Gudang - Sistem Manajemen Inventori</title>
  <!-- CSS -->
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
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Staff Gudang)</span>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Dashboard Staff Gudang</h3>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">
        <div class="row mb-4">
          <?php
          // Total jenis barang
          $qJenis = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang");
          $dJenis = mysqli_fetch_assoc($qJenis);

          // Cek apakah kolom status_validasi ada
          $check_column = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
          $has_status_column = mysqli_num_rows($check_column) > 0;

          // Barang yang sudah dicek (stok opname)
          if ($has_status_column) {
              $qDicek = mysqli_query($conn, "SELECT COUNT(DISTINCT barang_id) as total FROM stok_opname WHERE status_validasi = 'disetujui'");
          } else {
              // Jika kolom belum ada, hitung semua stok opname
              $qDicek = mysqli_query($conn, "SELECT COUNT(DISTINCT barang_id) as total FROM stok_opname");
          }
          $dDicek = mysqli_fetch_assoc($qDicek);

          // Total selisih dari stok opname yang disetujui
          if ($has_status_column) {
              $qSelisih = mysqli_query($conn, "
                SELECT SUM(ABS(selisih)) as total 
                FROM stok_opname 
                WHERE status_validasi = 'disetujui' AND selisih != 0
              ");
          } else {
              // Jika kolom belum ada, hitung semua selisih
              $qSelisih = mysqli_query($conn, "
                SELECT SUM(ABS(selisih)) as total 
                FROM stok_opname 
                WHERE selisih != 0
              ");
          }
          $dSelisih = mysqli_fetch_assoc($qSelisih);
          ?>

          <div class="col-lg-4 col-12">
            <div class="small-box text-bg-primary">
              <div class="inner">
                <h3><?php echo $dJenis['total'] ?? 0; ?></h3>
                <p>Total Jenis Barang</p>
              </div>
              <i class="bi bi-box-seam small-box-icon"></i>
              <a href="barangGudang.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
          <div class="col-lg-4 col-12">
            <div class="small-box text-bg-success">
              <div class="inner">
                <h3><?php echo $dDicek['total'] ?? 0; ?></h3>
                <p>Barang Sudah Dicek</p>
              </div>
              <i class="bi bi-clipboard-check small-box-icon"></i>
              <a href="stokOpnameList.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
          <div class="col-lg-4 col-12">
            <div class="small-box text-bg-warning">
              <div class="inner">
                <h3><?php echo $dSelisih['total'] ?? 0; ?></h3>
                <p>Total Selisih</p>
              </div>
              <i class="bi bi-exclamation-triangle small-box-icon"></i>
              <a href="stokOpnameList.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
        </div>

        <!-- Barang Perlu Perhatian -->
        <div class="row mb-4">
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Barang Perlu Perhatian</h5>
              </div>
              <div class="card-body">
                <?php
                // Cek apakah kolom status_validasi ada
                $check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
                $has_status_col = mysqli_num_rows($check_col) > 0;

                // Validasi Opname Pending
                if ($has_status_col) {
                    $qOpnamePending = mysqli_query($conn, "
                      SELECT COUNT(*) as total
                      FROM stok_opname
                      WHERE status_validasi IS NULL
                    ");
                } else {
                    $qOpnamePending = mysqli_query($conn, "
                      SELECT COUNT(*) as total
                      FROM stok_opname
                    ");
                }
                $dOpnamePending = mysqli_fetch_assoc($qOpnamePending);

                // Validasi Opname yang sudah di-acc owner
                if ($has_status_col) {
                    $qOpnameApproved = mysqli_query($conn, "
                      SELECT COUNT(*) as total
                      FROM stok_opname
                      WHERE status_validasi = 'disetujui'
                    ");
                } else {
                    $qOpnameApproved = mysqli_query($conn, "
                      SELECT COUNT(*) as total
                      FROM stok_opname
                    ");
                }
                $dOpnameApproved = mysqli_fetch_assoc($qOpnameApproved);
                ?>
                <div class="list-group list-group-flush">
                  <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                      <i class="bi bi-clipboard-check text-warning"></i>
                      <strong>Validasi Opname Pending</strong>
                      <br><small class="text-muted">Menunggu validasi Owner</small>
                    </div>
                    <span class="badge bg-warning rounded-pill"><?= $dOpnamePending['total'] ?? 0 ?></span>
                  </div>
                  <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                      <i class="bi bi-check-circle text-success"></i>
                      <strong>Validasi Opname Disetujui</strong>
                      <br><small class="text-muted">Sudah di-acc oleh Owner</small>
                    </div>
                    <span class="badge bg-success rounded-pill"><?= $dOpnameApproved['total'] ?? 0 ?></span>
                  </div>
                </div>
                <div class="mt-3">
                  <a href="stokOpnameList.php" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-list-ul"></i> Lihat List Stok Opname
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Riwayat Transaksi Terbaru -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Riwayat Transaksi Terbaru</h3>
          </div>
          <div class="card-body">
            <table class="table table-bordered table-striped">
              <thead class="table-secondary">
                <tr>
                  <th>Kode Barang</th>
                  <th>Tanggal</th>
                  <th>Nama Barang</th>
                  <th>Jumlah</th>
                  <th>Jenis</th>
                </tr>
              </thead>
              <tbody>
              <?php
              $query = "
                SELECT 'MASUK' as jenis, bm.tgl_masuk as tanggal, b.kode_barang, b.nama_barang, bm.jumlah
                FROM barang_masuk bm
                JOIN barang b ON bm.barang_id = b.barang_id
                UNION ALL
                SELECT 'KELUAR' as jenis, bk.tgl_keluar as tanggal, b.kode_barang, b.nama_barang, bk.jumlah
                FROM barang_keluar bk
                JOIN barang b ON bk.barang_id = b.barang_id
                ORDER BY tanggal DESC LIMIT 5
              ";
              $result = mysqli_query($conn, $query);
              if (mysqli_num_rows($result) > 0) {
                  while ($row = mysqli_fetch_assoc($result)) {
                      echo "<tr>
                        <td>".($row['kode_barang'] ?? '-')."</td>
                        <td>".date('d-m-Y', strtotime($row['tanggal']))."</td>
                        <td>".$row['nama_barang']."</td>
                        <td>".$row['jumlah']."</td>
                        <td>".$row['jenis']."</td>
                      </tr>";
                  }
              } else {
                  echo "<tr><td colspan='5' class='text-center'>Belum ada transaksi</td></tr>";
              }
              ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </main>

  <footer class="app-footer text-center">
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>

</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
<?php 
// Pop up notifikasi untuk staff ketika stok opname di-approve
$user_id = $_SESSION['user_id'];
if (isset($_SESSION['opname_approved_'.$user_id]) && $_SESSION['opname_approved_'.$user_id]) {
    $opname_id = $_SESSION['opname_approved_id_'.$user_id] ?? 0;
    $opname_data = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT b.nama_barang, so.selisih 
        FROM stok_opname so 
        JOIN barang b ON so.barang_id = b.barang_id 
        WHERE so.opname_id = $opname_id
    "));
    ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const barang = '<?= $opname_data['nama_barang'] ?? 'Barang' ?>';
    const selisih = <?= $opname_data['selisih'] ?? 0 ?>;
    const selisihText = selisih > 0 ? '+' + selisih : selisih;
    alert('✅ NOTIFIKASI\n\nStok Opname untuk "' + barang + '" telah DISETUJUI oleh Owner!\n\nSelisih: ' + selisihText + '\n\nStok telah diupdate sesuai hasil opname.');
    <?php 
    unset($_SESSION['opname_approved_'.$user_id]);
    unset($_SESSION['opname_approved_id_'.$user_id]);
    ?>
});
</script>
<?php } ?>
</body>
</html>
