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
$barang_query = mysqli_query($conn, "SELECT barang_id, kode_barang, nama_barang, stok FROM barang ORDER BY kode_barang ASC");
while ($row = mysqli_fetch_assoc($barang_query)) {
    $barang_list[] = $row;
}

// Proses tambah barang keluar
if (isset($_POST['tambah'])) {
    $barang_id   = intval($_POST['barang_id']);
    $jumlah      = intval($_POST['jumlah']);
    $tgl_keluar  = $_POST['tgl_keluar'] ?: date("Y-m-d");
    $keterangan  = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $user_id     = $_SESSION['user_id'];

    // Validasi stok lebih ketat
    if ($jumlah <= 0) {
        $msg = "<div class='alert alert-danger'>Jumlah harus lebih dari 0!</div>";
    } elseif (!$barang_id) {
        $msg = "<div class='alert alert-danger'>Barang harus dipilih!</div>";
    } else {
        // Cek stok cukup (cek real-time)
        $cek_stok = mysqli_query($conn, "SELECT stok, nama_barang FROM barang WHERE barang_id=$barang_id");
        $stok_data = mysqli_fetch_assoc($cek_stok);
        
        if (!$stok_data) {
            $msg = "<div class='alert alert-danger'>Barang tidak ditemukan!</div>";
        } elseif ($stok_data['stok'] < $jumlah) {
            $msg = "<div class='alert alert-danger'>Stok tidak cukup! Stok tersedia: ".$stok_data['stok']." untuk ".$stok_data['nama_barang']."</div>";
        } elseif ($stok_data['stok'] == 0) {
            $msg = "<div class='alert alert-danger'>Stok habis! Tidak bisa melakukan transaksi keluar.</div>";
        } else {
            // Query INSERT lengkap termasuk keterangan
            $insert = mysqli_query($conn, "
                INSERT INTO barang_keluar (barang_id, jumlah, tgl_keluar, keterangan, user_id) 
                VALUES ($barang_id, $jumlah, '$tgl_keluar', '$keterangan', $user_id)
            ");

            if ($insert) {
                // Sync stok otomatis dari semua transaksi
                syncStokOtomatis($conn, $barang_id);
                $msg = "<div class='alert alert-success'>Barang keluar berhasil ditambahkan dan stok terupdate!</div>";
            } else {
                $msg = "<div class='alert alert-danger'>Gagal menambahkan barang keluar: ".mysqli_error($conn)."</div>";
            }
        }
    }
}

?>



<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Barang Keluar</title>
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

<?php $active_page = 'barangKeluar'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Barang Keluar</h3>
        <?php if (!empty($msg)) echo "<div class='alert alert-info'>$msg</div>"; ?>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Form Tambah -->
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
                  <option value="<?= htmlspecialchars($b['kode_barang']) ?>"><?= htmlspecialchars($b['nama_barang']) ?> (Stok: <?= $b['stok'] ?>)</option>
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
              <label>Tanggal Keluar</label>
              <input type="date" name="tgl_keluar" class="form-control"
                     value="<?= isset($_POST['tgl_keluar']) ? htmlspecialchars($_POST['tgl_keluar']) : date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-2">
              <label>Keterangan</label>
              <input type="text" name="keterangan" class="form-control" placeholder="Keterangan (opsional)"
                     value="<?= isset($_POST['keterangan']) ? htmlspecialchars($_POST['keterangan']) : '' ?>">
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
                <label>Cari Kode/Nama Barang/Keterangan</label>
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
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filter</button>
              </div>
              <div class="col-md-2">
                <label>&nbsp;</label>
                <a href="barangKeluar.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
              </div>
            </form>
          </div>
        </div>

         <!-- Tabel Barang Keluar -->
        <table class="table table-bordered">
          <thead class="table-secondary">
            <tr>
              <th>No</th>
              <th>Kode Barang</th>
              <th>Barang</th>
              <th>Jumlah</th>
              <th>Tanggal Keluar</th>
              <th>Keterangan</th>
              <th>User</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            // Filter pencarian dan tanggal
            $where = [];
            if (isset($_GET['cari']) && $_GET['cari'] != "") {
                $cari = mysqli_real_escape_string($conn, $_GET['cari']);
                $where[] = "(b.kode_barang LIKE '%$cari%' OR b.nama_barang LIKE '%$cari%' OR bk.keterangan LIKE '%$cari%' OR u.username LIKE '%$cari%')";
            }
            if (isset($_GET['tgl_dari']) && $_GET['tgl_dari'] != "") {
                $tgl_dari = mysqli_real_escape_string($conn, $_GET['tgl_dari']);
                $where[] = "bk.tgl_keluar >= '$tgl_dari'";
            }
            if (isset($_GET['tgl_sampai']) && $_GET['tgl_sampai'] != "") {
                $tgl_sampai = mysqli_real_escape_string($conn, $_GET['tgl_sampai']);
                $where[] = "bk.tgl_keluar <= '$tgl_sampai'";
            }
            $where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            $result = mysqli_query($conn, 
              "SELECT bk.*, b.kode_barang, b.nama_barang, u.username 
               FROM barang_keluar bk 
               JOIN barang b ON bk.barang_id=b.barang_id 
               JOIN users u ON bk.user_id=u.user_id 
               $where_clause
               ORDER BY bk.keluar_id ASC");
            $no = 1;
            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                      <td>".$no."</td>
                      <td>".$row['kode_barang']."</td>
                      <td>".$row['nama_barang']."</td>
                      <td>".$row['jumlah']."</td>
                      <td>".date('d-m-Y', strtotime($row['tgl_keluar']))."</td>
                      <td>".$row['keterangan']."</td>
                      <td>".$row['username']."</td>
                      <td>
                        <a href='editBarangKeluar.php?id=".$row['keluar_id']."' class='btn btn-warning btn-sm'><i class='bi bi-pencil'></i> Edit</a>
                        <a href='hapusBarangKeluar.php?id=".$row['keluar_id']."' class='btn btn-danger btn-sm' onclick=\"return confirm('Yakin hapus data ini? Stok akan dikembalikan.')\"><i class='bi bi-trash'></i> Hapus</a>
                        <a href='historyBarang.php?barang_id=".$row['barang_id']."' class='btn btn-info btn-sm'><i class='bi bi-clock-history'></i> History</a>
                      </td>
                    </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='8' class='text-center'>Belum ada data barang keluar</td></tr>";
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
