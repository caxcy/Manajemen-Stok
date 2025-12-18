<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}
include "config.php";

// Ambil history tindakan untuk exclude barang yang sudah ada tindakan
$historyTindakanForExclude = mysqli_query($conn, "
    SELECT DISTINCT barang_id
    FROM logtindakanowner
");
$barangSudahTindakanIds = [];
while ($ht = mysqli_fetch_assoc($historyTindakanForExclude)) {
    $barangSudahTindakanIds[] = $ht['barang_id'];
}
$barangSudahTindakanIdsStr = !empty($barangSudahTindakanIds) ? implode(',', $barangSudahTindakanIds) : '0';

// Ambil barang slow-moving (tidak terjual >= 30 hari dari tgl_masuk)
// Barang yang masuk >= 30 hari yang lalu dan belum terjual
// EXCLUDE barang yang sudah ada tindakan
$slowMoving = mysqli_query($conn, "
    SELECT b.*, 
           DATEDIFF(CURDATE(), MAX(bm.tgl_masuk)) as hari_tidak_terjual
    FROM barang b
    LEFT JOIN barang_masuk bm ON b.barang_id = bm.barang_id
    WHERE b.stok > 0
    AND b.barang_id NOT IN ($barangSudahTindakanIdsStr)
    GROUP BY b.barang_id
    HAVING hari_tidak_terjual >= 30
    ORDER BY hari_tidak_terjual DESC
");

// Cek apakah kolom tgl_kadaluarsa ada di tabel barang_masuk
$checkColumn = mysqli_query($conn, "
  SELECT COUNT(*) as col_exists
  FROM information_schema.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'barang_masuk' 
  AND COLUMN_NAME = 'tgl_kadaluarsa'
");
$colCheck = mysqli_fetch_assoc($checkColumn);
$hasTglKadaluarsa = ($colCheck['col_exists'] > 0);

// Ambil barang mendekati kadaluarsa (<= 30 hari) dari barang_masuk terbaru
// EXCLUDE barang yang sudah ada tindakan
if ($hasTglKadaluarsa) {
    $nearExpiry = mysqli_query($conn, "
        SELECT b.*, bm_latest.tgl_kadaluarsa, DATEDIFF(bm_latest.tgl_kadaluarsa, CURDATE()) as hari_menuju_kadaluarsa
        FROM barang b
        LEFT JOIN (
            SELECT bm1.barang_id, bm1.tgl_kadaluarsa
            FROM barang_masuk bm1
            INNER JOIN (
                SELECT barang_id, MAX(masuk_id) as max_id
                FROM barang_masuk
                GROUP BY barang_id
            ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
        ) bm_latest ON b.barang_id = bm_latest.barang_id
        WHERE bm_latest.tgl_kadaluarsa IS NOT NULL 
        AND bm_latest.tgl_kadaluarsa >= CURDATE()
        AND DATEDIFF(bm_latest.tgl_kadaluarsa, CURDATE()) <= 30
        AND b.stok > 0
        AND b.barang_id NOT IN ($barangSudahTindakanIdsStr)
        ORDER BY bm_latest.tgl_kadaluarsa ASC
    ");
} else {
    $nearExpiry = mysqli_query($conn, "SELECT b.*, NULL as tgl_kadaluarsa, 0 as hari_menuju_kadaluarsa FROM barang b WHERE 1=0");
}

// Ambil barang sudah kadaluarsa dari barang_masuk terbaru
// EXCLUDE barang yang sudah ada tindakan
if ($hasTglKadaluarsa) {
    $expired = mysqli_query($conn, "
        SELECT b.*, bm_latest.tgl_kadaluarsa, DATEDIFF(CURDATE(), bm_latest.tgl_kadaluarsa) as hari_kadaluarsa
        FROM barang b
        LEFT JOIN (
            SELECT bm1.barang_id, bm1.tgl_kadaluarsa
            FROM barang_masuk bm1
            INNER JOIN (
                SELECT barang_id, MAX(masuk_id) as max_id
                FROM barang_masuk
                GROUP BY barang_id
            ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
        ) bm_latest ON b.barang_id = bm_latest.barang_id
        WHERE bm_latest.tgl_kadaluarsa IS NOT NULL 
        AND bm_latest.tgl_kadaluarsa < CURDATE()
        AND b.stok > 0
        AND b.barang_id NOT IN ($barangSudahTindakanIdsStr)
        ORDER BY bm_latest.tgl_kadaluarsa ASC
    ");
} else {
    $expired = mysqli_query($conn, "SELECT b.*, NULL as tgl_kadaluarsa, 0 as hari_kadaluarsa FROM barang b WHERE 1=0");
}

// Ambil history tindakan owner
$historyTindakan = mysqli_query($conn, "
    SELECT l.*, b.kode_barang, b.nama_barang, u.username, u.role
    FROM logtindakanowner l
    JOIN barang b ON l.barang_id = b.barang_id
    JOIN users u ON l.user_id = u.user_id
    ORDER BY l.created_at DESC
    LIMIT 50
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Notifikasi - Admin</title>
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
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Admin)</span>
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
        <h3 class="mb-3">Notifikasi & History Tindakan Owner</h3>
        <p class="text-muted">Anda dapat melihat notifikasi barang dan history tindakan yang dilakukan Owner</p>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Barang Kadaluarsa -->
        <div class="card mb-4">
          <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Barang Kadaluarsa</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Stok</th>
                  <th>Tanggal Kadaluarsa</th>
                  <th>Hari Kadaluarsa</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($expired) > 0) {
                    while ($row = mysqli_fetch_assoc($expired)) {
                        echo "<tr>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td>".$row['stok']."</td>
                          <td>".date('d-m-Y', strtotime($row['tgl_kadaluarsa']))."</td>
                          <td><span class='badge bg-danger'>".$row['hari_kadaluarsa']." hari</span></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' class='text-center'>Tidak ada barang kadaluarsa</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Barang Mendekati Kadaluarsa -->
        <div class="card mb-4">
          <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-exclamation-circle"></i> Barang Mendekati Kadaluarsa (≤ 30 hari)</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Stok</th>
                  <th>Tanggal Kadaluarsa</th>
                  <th>Hari Menuju Kadaluarsa</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($nearExpiry) > 0) {
                    while ($row = mysqli_fetch_assoc($nearExpiry)) {
                        $badge_class = $row['hari_menuju_kadaluarsa'] <= 7 ? 'bg-danger' : ($row['hari_menuju_kadaluarsa'] <= 15 ? 'bg-warning' : 'bg-info');
                        echo "<tr>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td>".$row['stok']."</td>
                          <td>".date('d-m-Y', strtotime($row['tgl_kadaluarsa']))."</td>
                          <td><span class='badge $badge_class'>".$row['hari_menuju_kadaluarsa']." hari</span></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' class='text-center'>Tidak ada barang mendekati kadaluarsa</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Barang Slow Moving -->
        <div class="card mb-4">
          <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Barang Slow Moving (≥ 30 hari tidak terjual)</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Stok</th>
                  <th>Hari Tidak Terjual</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($slowMoving) > 0) {
                    while ($row = mysqli_fetch_assoc($slowMoving)) {
                        echo "<tr>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td>".$row['stok']."</td>
                          <td><span class='badge bg-info'>".$row['hari_tidak_terjual']." hari</span></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' class='text-center'>Tidak ada barang slow moving</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- History Tindakan Owner -->
        <div class="card">
          <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> History Tindakan Owner</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Kode Barang</th>
                  <th>Barang</th>
                  <th>Jenis Peringatan</th>
                  <th>Catatan</th>
                  <th>Oleh</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($historyTindakan) > 0) {
                    while ($row = mysqli_fetch_assoc($historyTindakan)) {
                        $jenis_badge = $row['jenis_peringatan'] == 'Kadaluarsa' ? 'bg-danger' : 'bg-info';
                        echo "<tr>
                          <td>".date('d-m-Y H:i', strtotime($row['created_at']))."</td>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td><span class='badge $jenis_badge'>".$row['jenis_peringatan']."</span></td>
                          <td>".($row['catatan'] ?? '-')."</td>
                          <td>".$row['username']." (".$row['role'].")</td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' class='text-center'>Belum ada history tindakan</td></tr>";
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
</body>
</html>

