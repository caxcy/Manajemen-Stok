<?php
session_start();
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Filter
$where = [];
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.nama_barang LIKE '%$cari%' OR b.kode_barang LIKE '%$cari%')";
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

// Cek apakah kolom status_id, harga, dan tgl_kadaluarsa ada di tabel barang_masuk
$checkColumns = mysqli_query($conn, "
  SELECT 
    SUM(CASE WHEN COLUMN_NAME = 'status_id' THEN 1 ELSE 0 END) as has_status_id,
    SUM(CASE WHEN COLUMN_NAME = 'harga' THEN 1 ELSE 0 END) as has_harga,
    SUM(CASE WHEN COLUMN_NAME = 'tgl_kadaluarsa' THEN 1 ELSE 0 END) as has_tgl_kadaluarsa
  FROM information_schema.COLUMNS 
  WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'barang_masuk' 
  AND COLUMN_NAME IN ('status_id', 'harga', 'tgl_kadaluarsa')
");
$colChecks = mysqli_fetch_assoc($checkColumns);
$hasStatusId = ($colChecks['has_status_id'] > 0);
$hasHarga = ($colChecks['has_harga'] > 0);
$hasTglKadaluarsa = ($colChecks['has_tgl_kadaluarsa'] > 0);

// Buat query dinamis berdasarkan kolom yang ada
$hargaField = $hasHarga ? "bm_latest.harga" : "0 as harga";
$tglKadaluarsaField = $hasTglKadaluarsa ? "bm_latest.tgl_kadaluarsa" : "NULL as tgl_kadaluarsa";

$selectFields = "bm1.barang_id";
if ($hasStatusId) $selectFields .= ", bm1.status_id";
if ($hasHarga) $selectFields .= ", bm1.harga";
if ($hasTglKadaluarsa) $selectFields .= ", bm1.tgl_kadaluarsa";
if (!$hasStatusId) $selectFields .= ", NULL as status_id";
if (!$hasHarga) $selectFields .= ", 0 as harga";
if (!$hasTglKadaluarsa) $selectFields .= ", NULL as tgl_kadaluarsa";

// Ambil data stok barang dengan info dari barang_masuk terbaru (tanpa supplier karena bisa berbeda)
$query = "
SELECT b.*, k.nama_kategori, m.nama_merek, w.nama_warna, u.nama_satuan, 
       sb.nama_status, $hargaField, $tglKadaluarsaField
FROM barang b
LEFT JOIN kategori k ON b.kategori_id = k.kategori_id
LEFT JOIN merek m ON b.merek_id = m.merek_id
LEFT JOIN warna w ON b.warna_id = w.warna_id
LEFT JOIN satuan u ON b.satuan_id = u.satuan_id
LEFT JOIN (
    SELECT $selectFields
    FROM barang_masuk bm1
    INNER JOIN (
        SELECT barang_id, MAX(masuk_id) as max_id
        FROM barang_masuk
        GROUP BY barang_id
    ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
) bm_latest ON b.barang_id = bm_latest.barang_id
LEFT JOIN status_barang sb ON bm_latest.status_id = sb.status_id
$where_clause
ORDER BY b.nama_barang ASC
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
  <title>Laporan Stok</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
  <style>
    .stok-rendah { background-color: #f8d7da; } /* merah muda */
    .stok-sedang { background-color: #fff3cd; } /* kuning */
  </style>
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

<?php $active_page = 'laporanStok'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Laporan Stok Barang</h3>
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
                <a href="laporanStok.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
              </div>
              <div class="col-md-1">
                <label>&nbsp;</label>
                <button type="button" onclick="exportExcel()" class="btn btn-success w-100"><i class="bi bi-file-earmark-excel"></i> Export</button>
              </div>
            </form>
          </div>
        </div>

        <table class="table table-bordered table-striped" id="tabelLaporan">
          <thead class="table-secondary">
            <tr>
              <th>No</th>
              <th>Kode Barang</th>
              <th>Nama Barang</th>
              <th>Detail Barang</th>
              <th>Stok</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (mysqli_num_rows($result) > 0) {
                $no = 1;
                while ($row = mysqli_fetch_assoc($result)) {
                    $kelas = "";
                    if ($row['stok'] <= 5) $kelas = "stok-rendah";
                    elseif ($row['stok'] <= 10) $kelas = "stok-sedang";

                    // Gabung detail barang seperti alamat
                    $detail_parts = [];
                    if (!empty($row['nama_kategori'])) {
                        $detail_parts[] = "Kategori: ".$row['nama_kategori'];
                    }
                    if (!empty($row['nama_merek'])) {
                        $detail_parts[] = "Merek: ".$row['nama_merek'];
                    }
                    if (!empty($row['nama_warna'])) {
                        $detail_parts[] = "Warna: ".$row['nama_warna'];
                    }
                    if (!empty($row['nama_satuan'])) {
                        $detail_parts[] = "Satuan: ".$row['nama_satuan'];
                    }
                    if (!empty($row['nama_status'])) {
                        $detail_parts[] = "Status: ".$row['nama_status'];
                    }
                    $detail_gabung = !empty($detail_parts) ? implode(" | ", $detail_parts) : '-';

                    echo "<tr class='$kelas'>
                            <td>".$no."</td>
                            <td>".$row['kode_barang']."</td>
                            <td>".$row['nama_barang']."</td>
                            <td>".$detail_gabung."</td>
                            <td>".$row['stok']."</td>
                          </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='5' class='text-center'>Belum ada data barang</td></tr>";
            }
            ?>
          </tbody>
        </table>
        <div class="mt-3">
          <a href="dashboardAdmin.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>
      </div>
    </div>
  </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
function exportExcel() {
    const table = document.getElementById('tabelLaporan');
    const wb = XLSX.utils.table_to_book(table, {sheet: "Laporan Stok"});
    XLSX.writeFile(wb, "Laporan_Stok_" + new Date().toISOString().split('T')[0] + ".xlsx");
}
</script>
</body>
</html>
