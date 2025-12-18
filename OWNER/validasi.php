<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'pemilik') {
    header("Location: ../login.php");
    exit;
}
include "../config.php";

$msg = "";

// Cek apakah kolom status_validasi ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
$has_status_col = mysqli_num_rows($check_col) > 0;

// Proses validasi stok opname (single)
if (isset($_POST['validasi']) && isset($_POST['opname_id'])) {
    $opname_id = intval($_POST['opname_id']);
    $status = mysqli_real_escape_string($conn, $_POST['validasi']); // Ambil dari value tombol submit
    $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($conn, $_POST['catatan']) : '';
    $user_id = $_SESSION['user_id'];
    
    if ($has_status_col) {
        // Update status validasi dengan catatan
        $catatan_sql = $catatan ? "'$catatan'" : "NULL";
        $update_query = "UPDATE stok_opname SET status_validasi='$status', catatan=$catatan_sql, tanggal_validasi=NOW(), user_validasi=$user_id WHERE opname_id=$opname_id";
        $update_result = mysqli_query($conn, $update_query);
        
        if (!$update_result) {
            $msg = "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
        }
    } else {
        // Jika kolom belum ada, hanya update stok saja (backward compatibility)
        $msg = "<div class='alert alert-warning'>Kolom status_validasi belum ada. Silakan jalankan script SQL terlebih dahulu.</div>";
    }
    
    // Ambil data opname untuk sync stok
    $opname = mysqli_query($conn, "SELECT * FROM stok_opname WHERE opname_id=$opname_id");
    $op = mysqli_fetch_assoc($opname);
    
    if ($op) {
        if ($status == 'disetujui') {
            // Sync stok otomatis dari semua transaksi (termasuk opname yang sudah disetujui)
            syncStokOtomatis($conn, $op['barang_id']);
            
            // Set notifikasi untuk staff
            $staff_user_id = $op['user_id'];
            $_SESSION['opname_approved_'.$staff_user_id] = true;
            $_SESSION['opname_approved_id_'.$staff_user_id] = $opname_id;
            
            $msg = "<div class='alert alert-success'>Stok opname disetujui dan stok telah diupdate!</div>";
        } else {
            // Jika ditolak, sync stok (opname tidak akan dihitung karena status bukan 'disetujui')
            syncStokOtomatis($conn, $op['barang_id']);
            $msg = "<div class='alert alert-warning'>Stok opname ditolak dan stok terupdate!</div>";
        }
    }
}

// Proses bulk approval
if (isset($_POST['bulk_approve']) && isset($_POST['selected_ids'])) {
    if (!$has_status_col) {
        $msg = "<div class='alert alert-danger'>Kolom status_validasi belum ada. Silakan jalankan script SQL terlebih dahulu.</div>";
    } else {
        $selected_ids = $_POST['selected_ids'];
        $catatan_bulk = isset($_POST['catatan_bulk']) ? mysqli_real_escape_string($conn, $_POST['catatan_bulk']) : '';
        $user_id = $_SESSION['user_id'];
        $count = 0;
        
        foreach ($selected_ids as $opname_id) {
            $id = intval($opname_id);
            $catatan_sql = $catatan_bulk ? "'$catatan_bulk'" : "NULL";
            $update_query = "UPDATE stok_opname SET status_validasi='disetujui', catatan=$catatan_sql, tanggal_validasi=NOW(), user_validasi=$user_id WHERE opname_id=$id";
            $update_result = mysqli_query($conn, $update_query);
            
            if (!$update_result) {
                $msg = "<div class='alert alert-danger'>Error saat update opname_id $id: " . mysqli_error($conn) . "</div>";
                continue;
            }
        
        // Ambil data opname untuk sync stok
        $opname = mysqli_query($conn, "SELECT * FROM stok_opname WHERE opname_id=$id");
        $op = mysqli_fetch_assoc($opname);
        if ($op) {
            // Sync stok otomatis dari semua transaksi (termasuk opname yang sudah disetujui)
            syncStokOtomatis($conn, $op['barang_id']);
            
            // Set notifikasi untuk staff
            $staff_user_id = $op['user_id'];
            $_SESSION['opname_approved_'.$staff_user_id] = true;
            $_SESSION['opname_approved_id_'.$staff_user_id] = $id;
        }
            $count++;
        }
        
        $msg = "<div class='alert alert-success'>$count stok opname berhasil disetujui!</div>";
    }
}

// Filter
$where = [];
if ($has_status_col) {
    $where[] = "(so.status_validasi IS NULL OR so.status_validasi = '')"; // Hanya yang belum divalidasi
} else {
    // Jika kolom belum ada, tampilkan semua
    $msg = "<div class='alert alert-warning'>Kolom status_validasi belum ada. Silakan jalankan script SQL terlebih dahulu.</div>";
}

if (isset($_GET['cari']) && $_GET['cari'] != "") {
    $cari = mysqli_real_escape_string($conn, $_GET['cari']);
    $where[] = "(b.nama_barang LIKE '%$cari%' OR u.username LIKE '%$cari%')";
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
        $where[] = "so.selisih != 0";
    } elseif ($filter_selisih == 'tidak_ada') {
        $where[] = "so.selisih = 0";
    }
}
$where_clause = "WHERE " . implode(" AND ", $where);

// Ambil data stok opname yang belum divalidasi
if ($has_status_col) {
    $opnameList = mysqli_query($conn, "
        SELECT so.*, b.nama_barang, u.username
        FROM stok_opname so
        JOIN barang b ON so.barang_id = b.barang_id
        JOIN users u ON so.user_id = u.user_id
        $where_clause
        ORDER BY so.tanggal_opname DESC, so.opname_id DESC
    ");
} else {
    // Jika kolom belum ada, ambil semua
    $opnameList = mysqli_query($conn, "
        SELECT so.*, b.nama_barang, u.username
        FROM stok_opname so
        JOIN barang b ON so.barang_id = b.barang_id
        JOIN users u ON so.user_id = u.user_id
        ORDER BY so.tanggal_opname DESC, so.opname_id DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Validasi Stok Opname - Owner</title>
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
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?> (Pemilik)</span>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </li>
      </ul>
    </div>
  </nav>

<?php $active_page = 'validasi'; include '../include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Validasi Stok Opname</h3>
        <?php echo $msg; ?>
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
                <a href="validasi.php" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Reset</a>
              </div>
              <div class="col-md-1">
                <label>&nbsp;</label>
                <a href="historyValidasi.php" class="btn btn-info w-100"><i class="bi bi-clock-history"></i> History</a>
              </div>
            </form>
          </div>
        </div>

        <!-- Bulk Approval -->
        <div class="card mb-3">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-check-all"></i> Bulk Approval</h5>
          </div>
          <div class="card-body">
            <form method="POST" id="bulkForm">
              <div class="row g-2">
                <div class="col-md-8">
                  <label>Catatan (Opsional)</label>
                  <textarea name="catatan_bulk" class="form-control" rows="2" placeholder="Catatan untuk semua yang dipilih..."></textarea>
                </div>
                <div class="col-md-4">
                  <label>&nbsp;</label>
                  <button type="submit" name="bulk_approve" class="btn btn-success w-100" onclick="return confirm('Yakin setujui semua yang dipilih?')">
                    <i class="bi bi-check-all"></i> Setujui yang Dipilih
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <form method="POST" id="mainForm">
        <table class="table table-bordered">
          <thead class="table-secondary">
            <tr>
              <th><input type="checkbox" id="selectAll"></th>
              <th>No</th>
              <th>Barang</th>
              <th>Stok Sistem</th>
              <th>Stok Fisik</th>
              <th>Selisih</th>
              <th>Tanggal Opname</th>
              <th>Staff</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if (mysqli_num_rows($opnameList) > 0) {
                $no = 1;
                while ($row = mysqli_fetch_assoc($opnameList)) {
                    $selisih_class = $row['selisih'] > 0 ? 'text-success' : ($row['selisih'] < 0 ? 'text-danger' : '');
                    echo "<tr>
                      <td><input type='checkbox' name='selected_ids[]' value='".$row['opname_id']."' class='select-item'></td>
                      <td>".$no."</td>
                      <td>".$row['nama_barang']."</td>
                      <td>".$row['stok_sistem']."</td>
                      <td>".$row['stok_fisik']."</td>
                      <td class='$selisih_class'>".($row['selisih'] > 0 ? '+' : '').$row['selisih']."</td>
                      <td>".date('d-m-Y', strtotime($row['tanggal_opname']))."</td>
                      <td>".$row['username']."</td>
                      <td>
                        <button type='button' class='btn btn-sm btn-success' data-bs-toggle='modal' data-bs-target='#modalApprove".$row['opname_id']."'>Setujui</button>
                        <button type='button' class='btn btn-sm btn-danger' data-bs-toggle='modal' data-bs-target='#modalReject".$row['opname_id']."'>Tolak</button>
                      </td>
                    </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='9' class='text-center'>Tidak ada stok opname yang perlu divalidasi</td></tr>";
            }
            ?>
          </tbody>
        </table>
        </form>

        <!-- Modal Approve/Reject -->
        <?php
        mysqli_data_seek($opnameList, 0);
        if (mysqli_num_rows($opnameList) > 0) {
            while ($row = mysqli_fetch_assoc($opnameList)) {
                // Modal Approve
                echo "<div class='modal fade' id='modalApprove".$row['opname_id']."' tabindex='-1'>
                  <div class='modal-dialog'>
                    <div class='modal-content'>
                      <div class='modal-header'>
                        <h5 class='modal-title'>Setujui Stok Opname - ".$row['nama_barang']."</h5>
                        <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                      </div>
                      <form method='POST'>
                        <div class='modal-body'>
                          <input type='hidden' name='opname_id' value='".$row['opname_id']."'>
                          <div class='mb-3'>
                            <label>Catatan (Opsional)</label>
                            <textarea name='catatan' class='form-control' rows='3' placeholder='Tambahkan catatan...'></textarea>
                          </div>
                        </div>
                        <div class='modal-footer'>
                          <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
                          <button type='submit' name='validasi' value='disetujui' class='btn btn-success'>Setujui</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>";
                
                // Modal Reject
                echo "<div class='modal fade' id='modalReject".$row['opname_id']."' tabindex='-1'>
                  <div class='modal-dialog'>
                    <div class='modal-content'>
                      <div class='modal-header'>
                        <h5 class='modal-title'>Tolak Stok Opname - ".$row['nama_barang']."</h5>
                        <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                      </div>
                      <form method='POST'>
                        <div class='modal-body'>
                          <input type='hidden' name='opname_id' value='".$row['opname_id']."'>
                          <div class='alert alert-warning'>Stok akan dikembalikan ke nilai sebelumnya.</div>
                          <div class='mb-3'>
                            <label>Alasan Penolakan</label>
                            <textarea name='catatan' class='form-control' rows='3' placeholder='Alasan penolakan...' required></textarea>
                          </div>
                        </div>
                        <div class='modal-footer'>
                          <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
                          <button type='submit' name='validasi' value='ditolak' class='btn btn-danger'>Tolak</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>";
            }
        }
        ?>
      </div>
    </div>
  </main>

  <footer class="app-footer text-center">
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../template/adminlte/dist/js/adminlte.js"></script>
<script>
// Select All checkbox
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.select-item');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

// Update bulk form dengan selected IDs
document.getElementById('bulkForm').addEventListener('submit', function(e) {
    const selected = document.querySelectorAll('.select-item:checked');
    if (selected.length === 0) {
        e.preventDefault();
        alert('Pilih minimal satu item!');
        return false;
    }
    selected.forEach(cb => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_ids[]';
        input.value = cb.value;
        this.appendChild(input);
    });
});
</script>
</body>
</html>

