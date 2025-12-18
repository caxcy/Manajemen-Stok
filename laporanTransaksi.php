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
    $where[] = "(b.kode_barang LIKE '%$cari%' OR b.nama_barang LIKE '%$cari%' OR u.username LIKE '%$cari%')";
}
if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
    $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
    $where[] = "t.tgl_transaksi >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "t.tgl_transaksi <= '$tgl_sampai'";
}
if (isset($_GET['tipe']) && $_GET['tipe'] != "") {
    $tipe = mysqli_real_escape_string($conn, $_GET['tipe']);
    $where[] = "t.tipe = '$tipe'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Ambil semua transaksi barang masuk dan keluar
$query = "
SELECT t.*, b.kode_barang, b.nama_barang, u.username, 
       CASE t.tipe WHEN 'masuk' THEN 'Barang Masuk' ELSE 'Barang Keluar' END AS tipe_transaksi
FROM (
    SELECT masuk_id AS transaksi_id, barang_id, jumlah, tgl_masuk AS tgl_transaksi, user_id, 'masuk' AS tipe
    FROM barang_masuk
    UNION ALL
    SELECT keluar_id AS transaksi_id, barang_id, jumlah, tgl_keluar AS tgl_transaksi, user_id, 'keluar' AS tipe
    FROM barang_keluar
) t
JOIN barang b ON t.barang_id = b.barang_id
JOIN users u ON t.user_id = u.user_id
$where_clause
ORDER BY t.tgl_transaksi DESC, t.transaksi_id DESC
";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Transaksi</title>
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

<?php $active_page = 'laporanTransaksi'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Laporan Transaksi Barang</h3>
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
                <label>Tipe Transaksi</label>
                <select name="tipe" class="form-control">
                  <option value="">Semua Tipe</option>
                  <option value="masuk" <?= (isset($_GET['tipe']) && $_GET['tipe'] == 'masuk') ? 'selected' : '' ?>>Barang Masuk</option>
                  <option value="keluar" <?= (isset($_GET['tipe']) && $_GET['tipe'] == 'keluar') ? 'selected' : '' ?>>Barang Keluar</option>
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
                <a href="laporanTransaksi.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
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
              <th>Detail Transaksi</th>
              <th>User</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (mysqli_num_rows($result) > 0) {
                $no = 1;
                while ($row = mysqli_fetch_assoc($result)) {
                    // Gabung detail transaksi
                    $detail_parts = [];
                    if (!empty($row['tipe_transaksi'])) {
                        $detail_parts[] = "Tipe: ".$row['tipe_transaksi'];
                    }
                    if (isset($row['jumlah'])) {
                        $detail_parts[] = "Jumlah: ".$row['jumlah'];
                    }
                    if (!empty($row['tgl_transaksi'])) {
                        $detail_parts[] = "Tanggal: ".date('d-m-Y', strtotime($row['tgl_transaksi']));
                    }
                    $detail_gabung = !empty($detail_parts) ? implode(" | ", $detail_parts) : '-';

                    echo "<tr>
                            <td>".$no."</td>
                            <td>".$row['kode_barang']."</td>
                            <td>".$row['nama_barang']."</td>
                            <td>".$detail_gabung."</td>
                            <td>".$row['username']."</td>
                          </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='5' class='text-center'>Belum ada transaksi</td></tr>";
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
    const wb = XLSX.utils.table_to_book(table, {sheet: "Laporan Transaksi"});
    XLSX.writeFile(wb, "Laporan_Transaksi_" + new Date().toISOString().split('T')[0] + ".xlsx");
}
</script>
</body>
</html>
