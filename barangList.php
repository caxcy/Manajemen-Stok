<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Inisialisasi variabel cari
$cari = isset($_GET['cari']) ? $_GET['cari'] : '';

// Proses simpan barang baru
if (isset($_POST['simpan'])) {
    $nama_barang    = $_POST['nama_barang'];
    $kategori_id    = $_POST['kategori_id'];
    $merek_id       = $_POST['merek_id'] ?: "NULL";
    $warna_id       = $_POST['warna_id'] ?: "NULL";
    $ukuran_id      = $_POST['ukuran_id'] ?: "NULL";
    $satuan_id      = $_POST['satuan_id'];

    // ========== GENERATE KODE BARANG OTOMATIS ==========
    
    // Ambil nama kategori
    $qKat = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE kategori_id = '$kategori_id'");
    $rowKat = mysqli_fetch_assoc($qKat);
    $nama_kategori = $rowKat['nama_kategori'];
    
    // Prefix kategori: 3 huruf pertama, tanpa spasi, huruf besar
    $prefix_kat = strtoupper(substr(preg_replace('/\s+/', '', $nama_kategori), 0, 3)); // Elektronik -> ELE
    
    // Ambil nama merek (jika ada)
    $prefix_mrk = 'NON';
    $merek_condition = "IS NULL";
    if ($merek_id != "NULL") {
        $qMrk = mysqli_query($conn, "SELECT nama_merek FROM merek WHERE merek_id = '$merek_id'");
        $rowMrk = mysqli_fetch_assoc($qMrk);
        if ($rowMrk) {
            $nama_merek = $rowMrk['nama_merek'];
            $prefix_mrk = strtoupper(substr(preg_replace('/\s+/', '', $nama_merek), 0, 3)); // Samsung -> SAM
        }
        $merek_condition = "= '$merek_id'";
    }
    
    // Bentuk prefix kode barang
    $prefix = $prefix_kat . '-' . $prefix_mrk . '-';
    
    // Cari kode terakhir untuk kombinasi kategori + merek tersebut
    $sqlLast = "
        SELECT kode_barang 
        FROM barang 
        WHERE kategori_id = '$kategori_id'
          AND merek_id $merek_condition
          AND kode_barang LIKE '$prefix%'
        ORDER BY kode_barang DESC
        LIMIT 1
    ";
    $resLast = mysqli_query($conn, $sqlLast);
    
    $nextNumber = 1;
    if ($rowLast = mysqli_fetch_assoc($resLast)) {
        $lastCode = $rowLast['kode_barang'];        // misal ELE-SAM-0007
        $lastNum  = intval(substr($lastCode, -4));  // 7
        $nextNumber = $lastNum + 1;                 // 8
    }
    
    // Format nomor urut 4 digit
    $running = str_pad($nextNumber, 4, '0', STR_PAD_LEFT); // 0001, 0002, dst.
    
    // Kode barang final
    $kode_barang = $prefix . $running; // contoh: ELE-SAM-0001

    // ========== INSERT BARANG BARU ==========
    $sql = "INSERT INTO barang 
            (kode_barang, nama_barang, kategori_id, merek_id, warna_id, ukuran_id, satuan_id, stok)
            VALUES ('$kode_barang','$nama_barang','$kategori_id',$merek_id,$warna_id,$ukuran_id,'$satuan_id', 0)";
    mysqli_query($conn, $sql);
    header("Location: barangList.php");
    exit;
}

// Hapus barang jika ada parameter hapus
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM barang WHERE barang_id = $id_hapus");
    header("Location: barangList.php");
    exit;
}

// Buat kondisi pencarian
$where = "";
if ($cari != "") {
    $cari = mysqli_real_escape_string($conn, $cari);
    $where = "WHERE b.kode_barang LIKE '%$cari%' OR b.nama_barang LIKE '%$cari%'";
}

// Ambil daftar barang beserta stok (tanpa status, supplier, harga, tgl_kadaluarsa)
$query = "
    SELECT b.*, k.nama_kategori, m.nama_merek, w.nama_warna, u.nama_ukuran, s.nama_satuan
    FROM barang b
    LEFT JOIN kategori k ON b.kategori_id = k.kategori_id
    LEFT JOIN merek m ON b.merek_id = m.merek_id
    LEFT JOIN warna w ON b.warna_id = w.warna_id
    LEFT JOIN ukuran u ON b.ukuran_id = u.ukuran_id
    LEFT JOIN satuan s ON b.satuan_id = s.satuan_id
    $where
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
  <title>Data Barang</title>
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
        <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?></span>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="logout.php">Logout</a>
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
                <input type="text" name="cari" class="form-control" placeholder="Cari barang..." value="<?php echo $cari; ?>">
                <button class="btn btn-primary ms-2">Cari</button>
            </form>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            <!-- FORM TAMBAH BARANG -->
            <div class="card mb-4">
                <div class="card-header"><h5 class="card-title">Tambah Barang Baru</h5></div>
                <div class="card-body">
                    <?php if(isset($_SESSION['error'])) { 
                        echo "<div class='alert alert-danger'>".$_SESSION['error']."</div>";
                        unset($_SESSION['error']);
                    } ?>
                    <form method="post">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Nama Barang</label>
                                <input type="text" name="nama_barang" class="form-control" required>
                            </div>
                            <div class="col-md-2">
                                <label>Kategori</label>
                                <select name="kategori_id" class="form-control" required>
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM kategori");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        echo "<option value='{$row['kategori_id']}'>{$row['nama_kategori']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Merek</label>
                                <select name="merek_id" class="form-control">
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM merek");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        echo "<option value='{$row['merek_id']}'>{$row['nama_merek']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-1">
                                <label>&nbsp;</label>
                                <button type="submit" name="simpan" class="btn btn-success w-100">Simpan</button>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-2">
                                <label>Warna</label>
                                <select name="warna_id" class="form-control">
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM warna");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        echo "<option value='{$row['warna_id']}'>{$row['nama_warna']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Ukuran</label>
                                <select name="ukuran_id" class="form-control">
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM ukuran");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        echo "<option value='{$row['ukuran_id']}'>{$row['nama_ukuran']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Satuan</label>
                                <select name="satuan_id" class="form-control" required>
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM satuan");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        echo "<option value='{$row['satuan_id']}'>{$row['nama_satuan']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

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
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($result) > 0) {
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo "<tr>
                          <td>".$no."</td>
                          <td>{$row['kode_barang']}</td>
                          <td>{$row['nama_barang']}</td>
                          <td>{$row['nama_kategori']}</td>
                          <td>".($row['nama_merek'] ?? '-')."</td>
                          <td>".($row['nama_warna'] ?? '-')."</td>
                          <td>".($row['nama_ukuran'] ?? '-')."</td>
                          <td>{$row['nama_satuan']}</td>
                          <td>{$row['stok']}</td>
                          <td>
                            <a href='editBarang.php?id={$row['barang_id']}' class='btn btn-warning btn-sm'><i class='bi bi-pencil'></i> Edit</a>
                            <a href='daftarBarangLengkap.php?barang_id={$row['barang_id']}' class='btn btn-info btn-sm'><i class='bi bi-eye'></i> Detail</a>
                          </td>
                        </tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='10' class='text-center'>Belum ada data</td></tr>";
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
