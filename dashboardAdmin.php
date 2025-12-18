<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Dashboard Admin - Sistem Manajemen Inventori</title>

  <!-- CSS AdminLTE -->
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css" />
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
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
  <!-- End Navbar -->

 <!-- Sidebar -->
<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>
<!-- End Sidebar -->

  <!-- Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Dashboard Admin</h3>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- 3 Info Boxes -->
        <div class="row mb-4">
          <div class="col-lg-4 col-12">
            <div class="small-box text-bg-primary">
              <div class="inner">
                <?php $d1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang")); ?>
                <h3><?= $d1['total']; ?></h3>
                <p>Total Barang</p>
              </div>
              <i class="bi bi-box small-box-icon"></i>
              <a href="daftarBarangLengkap.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>

          <div class="col-lg-4 col-12">
            <div class="small-box text-bg-success">
              <div class="inner">
                <?php $d2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang_masuk")); ?>
                <h3><?= $d2['total']; ?></h3>
                <p>Total Barang Masuk</p>
              </div>
              <i class="bi bi-box-arrow-in-down small-box-icon"></i>
              <a href="barangMasuk.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>

          <div class="col-lg-4 col-12">
            <div class="small-box text-bg-danger">
              <div class="inner">
                <?php $d3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang_keluar")); ?>
                <h3><?= $d3['total']; ?></h3>
                <p>Total Barang Keluar</p>
              </div>
              <i class="bi bi-box-arrow-up small-box-icon"></i>
              <a href="barangKeluar.php" class="small-box-footer">Lihat Semua <i class="bi bi-arrow-right"></i></a>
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
                </div>
                <div class="mt-3">
                  <a href="notifikasiAdmin.php" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-bell"></i> Lihat Detail Notifikasi
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Barang Terbaru -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Barang Terbaru</h3>
            <a href="daftarBarangLengkap.php" class="btn btn-sm btn-primary float-end">Lihat Semua</a>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead class="table-secondary">
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Kategori</th>
                  <th>Merek</th>
                  <th>Supplier</th>
                  <th>Harga Per Unit</th>
                  <th>Stok</th>
                  <th>Tgl Kadaluarsa</th>
                </tr>
              </thead>
              <tbody>
              <?php
              // Cek apakah kolom harga dan tgl_kadaluarsa ada di tabel barang_masuk
              $checkColumns = mysqli_query($conn, "
                SELECT 
                  SUM(CASE WHEN COLUMN_NAME = 'harga' THEN 1 ELSE 0 END) as has_harga,
                  SUM(CASE WHEN COLUMN_NAME = 'tgl_kadaluarsa' THEN 1 ELSE 0 END) as has_tgl_kadaluarsa
                FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'barang_masuk' 
                AND COLUMN_NAME IN ('harga', 'tgl_kadaluarsa')
              ");
              $colChecks = mysqli_fetch_assoc($checkColumns);
              $hasHarga = ($colChecks['has_harga'] > 0);
              $hasTglKadaluarsa = ($colChecks['has_tgl_kadaluarsa'] > 0);

              // Buat query dinamis berdasarkan kolom yang ada
              $hargaField = $hasHarga ? "bm_latest.harga" : "0 as harga";
              $tglKadaluarsaField = $hasTglKadaluarsa ? "bm_latest.tgl_kadaluarsa" : "NULL as tgl_kadaluarsa";
              $selectFields = $hasHarga && $hasTglKadaluarsa 
                ? "bm1.barang_id, bm1.supplier_id, bm1.harga, bm1.tgl_kadaluarsa"
                : ($hasHarga 
                  ? "bm1.barang_id, bm1.supplier_id, bm1.harga, NULL as tgl_kadaluarsa"
                  : "bm1.barang_id, bm1.supplier_id, 0 as harga, NULL as tgl_kadaluarsa");

              $query = "
                SELECT b.barang_id, b.kode_barang, b.nama_barang, k.nama_kategori, m.nama_merek, 
                       sup.nama_supplier, $hargaField, $tglKadaluarsaField,
                       (IFNULL(SUM(bm.jumlah),0) - IFNULL(SUM(bk.jumlah),0) + IFNULL(SUM(so.selisih),0)) AS stok
                FROM barang b
                LEFT JOIN kategori k ON b.kategori_id = k.kategori_id
                LEFT JOIN merek m ON b.merek_id = m.merek_id
                LEFT JOIN barang_masuk bm ON b.barang_id = bm.barang_id
                LEFT JOIN barang_keluar bk ON b.barang_id = bk.barang_id
                LEFT JOIN stok_opname so ON b.barang_id = so.barang_id
                LEFT JOIN (
                    SELECT $selectFields
                    FROM barang_masuk bm1
                    INNER JOIN (
                        SELECT barang_id, MAX(masuk_id) as max_id
                        FROM barang_masuk
                        GROUP BY barang_id
                    ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
                ) bm_latest ON b.barang_id = bm_latest.barang_id
                LEFT JOIN supplier sup ON bm_latest.supplier_id = sup.supplier_id
                GROUP BY b.barang_id
                ORDER BY b.barang_id DESC
                LIMIT 5
              ";
              $result = mysqli_query($conn, $query);
              if (mysqli_num_rows($result) > 0) {
                $no = 1;
                while ($row = mysqli_fetch_assoc($result)) {
                  echo "<tr>
                    <td>{$row['kode_barang']}</td>
                    <td>{$row['nama_barang']}</td>
                    <td>{$row['nama_kategori']}</td>
                    <td>".($row['nama_merek'] ?? '-')."</td>
                    <td>".($row['nama_supplier'] ?? '-')."</td>
                    <td>Rp " . number_format($row['harga'] ?? 0, 0, ',', '.') . "</td>
                    <td>{$row['stok']}</td>
                    <td>".($row['tgl_kadaluarsa'] ? date('d-m-Y', strtotime($row['tgl_kadaluarsa'])) : '-')."</td>
                  </tr>";
                  $no++;
                }
              } else {
                echo "<tr><td colspan='8' class='text-center'>Belum ada data barang</td></tr>";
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
    <strong>&copy; 2025 Sistem Manajemen Inventori.</strong> All rights reserved.
  </footer>

</div>

<!-- JS -->
<script src="template/adminlte/dist/js/adminlte.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
