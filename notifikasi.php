<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'pemilik') {
    header("Location: login.php");
    exit;
}
include "config.php";

$msg = "";

// Tampilkan pesan setelah redirect
if (isset($_SESSION['update_msg'])) {
    $msg = $_SESSION['update_msg'];
    unset($_SESSION['update_msg']);
}

// Proses update tindakan owner
if (isset($_POST['update_tindakan'])) {
    // Validasi input
    if (!isset($_POST['log_id']) || empty($_POST['log_id'])) {
        $msg = "<div class='alert alert-danger'>Log ID tidak ditemukan!</div>";
    } elseif (!isset($_POST['tindakan']) || empty($_POST['tindakan'])) {
        $msg = "<div class='alert alert-danger'>Tindakan harus dipilih!</div>";
    } else {
        $log_id = intval($_POST['log_id']);
        $tindakan = mysqli_real_escape_string($conn, $_POST['tindakan']);
        $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($conn, $_POST['catatan']) : '';
        $reminder_date = isset($_POST['reminder_date']) && $_POST['reminder_date'] != '' ? mysqli_real_escape_string($conn, $_POST['reminder_date']) : NULL;

        // Update log tindakan
        $reminder_sql = $reminder_date ? "'$reminder_date'" : "NULL";
        $update_query = "UPDATE logtindakanowner 
                        SET tindakan = '$tindakan', 
                            catatan = '$catatan', 
                            reminder_date = $reminder_sql
                        WHERE log_id = $log_id";
        
        if (mysqli_query($conn, $update_query)) {
            $success_msg = "Tindakan berhasil diupdate!";
            if ($reminder_date) {
                $success_msg .= " Reminder diatur untuk tanggal ".date('d-m-Y', strtotime($reminder_date)).".";
            }
            $_SESSION['update_msg'] = "<div class='alert alert-success'>".$success_msg."</div>";
            // Redirect untuk refresh data
            header("Location: notifikasi.php");
            exit;
        } else {
            $msg = "<div class='alert alert-danger'>Gagal mengupdate tindakan: ".mysqli_error($conn)."</div>";
        }
    }
}

// Proses tindakan owner
if (isset($_POST['submit_tindakan'])) {
    // Validasi input
    if (!isset($_POST['barang_id']) || empty($_POST['barang_id'])) {
        $msg = "<div class='alert alert-danger'>Barang ID tidak ditemukan!</div>";
    } elseif (!isset($_POST['jenis_peringatan']) || empty($_POST['jenis_peringatan'])) {
        $msg = "<div class='alert alert-danger'>Jenis peringatan harus dipilih!</div>";
    } elseif (!isset($_POST['tindakan']) || empty($_POST['tindakan'])) {
        $msg = "<div class='alert alert-danger'>Tindakan harus dipilih!</div>";
    } else {
        $barang_id = intval($_POST['barang_id']);
        $jenis_peringatan = mysqli_real_escape_string($conn, $_POST['jenis_peringatan']);
        $tindakan = mysqli_real_escape_string($conn, $_POST['tindakan']);
        $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($conn, $_POST['catatan']) : '';
        $reminder_date = isset($_POST['reminder_date']) && $_POST['reminder_date'] != '' ? mysqli_real_escape_string($conn, $_POST['reminder_date']) : NULL;
        $user_id = $_SESSION['user_id'];

        // Validasi bahwa barang_id ada di database
        $cek_barang = mysqli_query($conn, "SELECT barang_id FROM barang WHERE barang_id = $barang_id");
        if (mysqli_num_rows($cek_barang) == 0) {
            $msg = "<div class='alert alert-danger'>Barang tidak ditemukan di database!</div>";
        } else {
            // Jika tindakan adalah retur untuk barang kadaluarsa
            if ($jenis_peringatan == 'Kadaluarsa' && $tindakan == 'Retur') {
                // Ambil stok barang
                $barang = mysqli_query($conn, "SELECT stok FROM barang WHERE barang_id=$barang_id");
                $b = mysqli_fetch_assoc($barang);
                
                if ($b && $b['stok'] > 0) {
                    // Buat retur otomatis
                    $kode_retur = 'RET-' . date('Ymd') . '-' . $barang_id;
                    $tgl_retur = date('Y-m-d');
                    mysqli_query($conn, "INSERT INTO retur (barang_id, jumlah, tanggal_retur, keterangan, status_retur, user_id, kode_retur) 
                                        VALUES ($barang_id, ".$b['stok'].", '$tgl_retur', 'Retur otomatis - Barang kadaluarsa', 'pending', $user_id, '$kode_retur')");
                    // Sync stok otomatis dari semua transaksi
                    syncStokOtomatis($conn, $barang_id);
                }
            }

            // Simpan log tindakan dengan reminder
            $reminder_sql = $reminder_date ? "'$reminder_date'" : "NULL";
            $insert_query = "INSERT INTO logtindakanowner (barang_id, user_id, jenis_peringatan, tindakan, catatan, reminder_date) 
                            VALUES ($barang_id, $user_id, '$jenis_peringatan', '$tindakan', '$catatan', $reminder_sql)";
            
            if (mysqli_query($conn, $insert_query)) {
                $msg = "<div class='alert alert-success'>Tindakan berhasil disimpan!".($reminder_date ? " Reminder diatur untuk tanggal ".date('d-m-Y', strtotime($reminder_date))."." : "")."</div>";
            } else {
                $msg = "<div class='alert alert-danger'>Gagal menyimpan tindakan: ".mysqli_error($conn)."</div>";
            }
        }
    }
}

// Ambil history tindakan untuk menandai barang yang sudah ada tindakan
$historyTindakan = mysqli_query($conn, "
    SELECT l.*, b.kode_barang, b.nama_barang, b.barang_id
    FROM logtindakanowner l
    JOIN barang b ON l.barang_id = b.barang_id
    ORDER BY l.created_at DESC
");
$barangSudahTindakan = [];
while ($ht = mysqli_fetch_assoc($historyTindakan)) {
    if (!isset($barangSudahTindakan[$ht['barang_id']])) {
        $barangSudahTindakan[$ht['barang_id']] = $ht;
    }
}

// Ambil barang slow-moving (tidak terjual >= 30 hari dari tgl_masuk)
// Barang yang masuk >= 30 hari yang lalu dan belum terjual
// EXCLUDE barang yang sudah ada tindakan
$barangSudahTindakanIds = !empty($barangSudahTindakan) ? implode(',', array_keys($barangSudahTindakan)) : '0';
$slowMoving = mysqli_query($conn, "
    SELECT b.*, 
           DATEDIFF(CURDATE(), MAX(bm.tgl_masuk)) as hari_tidak_terjual
    FROM barang b
    LEFT JOIN barang_masuk bm ON b.barang_id = bm.barang_id
    WHERE b.stok > 0
    AND b.barang_id NOT IN ($barangSudahTindakanIds)
    GROUP BY b.barang_id
    HAVING hari_tidak_terjual >= 30
    ORDER BY hari_tidak_terjual DESC
");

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

// Ambil barang mendekati kadaluarsa (<= 30 hari) dari barang_masuk terbaru
// EXCLUDE barang yang sudah ada tindakan
$barangSudahTindakanIds = !empty($barangSudahTindakan) ? implode(',', array_keys($barangSudahTindakan)) : '0';
if ($hasTglKadaluarsa) {
    $nearExpiry = mysqli_query($conn, "
        SELECT b.*, bm_latest.tgl_kadaluarsa, DATEDIFF(bm_latest.tgl_kadaluarsa, CURDATE()) as hari_menuju_kadaluarsa
        FROM barang b
        LEFT JOIN (
            SELECT bm1.barang_id, bm1.tgl_kadaluarsa
            FROM barang_masuk bm1
            INNER JOIN (
                SELECT barang_id, MAX(masuk_id) as max_id
                FROM barang_masuk
                GROUP BY barang_id
            ) bm2 ON bm1.barang_id = bm2.barang_id AND bm1.masuk_id = bm2.max_id
        ) bm_latest ON b.barang_id = bm_latest.barang_id
        WHERE bm_latest.tgl_kadaluarsa IS NOT NULL 
        AND bm_latest.tgl_kadaluarsa >= CURDATE()
        AND DATEDIFF(bm_latest.tgl_kadaluarsa, CURDATE()) <= 30
        AND b.stok > 0
        AND b.barang_id NOT IN ($barangSudahTindakanIds)
        ORDER BY bm_latest.tgl_kadaluarsa ASC
    ");
} else {
    $nearExpiry = mysqli_query($conn, "SELECT b.*, NULL as tgl_kadaluarsa, 0 as hari_menuju_kadaluarsa FROM barang b WHERE 1=0");
}

// Ambil barang sudah kadaluarsa dari barang_masuk terbaru
// EXCLUDE barang yang sudah ada tindakan
if ($hasTglKadaluarsa) {
    $expired = mysqli_query($conn, "
        SELECT b.*, bm_latest.tgl_kadaluarsa, DATEDIFF(CURDATE(), bm_latest.tgl_kadaluarsa) as hari_kadaluarsa
        FROM barang b
        LEFT JOIN (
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
        AND b.barang_id NOT IN ($barangSudahTindakanIds)
        ORDER BY bm_latest.tgl_kadaluarsa ASC
    ");
} else {
    $expired = mysqli_query($conn, "SELECT b.*, NULL as tgl_kadaluarsa, 0 as hari_kadaluarsa FROM barang b WHERE 1=0");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Notifikasi - Owner</title>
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

<?php $active_page = 'notifikasi'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Notifikasi & Tindakan</h3>
        <?php echo $msg; ?>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Barang Kadaluarsa -->
        <div class="card mb-4">
          <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Barang Kadaluarsa</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Stok</th>
                  <th>Tanggal Kadaluarsa</th>
                  <th>Hari Kadaluarsa</th>
                  <th>Tindakan</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($expired) > 0) {
                    while ($row = mysqli_fetch_assoc($expired)) {
                        echo "<tr>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td>".$row['stok']."</td>
                          <td>".date('d-m-Y', strtotime($row['tgl_kadaluarsa']))."</td>
                          <td><span class='badge bg-danger'>".$row['hari_kadaluarsa']." hari</span></td>
                          <td>
                            <button class='btn btn-sm btn-warning' data-bs-toggle='modal' data-bs-target='#modalTindakan".$row['barang_id']."'>Tindakan</button>
                          </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' class='text-center'>Tidak ada barang kadaluarsa</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Barang Mendekati Kadaluarsa -->
        <div class="card mb-4">
          <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-exclamation-circle"></i> Barang Mendekati Kadaluarsa (≤30 hari)</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Stok</th>
                  <th>Tanggal Kadaluarsa</th>
                  <th>Hari Tersisa</th>
                  <th>Tindakan</th>
                </tr>
              </thead>
              <tbody>
                <?php
                mysqli_data_seek($nearExpiry, 0);
                if (mysqli_num_rows($nearExpiry) > 0) {
                    while ($row = mysqli_fetch_assoc($nearExpiry)) {
                        echo "<tr>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td>".$row['stok']."</td>
                          <td>".date('d-m-Y', strtotime($row['tgl_kadaluarsa']))."</td>
                          <td><span class='badge bg-warning'>".$row['hari_menuju_kadaluarsa']." hari</span></td>
                          <td>
                            <button class='btn btn-sm btn-warning' data-bs-toggle='modal' data-bs-target='#modalTindakan".$row['barang_id']."'>Tindakan</button>
                          </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' class='text-center'>Tidak ada barang mendekati kadaluarsa</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Barang Slow-Moving -->
        <div class="card mb-4">
          <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Barang Slow-Moving (≥30 hari tidak terjual)</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Stok</th>
                  <th>Hari Tidak Terjual</th>
                  <th>Tindakan</th>
                </tr>
              </thead>
              <tbody>
                <?php
                mysqli_data_seek($slowMoving, 0);
                if (mysqli_num_rows($slowMoving) > 0) {
                    while ($row = mysqli_fetch_assoc($slowMoving)) {
                        echo "<tr>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td>".$row['stok']."</td>
                          <td><span class='badge bg-info'>".$row['hari_tidak_terjual']." hari</span></td>
                          <td>
                            <button class='btn btn-sm btn-warning' data-bs-toggle='modal' data-bs-target='#modalTindakan".$row['barang_id']."'>Tindakan</button>
                          </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' class='text-center'>Tidak ada barang slow-moving</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- History Tindakan -->
        <div class="card mb-4">
          <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> History Tindakan</h5>
          </div>
          <div class="card-body">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Kode Barang</th>
                  <th>Barang</th>
                  <th>Jenis Peringatan</th>
                  <th>Tindakan</th>
                  <th>Catatan</th>
                  <th>Reminder Date</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php
                mysqli_data_seek($historyTindakan, 0);
                if (mysqli_num_rows($historyTindakan) > 0) {
                    while ($row = mysqli_fetch_assoc($historyTindakan)) {
                        $jenis_badge = $row['jenis_peringatan'] == 'Kadaluarsa' ? 'bg-danger' : 'bg-info';
                        $reminder = $row['reminder_date'] ? date('d-m-Y', strtotime($row['reminder_date'])) : '-';
                        echo "<tr>
                          <td>".date('d-m-Y H:i', strtotime($row['created_at']))."</td>
                          <td><strong>".$row['kode_barang']."</strong></td>
                          <td>".$row['nama_barang']."</td>
                          <td><span class='badge $jenis_badge'>".$row['jenis_peringatan']."</span></td>
                          <td>".$row['tindakan']."</td>
                          <td>".($row['catatan'] ?? '-')."</td>
                          <td>".$reminder."</td>
                          <td>
                            <button class='btn btn-sm btn-warning' data-bs-toggle='modal' data-bs-target='#modalEditTindakan".$row['log_id']."'>Edit</button>
                          </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='text-center'>Belum ada history tindakan</td></tr>";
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
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>

</div>

<!-- Modal Edit Tindakan -->
<?php
// Ambil history tindakan untuk modal edit
mysqli_data_seek($historyTindakan, 0);
while ($ht = mysqli_fetch_assoc($historyTindakan)) {
    echo "<div class='modal fade' id='modalEditTindakan".$ht['log_id']."' tabindex='-1'>
      <div class='modal-dialog'>
        <div class='modal-content'>
          <div class='modal-header'>
            <h5 class='modal-title'>Edit Tindakan untuk ".$ht['nama_barang']."</h5>
            <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
          </div>
          <form method='POST'>
            <div class='modal-body'>
              <input type='hidden' name='log_id' value='".$ht['log_id']."'>
              <div class='mb-3'>
                <label>Tindakan</label>
                <select name='tindakan' class='form-control' required>
                  <option value=''>-- Pilih Tindakan --</option>
                  <option value='Retur' ".($ht['tindakan'] == 'Retur' ? 'selected' : '').">Retur ke Supplier</option>
                  <option value='Stop_Pembelian' ".($ht['tindakan'] == 'Stop_Pembelian' ? 'selected' : '').">Hentikan Pembelian Stok</option>
                  <option value='Diskon' ".($ht['tindakan'] == 'Diskon' ? 'selected' : '').">Beri Diskon</option>
                  <option value='Lainnya' ".($ht['tindakan'] == 'Lainnya' ? 'selected' : '').">Lainnya</option>
                </select>
              </div>
              <div class='mb-3'>
                <label>Catatan</label>
                <textarea name='catatan' class='form-control' rows='3'>".($ht['catatan'] ?? '')."</textarea>
              </div>
              <div class='mb-3'>
                <label>Reminder Date (Opsional)</label>
                <input type='date' name='reminder_date' class='form-control' value='".($ht['reminder_date'] ?? '')."'>
              </div>
            </div>
            <div class='modal-footer'>
              <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
              <button type='submit' name='update_tindakan' class='btn btn-primary'>Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>";
}
?>

<!-- Modal Tindakan untuk Barang Kadaluarsa -->
<?php
$modalExists = [];
mysqli_data_seek($expired, 0);
while ($row = mysqli_fetch_assoc($expired)) {
    $modalExists[$row['barang_id']] = true;
    echo "<div class='modal fade' id='modalTindakan".$row['barang_id']."' tabindex='-1'>
      <div class='modal-dialog'>
        <div class='modal-content'>
          <div class='modal-header'>
            <h5 class='modal-title'>Tindakan untuk ".$row['nama_barang']."</h5>
            <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
          </div>
          <form method='POST'>
            <div class='modal-body'>
              <input type='hidden' name='barang_id' value='".$row['barang_id']."'>
              <div class='mb-3'>
                <label>Jenis Peringatan</label>
                <select name='jenis_peringatan' class='form-control' required>
                  <option value='Kadaluarsa' selected>Kadaluarsa</option>
                  <option value='Slow_Moving'>Slow Moving</option>
                </select>
              </div>
              <div class='mb-3'>
                <label>Tindakan</label>
                <select name='tindakan' id='tindakan".$row['barang_id']."' class='form-control' required>
                  <option value=''>-- Pilih Tindakan --</option>
                  <option value='Retur'>Retur ke Supplier</option>
                  <option value='Stop_Pembelian'>Hentikan Pembelian Stok</option>
                  <option value='Diskon'>Beri Diskon</option>
                  <option value='Lainnya'>Lainnya</option>
                </select>
              </div>
              <div class='mb-3'>
                <label>Catatan</label>
                <textarea name='catatan' class='form-control' rows='3'></textarea>
              </div>
              <div class='mb-3'>
                <label>Reminder Date (Opsional)</label>
                <input type='date' name='reminder_date' class='form-control'>
                <small class='text-muted'>Atur tanggal untuk mengingatkan tindakan ini</small>
              </div>
            </div>
            <div class='modal-footer'>
              <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
              <button type='submit' name='submit_tindakan' class='btn btn-primary'>Simpan Tindakan</button>
            </div>
          </form>
        </div>
      </div>
    </div>";
}
?>

<!-- Modal Tindakan untuk Barang Mendekati Kadaluarsa -->
<?php
mysqli_data_seek($nearExpiry, 0);
while ($row = mysqli_fetch_assoc($nearExpiry)) {
    if (!isset($modalExists[$row['barang_id']])) {
        $modalExists[$row['barang_id']] = true;
        echo "<div class='modal fade' id='modalTindakan".$row['barang_id']."' tabindex='-1'>
          <div class='modal-dialog'>
            <div class='modal-content'>
              <div class='modal-header'>
                <h5 class='modal-title'>Tindakan untuk ".$row['nama_barang']."</h5>
                <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
              </div>
              <form method='POST'>
                <div class='modal-body'>
                  <input type='hidden' name='barang_id' value='".$row['barang_id']."'>
                  <div class='mb-3'>
                    <label>Jenis Peringatan</label>
                    <select name='jenis_peringatan' class='form-control' required>
                      <option value='Kadaluarsa' selected>Kadaluarsa</option>
                      <option value='Slow_Moving'>Slow Moving</option>
                    </select>
                  </div>
                  <div class='mb-3'>
                    <label>Tindakan</label>
                    <select name='tindakan' id='tindakan".$row['barang_id']."' class='form-control' required>
                      <option value=''>-- Pilih Tindakan --</option>
                      <option value='Retur'>Retur ke Supplier</option>
                      <option value='Stop_Pembelian'>Hentikan Pembelian Stok</option>
                      <option value='Diskon'>Beri Diskon</option>
                      <option value='Lainnya'>Lainnya</option>
                    </select>
                  </div>
                  <div class='mb-3'>
                    <label>Catatan</label>
                    <textarea name='catatan' class='form-control' rows='3'></textarea>
                  </div>
                  <div class='mb-3'>
                    <label>Reminder Date (Opsional)</label>
                    <input type='date' name='reminder_date' class='form-control'>
                    <small class='text-muted'>Atur tanggal untuk mengingatkan tindakan ini</small>
                  </div>
                </div>
                <div class='modal-footer'>
                  <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
                  <button type='submit' name='submit_tindakan' class='btn btn-primary'>Simpan Tindakan</button>
                </div>
              </form>
            </div>
          </div>
        </div>";
    }
}
?>

<!-- Modal Tindakan untuk Barang Slow-Moving -->
<?php
mysqli_data_seek($slowMoving, 0);
while ($row = mysqli_fetch_assoc($slowMoving)) {
    if (!isset($modalExists[$row['barang_id']])) {
        $modalExists[$row['barang_id']] = true;
        echo "<div class='modal fade' id='modalTindakan".$row['barang_id']."' tabindex='-1'>
          <div class='modal-dialog'>
            <div class='modal-content'>
              <div class='modal-header'>
                <h5 class='modal-title'>Tindakan untuk ".$row['nama_barang']."</h5>
                <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
              </div>
              <form method='POST'>
                <div class='modal-body'>
                  <input type='hidden' name='barang_id' value='".$row['barang_id']."'>
                  <div class='mb-3'>
                    <label>Jenis Peringatan</label>
                    <select name='jenis_peringatan' class='form-control' required>
                      <option value='Kadaluarsa'>Kadaluarsa</option>
                      <option value='Slow_Moving' selected>Slow Moving</option>
                    </select>
                  </div>
                  <div class='mb-3'>
                    <label>Tindakan</label>
                    <select name='tindakan' id='tindakan".$row['barang_id']."' class='form-control' required>
                      <option value=''>-- Pilih Tindakan --</option>
                      <option value='Retur'>Retur ke Supplier</option>
                      <option value='Stop_Pembelian'>Hentikan Pembelian Stok</option>
                      <option value='Diskon'>Beri Diskon</option>
                      <option value='Lainnya'>Lainnya</option>
                    </select>
                  </div>
                  <div class='mb-3'>
                    <label>Catatan</label>
                    <textarea name='catatan' class='form-control' rows='3'></textarea>
                  </div>
                  <div class='mb-3'>
                    <label>Reminder Date (Opsional)</label>
                    <input type='date' name='reminder_date' class='form-control'>
                    <small class='text-muted'>Atur tanggal untuk mengingatkan tindakan ini</small>
                  </div>
                </div>
                <div class='modal-footer'>
                  <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
                  <button type='submit' name='submit_tindakan' class='btn btn-primary'>Simpan Tindakan</button>
                </div>
              </form>
            </div>
          </div>
        </div>";
    }
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
</body>
</html>

