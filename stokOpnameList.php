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

// Cek apakah kolom status_validasi ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
$has_status_col = mysqli_num_rows($check_col) > 0;

// Filter
$where = [];
if ($has_status_col && isset($_GET['status']) && $_GET['status'] != "") {
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    if ($status == 'pending') {
        $where[] = "(so.status_validasi IS NULL OR so.status_validasi = '' OR TRIM(LOWER(so.status_validasi)) = '')";
    } else {
        $where[] = "TRIM(LOWER(so.status_validasi)) = LOWER('$status')";
    }
}
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.kode_barang LIKE '%$cari%' OR b.nama_barang LIKE '%$cari%' OR u.username LIKE '%$cari%')";
}
if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
    $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
    $where[] = "so.tanggal_opname >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "so.tanggal_opname <= '$tgl_sampai'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Ambil data stok opname beserta nama barang dan username
if ($has_status_col) {
    $query = "
    SELECT so.opname_id, b.kode_barang, b.nama_barang, u.username, so.stok_sistem, so.stok_fisik,
           (so.stok_fisik - so.stok_sistem) as selisih, so.tanggal_opname, 
           so.status_validasi, so.catatan, so.tanggal_validasi, uv.username as validator_name
    FROM stok_opname so
    JOIN barang b ON so.barang_id = b.barang_id
    JOIN users u ON so.user_id = u.user_id
    LEFT JOIN users uv ON so.user_validasi = uv.user_id
    $where_clause
    ORDER BY so.opname_id ASC
    ";
} else {
    $query = "
    SELECT so.opname_id, b.kode_barang, b.nama_barang, u.username, so.stok_sistem, so.stok_fisik,
           (so.stok_fisik - so.stok_sistem) as selisih, so.tanggal_opname, 
           NULL as status_validasi, NULL as catatan, NULL as tanggal_validasi, NULL as validator_name
    FROM stok_opname so
    JOIN barang b ON so.barang_id = b.barang_id
    JOIN users u ON so.user_id = u.user_id
    $where_clause
    ORDER BY so.opname_id ASC
    ";
}
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>List Stok Opname - Staff Gudang</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
<style>
/* Pastikan submenu terlihat ketika menu-open */
.nav-item.menu-open > .nav-treeview {
    display: block !important;
}
</style>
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

<?php $active_page = 'stokOpnameList'; include 'include/sidebar_dynamic.php'; ?>

<!-- Main Content -->
<main class="app-main">
<div class="app-content-header">
  <div class="container-fluid">
    <h3 class="mb-3">List Stok Opname</h3>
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
          <div class="col-md-2">
            <label>Cari Barang/User</label>
            <input type="text" name="cari" class="form-control" placeholder="Cari..." value="<?= isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : '' ?>">
          </div>
          <div class="col-md-2">
            <label>Status</label>
            <select name="status" class="form-control">
              <option value="">Semua Status</option>
              <option value="pending" <?= (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : '' ?>>Pending</option>
              <option value="disetujui" <?= (isset($_GET['status']) && $_GET['status'] == 'disetujui') ? 'selected' : '' ?>>Disetujui</option>
              <option value="ditolak" <?= (isset($_GET['status']) && $_GET['status'] == 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
            </select>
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
            <a href="stokOpnameList.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
          </div>
          <div class="col-md-1">
            <label>&nbsp;</label>
            <a href="historyOpnameStaff.php" class="btn btn-info w-100"><i class="bi bi-clock-history"></i> History</a>
          </div>
        </form>
      </div>
    </div>

    <table class="table table-bordered table-striped">
      <thead class="table-secondary">
        <tr>
          <th>No</th>
          <th>Kode Barang</th>
          <th>Nama Barang</th>
          <th>User Pencatat</th>
          <th>Stok Sistem</th>
          <th>Stok Fisik</th>
          <th>Selisih</th>
          <th>Tanggal Opname</th>
          <th>Status</th>
          <th>Tanggal Validasi</th>
          <th>Validator</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
      <?php
      if ($result && mysqli_num_rows($result) > 0) {
          $no = 1;
          while ($row = mysqli_fetch_assoc($result)) {
              $selisih_class = $row['selisih'] > 0 ? 'text-success' : ($row['selisih'] < 0 ? 'text-danger' : '');
              $status_class = '';
              $status_text = 'Pending';
              
              // Ambil status_validasi dengan trim dan lowercase untuk perbandingan yang konsisten
              $status_validasi = isset($row['status_validasi']) ? trim(strtolower($row['status_validasi'])) : '';
              
              if ($status_validasi === 'disetujui') {
                  $status_class = 'badge bg-success';
                  $status_text = 'Disetujui';
              } elseif ($status_validasi === 'ditolak') {
                  $status_class = 'badge bg-danger';
                  $status_text = 'Ditolak';
              } else {
                  $status_class = 'badge bg-warning';
                  $status_text = 'Pending';
              }
              echo "<tr>
                      <td>".$no."</td>
                      <td>".($row['kode_barang'] ?? '-')."</td>
                      <td>{$row['nama_barang']}</td>
                      <td>{$row['username']}</td>
                      <td>{$row['stok_sistem']}</td>
                      <td>{$row['stok_fisik']}</td>
                      <td class='$selisih_class'>".($row['selisih'] > 0 ? '+' : '').$row['selisih']."</td>
                      <td>".date('d-m-Y', strtotime($row['tanggal_opname']))."</td>
                      <td><span class='$status_class'>$status_text</span></td>
                      <td>".($row['tanggal_validasi'] ? date('d-m-Y H:i', strtotime($row['tanggal_validasi'])) : '-')."</td>
                      <td>".($row['validator_name'] ?? '-')."</td>
                      <td>".($row['catatan'] ?? '-')."</td>
                    </tr>";
              $no++;
          }
      } else {
          echo "<tr><td colspan='12' class='text-center'>Belum ada data stok opname</td></tr>";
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
<script>
// Fix untuk menu dropdown yang tidak bisa diklik
document.addEventListener('DOMContentLoaded', function() {
    // Gunakan event delegation untuk menangani klik pada parent menu (href="#")
    const sidebarMenu = document.querySelector('.sidebar-menu');
    if (sidebarMenu) {
        sidebarMenu.addEventListener('click', function(e) {
            const link = e.target.closest('a');
            if (!link) return;
            
            // Jika link adalah parent menu (href="#"), toggle menu
            if (link.getAttribute('href') === '#') {
                e.preventDefault();
                e.stopPropagation();
                const navItem = link.closest('.nav-item');
                if (navItem) {
                    const isOpen = navItem.classList.contains('menu-open');
                    if (isOpen) {
                        navItem.classList.remove('menu-open');
                    } else {
                        navItem.classList.add('menu-open');
                    }
                }
                return false;
            }
            // Jika link adalah submenu (href!="#"), biarkan berfungsi normal - tidak perlu prevent default
        });
    }
    
    // Pastikan semua link submenu bisa diklik
    document.querySelectorAll('.nav-treeview a').forEach(function(link) {
        link.addEventListener('click', function(e) {
            // Biarkan link berfungsi normal - navigasi ke halaman yang dituju
            // Tidak perlu prevent default
        });
    });
});
</script>
</body>
</html>
