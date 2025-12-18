<?php
session_start();
if (!isset($_SESSION['username'])) {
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
    $where[] = "so.tanggal_opname >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "so.tanggal_opname <= '$tgl_sampai'";
}
if (isset($_GET['filter_selisih']) && $_GET['filter_selisih'] != "") {
    $filter_selisih = mysqli_real_escape_string($conn, $_GET['filter_selisih']);
    if ($filter_selisih == 'ada') {
        $where[] = "(so.stok_fisik - so.stok_sistem) != 0";
    } elseif ($filter_selisih == 'tidak_ada') {
        $where[] = "(so.stok_fisik - so.stok_sistem) = 0";
    }
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Stok Opname</title>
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
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Pemilik)</span>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'laporanOpname'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Laporan Stok Opname</h3>
      </div>
    </div>

    <div class="app-content container-fluid">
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
              <label>Tanggal Dari</label>
              <input type="date" name="tgl_dari" class="form-control" value="<?= isset($_GET['tgl_dari']) ? htmlspecialchars($_GET['tgl_dari']) : '' ?>">
            </div>
            <div class="col-md-2">
              <label>Tanggal Sampai</label>
              <input type="date" name="tgl_sampai" class="form-control" value="<?= isset($_GET['tgl_sampai']) ? htmlspecialchars($_GET['tgl_sampai']) : '' ?>">
            </div>
            <div class="col-md-2">
              <label>Filter Selisih</label>
              <select name="filter_selisih" class="form-control">
                <option value="">Semua</option>
                <option value="ada" <?= (isset($_GET['filter_selisih']) && $_GET['filter_selisih'] == 'ada') ? 'selected' : '' ?>>Ada Selisih</option>
                <option value="tidak_ada" <?= (isset($_GET['filter_selisih']) && $_GET['filter_selisih'] == 'tidak_ada') ? 'selected' : '' ?>>Tidak Ada Selisih</option>
              </select>
            </div>
            <div class="col-md-1">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button>
            </div>
            <div class="col-md-1">
              <label>&nbsp;</label>
              <a href="laporanOpname.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
            </div>
            <div class="col-md-1">
              <label>&nbsp;</label>
              <button type="button" onclick="exportExcel()" class="btn btn-success w-100"><i class="bi bi-file-earmark-excel"></i> Export</button>
            </div>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5>Daftar Stok Opname</h5>
        </div>
        <div class="card-body">
          <table class="table table-bordered table-striped" id="tabelLaporan">
            <thead class="table-secondary">
              <tr>
                <th>No</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Detail Opname</th>
                <th>User</th>
              </tr>
            </thead>
            <tbody>
            <?php
            $query = "
              SELECT so.opname_id, so.tanggal_opname, b.kode_barang, b.nama_barang, so.stok_sistem, so.stok_fisik,
                     (so.stok_fisik - so.stok_sistem) AS selisih, u.username
              FROM stok_opname so
              JOIN barang b ON so.barang_id = b.barang_id
              JOIN users u ON so.user_id = u.user_id
              $where_clause
              ORDER BY so.tanggal_opname DESC
            ";
            $result = mysqli_query($conn, $query);
            if(mysqli_num_rows($result) > 0){
                $no = 1;
                while($row = mysqli_fetch_assoc($result)){
                    $detail_parts = [];
                    if (!empty($row['tanggal_opname'])) {
                        $detail_parts[] = "Tanggal: ".date('d-m-Y', strtotime($row['tanggal_opname']));
                    }
                    $detail_parts[] = "Stok Sistem: ".$row['stok_sistem'];
                    $detail_parts[] = "Stok Fisik: ".$row['stok_fisik'];
                    $detail_parts[] = "Selisih: ".$row['selisih'];
                    $detail_gabung = implode(" | ", $detail_parts);

                    echo "<tr>
                        <td>".$no."</td>
                        <td>".($row['kode_barang'] ?? '-')."</td>
                        <td>".$row['nama_barang']."</td>
                        <td>".$detail_gabung."</td>
                        <td>".$row['username']."</td>
                    </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='5' class='text-center'>Belum ada data stok opname</td></tr>";
            }
            ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="app-footer text-center">
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
function exportExcel() {
    const table = document.getElementById('tabelLaporan');
    const wb = XLSX.utils.table_to_book(table, {sheet: "Laporan Stok Opname"});
    XLSX.writeFile(wb, "Laporan_Stok_Opname_" + new Date().toISOString().split('T')[0] + ".xlsx");
}
</script>
</body>
</html>
