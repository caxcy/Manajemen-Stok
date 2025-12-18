<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'pemilik') {
    header("Location: login.php");
    exit;
}
include "config.php";

// Inisialisasi variabel cari
$cari = isset($_GET['cari']) ? $_GET['cari'] : '';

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

$selectFields = "bm1.barang_id, bm1.supplier_id";
if ($hasHarga) $selectFields .= ", bm1.harga";
if ($hasTglKadaluarsa) $selectFields .= ", bm1.tgl_kadaluarsa";
if (!$hasHarga) $selectFields .= ", 0 as harga";
if (!$hasTglKadaluarsa) $selectFields .= ", NULL as tgl_kadaluarsa";

// Buat kondisi pencarian
$where = "";
if ($cari != "") {
    $cari = mysqli_real_escape_string($conn, $cari);
    $where = "WHERE b.kode_barang LIKE '%$cari%' OR b.nama_barang LIKE '%$cari%'";
}

// Ambil daftar barang dengan stok dari tabel barang langsung (tidak diagregasi)
// Harga, supplier, tgl_kadaluarsa dari barang_masuk terbaru
// Pastikan setiap barang_id hanya muncul sekali dengan stok dari tabel barang langsung
$query = "
    SELECT b.barang_id,
           b.kode_barang,
           b.nama_barang,
           b.stok,
           b.kategori_id,
           b.merek_id,
           b.warna_id,
           b.ukuran_id,
           b.satuan_id,
           k.nama_kategori, 
           m.nama_merek, 
           w.nama_warna, 
           u.nama_ukuran, 
           s.nama_satuan,
           $hargaField,
           $tglKadaluarsaField,
           sup.nama_supplier
    FROM barang b
    LEFT JOIN kategori k ON b.kategori_id = k.kategori_id
    LEFT JOIN merek m ON b.merek_id = m.merek_id
    LEFT JOIN warna w ON b.warna_id = w.warna_id
    LEFT JOIN ukuran u ON b.ukuran_id = u.ukuran_id
    LEFT JOIN satuan s ON b.satuan_id = s.satuan_id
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
    $where
    GROUP BY b.barang_id
    ORDER BY b.barang_id ASC
";

$result = mysqli_query($conn, $query);
if (!$result) {
    die("Query Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Daftar Barang - Owner</title>
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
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
<!-- End Navbar -->

<?php $active_page = 'barang'; include 'include/sidebar_dynamic.php'; ?>
<!-- End Sidebar -->

<!-- Main Content -->
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between">
            <h3>Data Barang</h3>
            <form method="get" class="d-flex">
                <input type="text" name="cari" class="form-control" placeholder="Cari barang..." value="<?php echo htmlspecialchars($cari); ?>">
                <button class="btn btn-primary ms-2">Cari</button>
            </form>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            <!-- TABEL BARANG -->
        <div class="card">
          <div class="card-header"><h5 class="card-title">Daftar Barang</h5></div>
          <div class="card-body">
            <table class="table table-bordered table-striped">
              <thead class="table-secondary">
                <tr>
                  <th>No</th>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Kategori</th>
                  <th>Merek</th>
                  <th>Warna</th>
                  <th>Ukuran</th>
                  <th>Satuan</th>
                  <th>Stok</th>
                  <th>Harga</th>
                  <th>Supplier</th>
                  <th>Tanggal Kadaluarsa</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($result) > 0) {
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($result)) {
                        $harga = $row['harga'] ? 'Rp ' . number_format($row['harga'], 0, ',', '.') : '-';
                        $tgl_kadaluarsa = $row['tgl_kadaluarsa'] ? date('d-m-Y', strtotime($row['tgl_kadaluarsa'])) : '-';
                        echo "<tr>
                          <td>".$no."</td>
                          <td>{$row['kode_barang']}</td>
                          <td>{$row['nama_barang']}</td>
                          <td>{$row['nama_kategori']}</td>
                          <td>".($row['nama_merek'] ?? '-')."</td>
                          <td>".($row['nama_warna'] ?? '-')."</td>
                          <td>".($row['nama_ukuran'] ?? '-')."</td>
                          <td>{$row['nama_satuan']}</td>
                          <td><strong>{$row['stok']}</strong></td>
                          <td>{$harga}</td>
                          <td>".($row['nama_supplier'] ?? '-')."</td>
                          <td>{$tgl_kadaluarsa}</td>
                        </tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='12' class='text-center'>Belum ada data</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        </div>
    </div>
</main>

</div>
<script src="template/adminlte/dist/js/adminlte.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>




