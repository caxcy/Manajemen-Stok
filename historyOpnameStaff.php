<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'gudang') {
    header("Location: login.php");
    exit;
}
include "config.php";

// Cek apakah kolom status_validasi, tanggal_validasi, dan catatan ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
$has_status_col = mysqli_num_rows($check_col) > 0;

$check_tgl_validasi = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'tanggal_validasi'");
$has_tgl_validasi_col = mysqli_num_rows($check_tgl_validasi) > 0;

$check_catatan = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'catatan'");
$has_catatan_col = mysqli_num_rows($check_catatan) > 0;

// Filter
$where = [];
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.nama_barang LIKE '%$cari%' OR u.username LIKE '%$cari%')";
}
if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
    $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
    $where[] = "so.tanggal_opname >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "so.tanggal_opname <= '$tgl_sampai'";
}
if ($has_status_col) {
    $where[] = "so.status_validasi = 'disetujui'"; // Hanya yang sudah disetujui
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Ambil history stok opname yang sudah disetujui
if ($has_status_col) {
    // Pastikan tanggal_validasi ada di query
    if ($has_tgl_validasi_col) {
        $order_by = "ORDER BY so.tanggal_validasi DESC, so.tanggal_opname DESC";
        // Kolom sudah ada, gunakan so.* tapi pastikan catatan ada
        if ($has_catatan_col) {
            $history = mysqli_query($conn, "
                SELECT so.*, b.nama_barang, u.username as staff_name, uv.username as validator_name
                FROM stok_opname so
                JOIN barang b ON so.barang_id = b.barang_id
                JOIN users u ON so.user_id = u.user_id
                LEFT JOIN users uv ON so.user_validasi = uv.user_id
                $where_clause
                $order_by
            ");
        } else {
            // Catatan tidak ada, tambahkan NULL
            $history = mysqli_query($conn, "
                SELECT so.*, NULL as catatan, b.nama_barang, u.username as staff_name, uv.username as validator_name
                FROM stok_opname so
                JOIN barang b ON so.barang_id = b.barang_id
                JOIN users u ON so.user_id = u.user_id
                LEFT JOIN users uv ON so.user_validasi = uv.user_id
                $where_clause
                $order_by
            ");
        }
    } else {
        $order_by = "ORDER BY so.tanggal_opname DESC";
        // Kolom belum ada, pilih kolom secara eksplisit dan tambahkan NULL
        $catatan_field = $has_catatan_col ? "so.catatan" : "NULL as catatan";
        $history = mysqli_query($conn, "
            SELECT so.opname_id, so.barang_id, so.user_id, so.stok_sistem, so.stok_fisik, 
                   so.selisih, so.tanggal_opname, so.status_validasi, so.user_validasi, $catatan_field,
                   NULL as tanggal_validasi,
                   b.nama_barang, u.username as staff_name, uv.username as validator_name
            FROM stok_opname so
            JOIN barang b ON so.barang_id = b.barang_id
            JOIN users u ON so.user_id = u.user_id
            LEFT JOIN users uv ON so.user_validasi = uv.user_id
            $where_clause
            $order_by
        ");
    }
} else {
    // Jika kolom belum ada, tampilkan semua
    // Pastikan tanggal_validasi ada di SELECT meskipun kolom belum ada di tabel
    if ($has_tgl_validasi_col) {
        // Kolom sudah ada, gunakan so.* tapi pastikan catatan ada
        if ($has_catatan_col) {
            $history = mysqli_query($conn, "
                SELECT so.*, b.nama_barang, u.username as staff_name, NULL as validator_name
                FROM stok_opname so
                JOIN barang b ON so.barang_id = b.barang_id
                JOIN users u ON so.user_id = u.user_id
                $where_clause
                ORDER BY so.tanggal_opname DESC
            ");
        } else {
            // Catatan tidak ada, tambahkan NULL
            $history = mysqli_query($conn, "
                SELECT so.*, NULL as catatan, b.nama_barang, u.username as staff_name, NULL as validator_name
                FROM stok_opname so
                JOIN barang b ON so.barang_id = b.barang_id
                JOIN users u ON so.user_id = u.user_id
                $where_clause
                ORDER BY so.tanggal_opname DESC
            ");
        }
    } else {
        // Kolom belum ada, pilih kolom secara eksplisit dan tambahkan NULL
        $catatan_field = $has_catatan_col ? "so.catatan" : "NULL as catatan";
        $history = mysqli_query($conn, "
            SELECT so.opname_id, so.barang_id, so.user_id, so.stok_sistem, so.stok_fisik, 
                   so.selisih, so.tanggal_opname, NULL as tanggal_validasi, $catatan_field,
                   b.nama_barang, u.username as staff_name, NULL as validator_name
            FROM stok_opname so
            JOIN barang b ON so.barang_id = b.barang_id
            JOIN users u ON so.user_id = u.user_id
            $where_clause
            ORDER BY so.tanggal_opname DESC
        ");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>History Stok Opname - Staff</title>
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
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Staff)</span>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'stokOpnameList'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">History Stok Opname yang Disetujui</h3>
        <a href="stokOpnameList.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke List</a>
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
                <label>Cari Barang/User</label>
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
              <div class="col-md-1">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button>
              </div>
              <div class="col-md-1">
                <label>&nbsp;</label>
                <a href="historyOpnameStaff.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
              </div>
            </form>
          </div>
        </div>

        <table class="table table-bordered table-striped">
          <thead class="table-secondary">
            <tr>
              <th>ID</th>
              <th>Nama Barang</th>
              <th>Stok Sistem</th>
              <th>Stok Fisik</th>
              <th>Selisih</th>
              <th>Tanggal Opname</th>
              <th>Tanggal Disetujui</th>
              <th>Validator</th>
              <th>Catatan</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (mysqli_num_rows($history) > 0) {
                while ($row = mysqli_fetch_assoc($history)) {
                    $selisih_class = $row['selisih'] > 0 ? 'text-success' : ($row['selisih'] < 0 ? 'text-danger' : '');
                    echo "<tr>
                      <td>".$row['opname_id']."</td>
                      <td>".$row['nama_barang']."</td>
                      <td>".$row['stok_sistem']."</td>
                      <td>".$row['stok_fisik']."</td>
                      <td class='$selisih_class'>".($row['selisih'] > 0 ? '+' : '').$row['selisih']."</td>
                      <td>".date('d-m-Y', strtotime($row['tanggal_opname']))."</td>
                      <td>".(isset($row['tanggal_validasi']) && $row['tanggal_validasi'] ? date('d-m-Y H:i', strtotime($row['tanggal_validasi'])) : '-')."</td>
                      <td>".($row['validator_name'] ?? '-')."</td>
                      <td>".($row['catatan'] ?? '-')."</td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='9' class='text-center'>Belum ada history stok opname yang disetujui</td></tr>";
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

