<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Ambil data untuk grafik stok
$stokData = mysqli_query($conn, "SELECT nama_barang, stok FROM barang ORDER BY nama_barang ASC");
$labels = [];
$stok = [];
while($row = mysqli_fetch_assoc($stokData)){
    $labels[] = $row['nama_barang'];
    $stok[] = $row['stok'];
}

// Data trend bulanan (6 bulan terakhir)
$trendData = mysqli_query($conn, "
  SELECT 
    DATE_FORMAT(tgl_masuk, '%Y-%m') as bulan,
    SUM(jumlah) as masuk
  FROM barang_masuk
  WHERE tgl_masuk >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(tgl_masuk, '%Y-%m')
  ORDER BY bulan ASC
");
$trendLabels = [];
$trendMasuk = [];
$trendKeluar = [];

// Inisialisasi 6 bulan terakhir
for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $trendLabels[] = date('M Y', strtotime("-$i months"));
    $trendMasuk[$bulan] = 0;
    $trendKeluar[$bulan] = 0;
}

// Isi data masuk
while($row = mysqli_fetch_assoc($trendData)){
    if(isset($trendMasuk[$row['bulan']])){
        $trendMasuk[$row['bulan']] = $row['masuk'];
    }
}

// Data keluar
$trendDataKeluar = mysqli_query($conn, "
  SELECT 
    DATE_FORMAT(tgl_keluar, '%Y-%m') as bulan,
    SUM(jumlah) as keluar
  FROM barang_keluar
  WHERE tgl_keluar >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY DATE_FORMAT(tgl_keluar, '%Y-%m')
  ORDER BY bulan ASC
");
while($row = mysqli_fetch_assoc($trendDataKeluar)){
    if(isset($trendKeluar[$row['bulan']])){
        $trendKeluar[$row['bulan']] = $row['keluar'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Owner</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
          <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>

  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Dashboard Ringkasan</h3>
      </div>
    </div>

    <div class="app-content container-fluid">
      <div class="row">
        <!-- 4 Card -->
        <?php
        // Total Barang
        $qTotal = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang");
        $dTotal = mysqli_fetch_assoc($qTotal);
        
        // Jumlah Barang yang Perlu di Stok Opname (yang status_validasi IS NULL)
        // Cek apakah kolom status_validasi ada
        $check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
        $has_status_col = mysqli_num_rows($check_col) > 0;
        
        if ($has_status_col) {
            $qOpnamePerlu = mysqli_query($conn, "
              SELECT COUNT(*) as total
              FROM stok_opname
              WHERE status_validasi IS NULL
            ");
        } else {
            // Jika kolom belum ada, hitung semua
            $qOpnamePerlu = mysqli_query($conn, "
              SELECT COUNT(*) as total
              FROM stok_opname
            ");
        }
        $dOpnamePerlu = mysqli_fetch_assoc($qOpnamePerlu);
        
        // Jumlah Jenis Barang Masuk Bulan Ini (COUNT DISTINCT, bukan SUM)
        $qMasukBulan = mysqli_query($conn, "
          SELECT COUNT(DISTINCT barang_id) as total 
          FROM barang_masuk 
          WHERE MONTH(tgl_masuk) = MONTH(CURDATE()) 
          AND YEAR(tgl_masuk) = YEAR(CURDATE())
        ");
        $dMasukBulan = mysqli_fetch_assoc($qMasukBulan);
        
        // Jumlah Jenis Barang Keluar Bulan Ini (COUNT DISTINCT, bukan SUM)
        $qKeluarBulan = mysqli_query($conn, "
          SELECT COUNT(DISTINCT barang_id) as total 
          FROM barang_keluar 
          WHERE MONTH(tgl_keluar) = MONTH(CURDATE()) 
          AND YEAR(tgl_keluar) = YEAR(CURDATE())
        ");
        $dKeluarBulan = mysqli_fetch_assoc($qKeluarBulan);
        ?>
        
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-primary">
            <div class="inner">
              <h3><?= $dTotal['total'] ?? 0 ?></h3>
              <p>Total Barang</p>
            </div>
            <i class="bi bi-box small-box-icon"></i>
            <a href="barangListOwner.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success">
            <div class="inner">
              <h3><?= $dOpnamePerlu['total'] ?? 0 ?></h3>
              <p>Perlu Stok Opname</p>
            </div>
            <i class="bi bi-clipboard-check small-box-icon"></i>
            <a href="OWNER/validasi.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-info">
            <div class="inner">
              <h3><?= $dMasukBulan['total'] ?? 0 ?></h3>
              <p>Jenis Barang Masuk Bulan Ini</p>
            </div>
            <i class="bi bi-box-arrow-in-down small-box-icon"></i>
            <a href="laporanTransaksi.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-danger">
            <div class="inner">
              <h3><?= $dKeluarBulan['total'] ?? 0 ?></h3>
              <p>Jenis Barang Keluar Bulan Ini</p>
            </div>
            <i class="bi bi-box-arrow-up small-box-icon"></i>
            <a href="laporanTransaksi.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </div>

      <!-- Grafik Stok -->
      <div class="row mt-4">
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Grafik Stok Barang</h5>
            </div>
            <div class="card-body">
              <div style="height: 300px;">
                <canvas id="stokChart"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- Trend Bulanan -->
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0"><i class="bi bi-graph-up"></i> Trend Bulanan (6 Bulan Terakhir)</h5>
            </div>
            <div class="card-body">
              <div style="height: 300px;">
                <canvas id="trendChart"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row mt-4">
        <!-- Top 10 Barang Terlaris -->
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 10 Barang Terlaris</h5>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm table-striped">
                  <thead>
                    <tr>
                      <th>No</th>
                      <th>Nama Barang</th>
                      <th>Total Keluar</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $qTop10 = mysqli_query($conn, "
                      SELECT b.nama_barang, SUM(bk.jumlah) as total_keluar
                      FROM barang_keluar bk
                      JOIN barang b ON bk.barang_id = b.barang_id
                      GROUP BY b.barang_id, b.nama_barang
                      ORDER BY total_keluar DESC
                      LIMIT 10
                    ");
                    $no = 1;
                    if (mysqli_num_rows($qTop10) > 0) {
                        while ($row = mysqli_fetch_assoc($qTop10)) {
                            echo "<tr>
                                    <td>$no</td>
                                    <td>{$row['nama_barang']}</td>
                                    <td><strong>{$row['total_keluar']}</strong></td>
                                  </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='3' class='text-center'>Belum ada data</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Info Barang Perlu Perhatian -->
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Barang Perlu Perhatian</h5>
            </div>
            <div class="card-body">
              <?php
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

              // Barang Hampir Kadaluarsa (30 hari ke depan)
              if ($hasTglKadaluarsa) {
                $qHampirKadaluarsa = mysqli_query($conn, "
                  SELECT COUNT(DISTINCT b.barang_id) as total
                  FROM barang b
                  INNER JOIN (
                    SELECT bm1.barang_id, bm1.tgl_kadaluarsa
                    FROM barang_masuk bm1
                    INNER JOIN (
                      SELECT barang_id, MAX(masuk_id) as max_id
                      FROM barang_masuk
                      GROUP BY barang_id
                    ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
                  ) bm_latest ON b.barang_id = bm_latest.barang_id
                  WHERE bm_latest.tgl_kadaluarsa IS NOT NULL
                  AND bm_latest.tgl_kadaluarsa BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                  AND b.stok > 0
                ");
              } else {
                $qHampirKadaluarsa = mysqli_query($conn, "SELECT 0 as total");
              }
              $dHampirKadaluarsa = mysqli_fetch_assoc($qHampirKadaluarsa);

              // Barang Kadaluarsa
              if ($hasTglKadaluarsa) {
                $qKadaluarsa = mysqli_query($conn, "
                  SELECT COUNT(DISTINCT b.barang_id) as total
                  FROM barang b
                  INNER JOIN (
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
                ");
              } else {
                $qKadaluarsa = mysqli_query($conn, "SELECT 0 as total");
              }
              $dKadaluarsa = mysqli_fetch_assoc($qKadaluarsa);

              // Barang Slow Moving (tidak terjual >= 30 hari dari tgl_masuk)
              $qSlowMoving = mysqli_query($conn, "
                SELECT COUNT(DISTINCT b.barang_id) as total
                FROM barang b
                LEFT JOIN barang_masuk bm ON b.barang_id = bm.barang_id
                WHERE b.stok > 0
                GROUP BY b.barang_id
                HAVING DATEDIFF(CURDATE(), MAX(bm.tgl_masuk)) >= 30
              ");
              $dSlowMoving = mysqli_fetch_assoc($qSlowMoving);

              // Validasi Opname Pending
              // Cek apakah kolom status_validasi ada
              $check_status_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
              $has_status_col_opname = mysqli_num_rows($check_status_col) > 0;
              
              if ($has_status_col_opname) {
                $qOpnamePending = mysqli_query($conn, "
                  SELECT COUNT(*) as total
                  FROM stok_opname
                  WHERE status_validasi IS NULL
                ");
              } else {
                // Jika kolom belum ada, return 0
                $qOpnamePending = mysqli_query($conn, "SELECT 0 as total");
              }
              $dOpnamePending = mysqli_fetch_assoc($qOpnamePending);
              ?>
              <div class="list-group list-group-flush">
                <div class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <i class="bi bi-exclamation-circle text-warning"></i>
                    <strong>Barang Hampir Kadaluarsa</strong>
                    <br><small class="text-muted">Kadaluarsa dalam 30 hari</small>
                  </div>
                  <span class="badge bg-warning rounded-pill"><?= $dHampirKadaluarsa['total'] ?? 0 ?></span>
                </div>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <i class="bi bi-x-circle text-danger"></i>
                    <strong>Barang Kadaluarsa</strong>
                    <br><small class="text-muted">Sudah melewati tanggal kadaluarsa</small>
                  </div>
                  <span class="badge bg-danger rounded-pill"><?= $dKadaluarsa['total'] ?? 0 ?></span>
                </div>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <i class="bi bi-hourglass-split text-secondary"></i>
                    <strong>Slow Moving</strong>
                    <br><small class="text-muted">Tidak terjual 30 hari</small>
                  </div>
                  <span class="badge bg-secondary rounded-pill"><?= $dSlowMoving['total'] ?? 0 ?></span>
                </div>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                  <div>
                    <i class="bi bi-clipboard-check text-primary"></i>
                    <strong>Validasi Opname Pending</strong>
                    <br><small class="text-muted">Menunggu validasi</small>
                  </div>
                  <span class="badge bg-primary rounded-pill"><?= $dOpnamePending['total'] ?? 0 ?></span>
                </div>
              </div>
              <div class="mt-3">
                <a href="notifikasi.php" class="btn btn-sm btn-outline-primary w-100">
                  <i class="bi bi-bell"></i> Lihat Detail Notifikasi
                </a>
              </div>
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
<script>
// Grafik Stok
const ctx = document.getElementById('stokChart').getContext('2d');
const stokChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'Stok Barang',
            data: <?= json_encode($stok) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.7)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { 
            y: { beginAtZero: true },
            x: {
                ticks: {
                    maxRotation: 45,
                    minRotation: 45,
                    font: { size: 10 }
                }
            }
        },
        plugins: { 
            legend: { display: false },
            tooltip: {
                mode: 'index',
                intersect: false
            }
        }
    }
});

// Trend Bulanan
const trendCtx = document.getElementById('trendChart').getContext('2d');
const trendChart = new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($trendLabels) ?>,
        datasets: [{
            label: 'Barang Masuk',
            data: <?= json_encode(array_values($trendMasuk)) ?>,
            borderColor: 'rgba(40, 167, 69, 1)',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4
        }, {
            label: 'Barang Keluar',
            data: <?= json_encode(array_values($trendKeluar)) ?>,
            borderColor: 'rgba(220, 53, 69, 1)',
            backgroundColor: 'rgba(220, 53, 69, 0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true } }
    }
});
</script>
</body>
</html>
