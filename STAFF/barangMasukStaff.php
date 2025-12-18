<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'gudang') {
    header("Location: ../login.php");
    exit;
}
include "../config.php";

$user_id = $_SESSION['user_id'];
$form_alert = "";

// Proses Tambah Barang Masuk (disamakan dengan halaman admin)
if (isset($_POST['tambah'])) {
    $barang_id   = intval($_POST['barang_id']);
    $jumlah      = intval($_POST['jumlah']);
    $supplier_id = intval($_POST['supplier_id']);
    $status_id   = !empty($_POST['status_id']) ? intval($_POST['status_id']) : "NULL";
    $harga       = isset($_POST['harga']) ? intval($_POST['harga']) : 0;
    $tgl_kadaluarsa = !empty($_POST['tgl_kadaluarsa']) ? "'".$_POST['tgl_kadaluarsa']."'" : "NULL";
    $tgl_masuk   = date("Y-m-d");
    $user_id     = $_SESSION['user_id'];

    // Validasi lebih ketat
    if ($jumlah <= 0) {
        $form_alert = "<div class='alert alert-danger mt-2'>Jumlah harus lebih dari 0!</div>";
    } elseif (!$barang_id) {
        $form_alert = "<div class='alert alert-danger mt-2'>Barang harus dipilih!</div>";
    } elseif (!$supplier_id) {
        $form_alert = "<div class='alert alert-danger mt-2'>Supplier harus dipilih!</div>";
    } else {
        // Insert data barang masuk (menggunakan kolom lengkap seperti admin)
        $insert = mysqli_query($conn, "INSERT INTO barang_masuk (barang_id, jumlah, tgl_masuk, supplier_id, status_id, harga, tgl_kadaluarsa, user_id) 
                                       VALUES ($barang_id, $jumlah, '$tgl_masuk', $supplier_id, $status_id, $harga, $tgl_kadaluarsa, $user_id)");

        if ($insert) {
            // Sync stok otomatis dari semua transaksi
            syncStokOtomatis($conn, $barang_id);
            $form_alert = "<div class='alert alert-success mt-2'>Barang masuk berhasil ditambahkan dan stok terupdate!</div>";
            // Jika mau, bisa kosongkan $_POST di sini supaya form reset setelah sukses
            // $_POST = [];
        } else {
            $form_alert = "<div class='alert alert-danger mt-2'>Gagal menambahkan barang masuk: ".mysqli_error($conn)."</div>";
        }
    }
}

// Ambil data untuk select dropdown dan kode barang
$barang_list = [];
$barang_query = mysqli_query($conn, "SELECT barang_id, kode_barang, nama_barang FROM barang ORDER BY kode_barang ASC");
while ($row = mysqli_fetch_assoc($barang_query)) {
    $barang_list[] = $row;
}
$barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang ASC");
$supplier = mysqli_query($conn, "SELECT * FROM supplier ORDER BY nama_supplier ASC");

// Ambil data barang masuk untuk tabel
$where = [];
if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.kode_barang LIKE '%$cari%' OR b.nama_barang LIKE '%$cari%' OR s.nama_supplier LIKE '%$cari%')";
}
if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
    $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
    $where[] = "bm.tgl_masuk >= '$tgl_dari'";
}
if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
    $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
    $where[] = "bm.tgl_masuk <= '$tgl_sampai'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT bm.masuk_id, bm.barang_id, b.kode_barang, b.nama_barang, bm.jumlah, bm.tgl_masuk, s.nama_supplier, u.username
        FROM barang_masuk bm
        JOIN barang b ON bm.barang_id=b.barang_id
        JOIN supplier s ON bm.supplier_id=s.supplier_id
        JOIN users u ON bm.user_id=u.user_id
        $where_clause
        ORDER BY bm.masuk_id ASC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Barang Masuk - Staff</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../template/adminlte/dist/css/adminlte.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

<!-- Navbar -->
<nav class="app-header navbar navbar-expand bg-body">
  <div class="container-fluid">
    <ul class="navbar-nav ms-auto">
      <li class="nav-item">
        <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Staff)</span>
      </li>
      <li class="nav-item">
        <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </li>
    </ul>
  </div>
</nav>

<?php $active_page = 'barangMasuk'; include '../include/sidebar_dynamic.php'; ?>

<!-- Main Content -->
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <h3 class="mb-3">Barang Masuk</h3>
    </div>
  </div>

  <div class="app-content container-fluid">
    <!-- Form Tambah Barang Masuk -->
    <?php if (!empty($form_alert)): ?>
      <?= $form_alert ?>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="row g-2 mb-3">
        <div class="col-md-2">
          <label>Kode Barang</label>
          <input type="text" name="kode_barang" id="kode_barang" list="kodeBarangList" class="form-control" placeholder="Masukkan kode..." autocomplete="off"
                 value="<?= isset($_POST['kode_barang']) ? htmlspecialchars($_POST['kode_barang']) : '' ?>">
          <datalist id="kodeBarangList">
            <?php foreach ($barang_list as $b): 
              if (empty($b['kode_barang'])) continue;
            ?>
              <option value="<?= htmlspecialchars($b['kode_barang']) ?>"><?= htmlspecialchars($b['nama_barang']) ?></option>
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="col-md-3">
          <label>Nama Barang</label>
          <input type="text" id="nama_barang_display" class="form-control" placeholder="Nama otomatis" readonly>
          <input type="hidden" name="barang_id" id="barang_id_hidden">
        </div>
        <div class="col-md-1">
          <label>Jumlah</label>
          <input type="number" name="jumlah" class="form-control" placeholder="Jumlah" required
                 value="<?= isset($_POST['jumlah']) ? htmlspecialchars($_POST['jumlah']) : '' ?>">
        </div>
        <div class="col-md-2">
          <label>Supplier</label>
          <select name="supplier_id" class="form-control" required>
            <option value="">-- Pilih Supplier --</option>
            <?php 
            mysqli_data_seek($supplier, 0);
            while($s = mysqli_fetch_assoc($supplier)) {
              $selected = (isset($_POST['supplier_id']) && $_POST['supplier_id'] == $s['supplier_id']) ? 'selected' : '';
              echo "<option value='".$s['supplier_id']."' $selected>".$s['nama_supplier']."</option>";
            } ?>
          </select>
        </div>
        <div class="col-md-2">
          <label>Status</label>
          <select name="status_id" class="form-control">
            <option value="">-- Pilih Status --</option>
            <?php 
            $status = mysqli_query($conn, "SELECT * FROM status_barang ORDER BY nama_status ASC");
            while($st = mysqli_fetch_assoc($status)) {
              $selected = (isset($_POST['status_id']) && $_POST['status_id'] == $st['status_id']) ? 'selected' : '';
              echo "<option value='".$st['status_id']."' $selected>".$st['nama_status']."</option>";
            } ?>
          </select>
        </div>
        <div class="col-md-2">
          <label>Harga Per Unit</label>
          <input type="number" name="harga" class="form-control" placeholder="Harga per unit"
                 value="<?= isset($_POST['harga']) ? htmlspecialchars($_POST['harga']) : '' ?>">
        </div>
        <div class="col-md-2">
          <label>Tgl Kadaluarsa</label>
          <input type="date" name="tgl_kadaluarsa" class="form-control"
                 value="<?= isset($_POST['tgl_kadaluarsa']) ? htmlspecialchars($_POST['tgl_kadaluarsa']) : '' ?>">
        </div>
        <div class="col-md-1">
          <label>&nbsp;</label>
          <button type="submit" name="tambah" class="btn btn-primary w-100">Tambah</button>
        </div>
      </div>
    </form>

    <!-- Filter -->
    <div class="card mb-3">
      <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter</h5>
      </div>
      <div class="card-body">
        <form method="GET" class="row g-2">
          <div class="col-md-3">
            <label>Cari Kode/Nama Barang/Supplier</label>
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
          <div class="col-md-1">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button>
          </div>
          <div class="col-md-1">
            <label>&nbsp;</label>
            <a href="barangMasukStaff.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- Tabel Barang Masuk -->
    <table class="table table-bordered mt-3">
      <thead class="table-secondary">
        <tr>
          <th>No</th>
          <th>Kode Barang</th>
          <th>Barang</th>
          <th>Jumlah</th>
          <th>Supplier</th>
          <th>Tanggal Masuk</th>
          <th>User</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $no = 1;
        if(mysqli_num_rows($result) > 0) {
            while($row = mysqli_fetch_assoc($result)) {
                echo "<tr>
                    <td>".$no."</td>
                    <td>".$row['kode_barang']."</td>
                    <td>".$row['nama_barang']."</td>
                    <td>".$row['jumlah']."</td>
                    <td>".$row['nama_supplier']."</td>
                    <td>".date('d-m-Y', strtotime($row['tgl_masuk']))."</td>
                    <td>".$row['username']."</td>
                  </tr>";
                $no++;
            }
        } else {
            echo "<tr><td colspan='7' class='text-center'>Belum ada data barang masuk</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</main>

<footer class="app-footer text-center">
  <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
</footer>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../template/adminlte/dist/js/adminlte.js"></script>
<script>
const barangList = <?php echo json_encode($barang_list, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const barangIndex = {};
barangList.forEach(item => {
    if (!item || !item.kode_barang) return;
    barangIndex[item.kode_barang] = {
        id: item.barang_id,
        nama: item.nama_barang
    };
});

const kodeInput = document.getElementById('kode_barang');
const namaInput = document.getElementById('nama_barang_display');
const hiddenBarangId = document.getElementById('barang_id_hidden');

function syncBarangByKode() {
    if (!kodeInput) return;
    const kode = kodeInput.value.trim();
    const data = barangIndex[kode];
    if (data) {
        namaInput.value = data.nama;
        hiddenBarangId.value = data.id;
    } else {
        namaInput.value = '';
        hiddenBarangId.value = '';
    }
}

if (kodeInput) {
    kodeInput.addEventListener('input', syncBarangByKode);
    kodeInput.addEventListener('blur', syncBarangByKode);
}
</script>
</body>
</html>

