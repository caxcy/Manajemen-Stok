<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'pemilik') {
    header("Location: ../login.php");
    exit;
}
include "../config.php";

// Cek apakah kolom status_validasi ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
$has_status_col = mysqli_num_rows($check_col) > 0;

// Filter
$where = [];
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.nama_barang LIKE '%$cari%' OR u.username LIKE '%$cari%' OR uv.username LIKE '%$cari%')";
}
if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
    $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
    $where[] = "so.tanggal_opname >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "so.tanggal_opname <= '$tgl_sampai'";
}
if ($has_status_col && isset($_GET['status']) && $_GET['status'] != "") {
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    $where[] = "so.status_validasi = '$status'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Ambil history validasi
if ($has_status_col) {
    $history = mysqli_query($conn, "
        SELECT so.*, b.nama_barang, u.username as staff_name, uv.username as validator_name
        FROM stok_opname so
        JOIN barang b ON so.barang_id = b.barang_id
        JOIN users u ON so.user_id = u.user_id
        LEFT JOIN users uv ON so.user_validasi = uv.user_id
        $where_clause
        ORDER BY so.tanggal_validasi DESC, so.tanggal_opname DESC
    ");
} else {
    $history = mysqli_query($conn, "
        SELECT so.*, b.nama_barang, u.username as staff_name, NULL as validator_name
        FROM stok_opname so
        JOIN barang b ON so.barang_id = b.barang_id
        JOIN users u ON so.user_id = u.user_id
        $where_clause
        ORDER BY so.tanggal_opname DESC
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>History Validasi Opname - Owner</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="../template/adminlte/dist/css/adminlte.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

  <!-- Navbar -->
  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Pemilik)</span>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'validasi'; include '../include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">History Validasi Stok Opname</h3>
        <a href="validasi.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Validasi</a>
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
                <label>Cari</label>
                <input type="text" name="cari" class="form-control" placeholder="Cari..." value="<?= isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : '' ?>">
              </div>
              <div class="col-md-2">
                <label>Tanggal Dari</label>
                <input type="date" name="tgl_dari" class="form-control" value="<?= isset($_GET['tgl_dari']) ? htmlspecialchars($_GET['tgl_dari']) : '' ?>">
              </div>
              <div class="col-md-2">
                <label>Tanggal Sampai</label>
                <input type="date" name="tgl_sampai" class="form-control" value="<?= isset($_GET['tgl_sampai']) ? htmlspecialchars($_GET['tgl_sampai']) : '' ?>">
              </div>
              <div class="col-md-2">
                <label>Status</label>
                <select name="status" class="form-control">
                  <option value="">Semua Status</option>
                  <option value="disetujui" <?= (isset($_GET['status']) && $_GET['status'] == 'disetujui') ? 'selected' : '' ?>>Disetujui</option>
                  <option value="ditolak" <?= (isset($_GET['status']) && $_GET['status'] == 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
                </select>
              </div>
              <div class="col-md-1">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button>
              </div>
              <div class="col-md-1">
                <label>&nbsp;</label>
                <a href="historyValidasi.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
              </div>
            </form>
          </div>
        </div>

        <table class="table table-bordered table-striped">
          <thead class="table-secondary">
            <tr>
              <th>ID</th>
              <th>Barang</th>
              <th>Stok Sistem</th>
              <th>Stok Fisik</th>
              <th>Selisih</th>
              <th>Tanggal Opname</th>
              <th>Staff</th>
              <th>Status</th>
              <th>Tanggal Validasi</th>
              <th>Validator</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (mysqli_num_rows($history) > 0) {
                while ($row = mysqli_fetch_assoc($history)) {
                    $selisih_class = $row['selisih'] > 0 ? 'text-success' : ($row['selisih'] < 0 ? 'text-danger' : '');
                    $status_class = $row['status_validasi'] == 'disetujui' ? 'badge bg-success' : 'badge bg-danger';
                    $status_text = $row['status_validasi'] == 'disetujui' ? 'Disetujui' : 'Ditolak';
                    echo "<tr>
                      <td>".$row['opname_id']."</td>
                      <td>".$row['nama_barang']."</td>
                      <td>".$row['stok_sistem']."</td>
                      <td>".$row['stok_fisik']."</td>
                      <td class='$selisih_class'>".($row['selisih'] > 0 ? '+' : '').$row['selisih']."</td>
                      <td>".date('d-m-Y', strtotime($row['tanggal_opname']))."</td>
                      <td>".$row['staff_name']."</td>
                      <td><span class='$status_class'>$status_text</span></td>
                      <td>".($row['tanggal_validasi'] ? date('d-m-Y H:i', strtotime($row['tanggal_validasi'])) : '-')."</td>
                      <td>".($row['validator_name'] ?? '-')."</td>
                      <td>".($row['catatan'] ?? '-')."</td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='11' class='text-center'>Belum ada history validasi</td></tr>";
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
<script src="../template/adminlte/dist/js/adminlte.js"></script>
</body>
</html>

