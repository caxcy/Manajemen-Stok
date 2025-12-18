<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}
include "config.php";

$user_id_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// Filter
$where = [];
if ($user_id_filter > 0) {
    $where[] = "user_id = $user_id_filter";
}
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(username LIKE '%$cari%' OR aktivitas LIKE '%$cari%' OR tabel_terkait LIKE '%$cari%')";
}
if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
    $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
    $where[] = "DATE(waktu) >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "DATE(waktu) <= '$tgl_sampai'";
}
if (isset($_GET['tipe']) && $_GET['tipe'] != "") {
    $tipe = mysqli_real_escape_string($conn, $_GET['tipe']);
    $where[] = "tipe_aktivitas = '$tipe'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Ambil activity log (jika tabel activity_log ada)
// Jika belum ada, buat query untuk log dari berbagai tabel transaksi
$activity_query = "
    SELECT 
        'INSERT' as tipe_aktivitas,
        CONCAT('Tambah ', 
            CASE 
                WHEN 'barang_masuk' THEN 'Barang Masuk'
                WHEN 'barang_keluar' THEN 'Barang Keluar'
                WHEN 'retur' THEN 'Retur'
                WHEN 'stok_opname' THEN 'Stok Opname'
                ELSE 'Data'
            END
        ) as aktivitas,
        'barang_masuk' as tabel_terkait,
        bm.masuk_id as id_terkait,
        u.username,
        u.user_id,
        bm.tgl_masuk as waktu
    FROM barang_masuk bm
    JOIN users u ON bm.user_id = u.user_id
    
    UNION ALL
    
    SELECT 
        'INSERT' as tipe_aktivitas,
        'Tambah Barang Keluar' as aktivitas,
        'barang_keluar' as tabel_terkait,
        bk.keluar_id as id_terkait,
        u.username,
        u.user_id,
        bk.tgl_keluar as waktu
    FROM barang_keluar bk
    JOIN users u ON bk.user_id = u.user_id
    
    UNION ALL
    
    SELECT 
        'INSERT' as tipe_aktivitas,
        'Tambah Retur' as aktivitas,
        'retur' as tabel_terkait,
        r.retur_id as id_terkait,
        u.username,
        u.user_id,
        r.tanggal_retur as waktu
    FROM retur r
    JOIN users u ON r.user_id = u.user_id
    
    UNION ALL
    
    SELECT 
        'INSERT' as tipe_aktivitas,
        'Input Stok Opname' as aktivitas,
        'stok_opname' as tabel_terkait,
        so.opname_id as id_terkait,
        u.username,
        u.user_id,
        so.tanggal_opname as waktu
    FROM stok_opname so
    JOIN users u ON so.user_id = u.user_id
    
    ORDER BY waktu DESC
    LIMIT 500
";

// Jika ada filter, tambahkan WHERE
if (!empty($where_clause)) {
    // Karena UNION ALL, kita perlu wrap query
    $activity_query = "SELECT * FROM ($activity_query) as combined $where_clause ORDER BY waktu DESC";
}

$activities = mysqli_query($conn, $activity_query);

// Ambil user untuk filter
$user_list = mysqli_query($conn, "SELECT * FROM users ORDER BY username ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Activity Log</title>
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
        <h3 class="mb-3">Activity Log</h3>
        <a href="userList.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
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
                <label>Cari</label>
                <input type="text" name="cari" class="form-control" placeholder="Cari..." value="<?= isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : '' ?>">
              </div>
              <div class="col-md-2">
                <label>User</label>
                <select name="user_id" class="form-control">
                  <option value="">Semua User</option>
                  <?php 
                  mysqli_data_seek($user_list, 0);
                  while($u = mysqli_fetch_assoc($user_list)): ?>
                    <option value="<?= $u['user_id'] ?>" <?= (isset($_GET['user_id']) && $_GET['user_id'] == $u['user_id']) ? 'selected' : '' ?>>
                      <?= $u['username'] ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label>Tipe Aktivitas</label>
                <select name="tipe" class="form-control">
                  <option value="">Semua Tipe</option>
                  <option value="INSERT" <?= (isset($_GET['tipe']) && $_GET['tipe'] == 'INSERT') ? 'selected' : '' ?>>Insert</option>
                  <option value="UPDATE" <?= (isset($_GET['tipe']) && $_GET['tipe'] == 'UPDATE') ? 'selected' : '' ?>>Update</option>
                  <option value="DELETE" <?= (isset($_GET['tipe']) && $_GET['tipe'] == 'DELETE') ? 'selected' : '' ?>>Delete</option>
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
                <a href="activityLog.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
              </div>
            </form>
          </div>
        </div>

        <table class="table table-bordered table-striped">
          <thead class="table-secondary">
            <tr>
              <th>Waktu</th>
              <th>User</th>
              <th>Tipe</th>
              <th>Aktivitas</th>
              <th>Tabel Terkait</th>
              <th>ID Terkait</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($activities && mysqli_num_rows($activities) > 0) {
                while ($row = mysqli_fetch_assoc($activities)) {
                    $tipe_class = $row['tipe_aktivitas'] == 'INSERT' ? 'badge bg-success' : ($row['tipe_aktivitas'] == 'UPDATE' ? 'badge bg-warning' : 'badge bg-danger');
                    echo "<tr>
                      <td>".date('d-m-Y H:i:s', strtotime($row['waktu']))."</td>
                      <td>".$row['username']."</td>
                      <td><span class='$tipe_class'>".$row['tipe_aktivitas']."</span></td>
                      <td>".$row['aktivitas']."</td>
                      <td>".$row['tabel_terkait']."</td>
                      <td>".$row['id_terkait']."</td>
                    </tr>";
                }
            } else {
                echo "<tr><td colspan='6' class='text-center'>Belum ada activity log</td></tr>";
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



