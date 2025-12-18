<?php
session_start();
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

$msg = "";

// Ambil data untuk select dropdown dan kode barang
$barang_list = [];
$barang_query = mysqli_query($conn, "SELECT barang_id, kode_barang, nama_barang FROM barang ORDER BY kode_barang ASC");
while ($row = mysqli_fetch_assoc($barang_query)) {
    $barang_list[] = $row;
}

// Proses tambah retur
if (isset($_POST['tambah'])) {
    $barang_id     = intval($_POST['barang_id']);
    $jumlah        = intval($_POST['jumlah']);
    $tgl_retur     = $_POST['tgl_retur'];
    $keterangan    = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $status_retur  = 'pending'; // default status
    $user_id       = $_SESSION['user_id'];

    // Generate kode retur
    $kode_retur = 'RET-' . date('Ymd') . '-' . str_pad($barang_id, 4, '0', STR_PAD_LEFT);
    
    // Insert ke tabel retur
    $insert = mysqli_query($conn, "INSERT INTO retur (barang_id, jumlah, tanggal_retur, keterangan, status_retur, user_id, kode_retur)
                                   VALUES ($barang_id, $jumlah, '$tgl_retur', '$keterangan', '$status_retur', $user_id, '$kode_retur')");

    if ($insert) {
        // Sync stok otomatis dari semua transaksi
        syncStokOtomatis($conn, $barang_id);
        $msg = "<div class='alert alert-success'>Retur barang berhasil ditambahkan!</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Gagal menambahkan retur: " . mysqli_error($conn) . "</div>";
    }
}

// Hapus retur
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $q = mysqli_query($conn, "SELECT * FROM retur WHERE retur_id=$id");
    $r = mysqli_fetch_assoc($q);
    if ($r) {
        $barang_id_retur = $r['barang_id'];
        mysqli_query($conn, "DELETE FROM retur WHERE retur_id=$id");
        // Sync stok otomatis dari semua transaksi
        syncStokOtomatis($conn, $barang_id_retur);
        $msg = "Data retur dihapus & stok terupdate!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Retur Barang</title>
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
  <!-- End Navbar -->

<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>
<!-- End Sidebar -->

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Retur Barang</h3>
        <?php if ($msg) echo "<div class='alert alert-info'>$msg</div>"; ?>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Form tambah retur -->
        <form method="POST" class="mb-3">
          <div class="row g-2">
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
              <label>Tanggal Retur</label>
              <input type="date" name="tgl_retur" class="form-control" required
                     value="<?= isset($_POST['tgl_retur']) ? htmlspecialchars($_POST['tgl_retur']) : '' ?>">
            </div>
            <div class="col-md-2">
              <label>Keterangan</label>
              <input type="text" name="keterangan" class="form-control" placeholder="Keterangan"
                     value="<?= isset($_POST['keterangan']) ? htmlspecialchars($_POST['keterangan']) : '' ?>">
            </div>
            <div class="col-md-1">
              <label>&nbsp;</label>
              <button type="submit" name="tambah" class="btn btn-primary w-100">Tambah</button>
            </div>
          </div>
        </form>

        <!-- Tabel retur -->
        <table class="table table-bordered mt-3">
          <thead class="table-secondary">
            <tr>
              <th>No</th>
              <th>Kode Retur</th>
              <th>Kode Barang</th>
              <th>Barang</th>
              <th>Supplier</th>
              <th>Jumlah</th>
              <th>Tanggal Retur</th>
              <th>Keterangan</th>
              <th>Status</th>
              <th>User</th>
              <th>Aksi</th>
            </tr>
          </thead>
<tbody>
<?php
$q = mysqli_query($conn, "
  SELECT r.*, b.kode_barang, b.nama_barang, sup.nama_supplier, u.username
  FROM retur r
  JOIN barang b ON r.barang_id=b.barang_id
  LEFT JOIN (
      SELECT bm1.barang_id, bm1.supplier_id
      FROM barang_masuk bm1
      INNER JOIN (
          SELECT barang_id, MAX(masuk_id) as max_id
          FROM barang_masuk
          GROUP BY barang_id
      ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
  ) bm_latest ON b.barang_id = bm_latest.barang_id
  LEFT JOIN supplier sup ON bm_latest.supplier_id = sup.supplier_id
  JOIN users u ON r.user_id=u.user_id
  ORDER BY r.retur_id DESC
");
$no = 1;
if (mysqli_num_rows($q) > 0) {
    while ($row = mysqli_fetch_assoc($q)) {
        echo "<tr>
          <td>".$no."</td>
          <td>".($row['kode_retur'] ?? '-')."</td>
          <td>".$row['kode_barang']."</td>
          <td>".$row['nama_barang']."</td>
          <td>".$row['nama_supplier']."</td>
          <td>".$row['jumlah']."</td>
          <td>".$row['tanggal_retur']."</td>
          <td>".$row['keterangan']."</td>
          <td>".$row['status_retur']."</td>
          <td>".$row['username']."</td>
          <td>
            <a href='editRetur.php?id=".$row['retur_id']."' class='btn btn-warning btn-sm'>Edit</a>
            <a href='?hapus=".$row['retur_id']."' class='btn btn-danger btn-sm'
              onclick=\"return confirm('Hapus retur ini?')\">Hapus</a>
          </td>
        </tr>";
        $no++;
    }
} else {
    echo "<tr><td colspan='11' class='text-center'>Belum ada data retur</td></tr>";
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
