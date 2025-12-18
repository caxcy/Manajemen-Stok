<?php
session_start();
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}
// Validasi role harus gudang (staff)
if ($_SESSION['role'] != 'gudang') {
    header("Location: login.php");
    exit;
}
include "config.php";

$msg = "";

// Proses simpan stok opname (single)
if (isset($_POST['simpan'])) {
    $barang_id    = intval($_POST['barang_id']);
    $stok_sistem  = intval($_POST['stok_sistem']);
    $stok_fisik   = intval($_POST['stok_fisik']);
    $selisih      = $stok_fisik - $stok_sistem;
    $tanggal_opname = $_POST['tanggal_opname'];
    $user_id      = $_SESSION['user_id'];

    // Validasi
    if (!$barang_id) {
        $msg = "<div class='alert alert-danger'>Barang harus dipilih!</div>";
    } else {
        // Cek apakah kolom status_validasi ada
        $check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
        $has_col = mysqli_num_rows($check_col) > 0;
        
        // Insert dengan status_validasi NULL (pending approval owner)
        if ($has_col) {
            $insert = mysqli_query($conn, "INSERT INTO stok_opname 
                (barang_id, user_id, stok_sistem, stok_fisik, selisih, tanggal_opname, status_validasi)
                VALUES ($barang_id, $user_id, $stok_sistem, $stok_fisik, $selisih, '$tanggal_opname', NULL)");
        } else {
            $insert = mysqli_query($conn, "INSERT INTO stok_opname 
                (barang_id, user_id, stok_sistem, stok_fisik, selisih, tanggal_opname)
                VALUES ($barang_id, $user_id, $stok_sistem, $stok_fisik, $selisih, '$tanggal_opname')");
        }

        if ($insert) {
            // TIDAK update stok dulu, tunggu approval owner
            $msg = "<div class='alert alert-success'>Stok opname berhasil disimpan! Menunggu persetujuan Owner.</div>";
        } else {
            $msg = "<div class='alert alert-danger'>Gagal menyimpan stok opname: " . mysqli_error($conn)."</div>";
        }
    }
}

// Proses bulk input
if (isset($_POST['bulk_simpan'])) {
    $tanggal_opname = $_POST['tanggal_opname_bulk'];
    $user_id = $_SESSION['user_id'];
    $count = 0;
    $errors = [];
    
    if (isset($_POST['bulk_data']) && is_array($_POST['bulk_data'])) {
        foreach ($_POST['bulk_data'] as $data) {
            $parts = explode('|', $data);
            // Format: kode_barang|stok_fisik (2 bagian) atau kode_barang|stok_sistem|stok_fisik (3 bagian)
            if (count($parts) >= 2) {
                $kode_barang = trim($parts[0]);
                $stok_fisik = intval($parts[count($parts) - 1]); // Ambil bagian terakhir sebagai stok fisik
                
                // Cari barang berdasarkan kode_barang
                $barang_query = mysqli_query($conn, "SELECT barang_id, stok FROM barang WHERE kode_barang = '".mysqli_real_escape_string($conn, $kode_barang)."'");
                
                if (mysqli_num_rows($barang_query) > 0) {
                    $barang_data = mysqli_fetch_assoc($barang_query);
                    $barang_id = $barang_data['barang_id'];
                    $stok_sistem = $barang_data['stok']; // Ambil stok sistem dari database
                    $selisih = $stok_fisik - $stok_sistem;
                    
                    // Cek apakah kolom status_validasi ada
                    $check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
                    $has_col = mysqli_num_rows($check_col) > 0;
                    
                    if ($has_col) {
                        mysqli_query($conn, "INSERT INTO stok_opname 
                            (barang_id, user_id, stok_sistem, stok_fisik, selisih, tanggal_opname, status_validasi)
                            VALUES ($barang_id, $user_id, $stok_sistem, $stok_fisik, $selisih, '$tanggal_opname', NULL)");
                    } else {
                        mysqli_query($conn, "INSERT INTO stok_opname 
                            (barang_id, user_id, stok_sistem, stok_fisik, selisih, tanggal_opname)
                            VALUES ($barang_id, $user_id, $stok_sistem, $stok_fisik, $selisih, '$tanggal_opname')");
                    }
                    $count++;
                } else {
                    $errors[] = "Kode barang '$kode_barang' tidak ditemukan";
                }
            }
        }
        
        if ($count > 0) {
            $msg = "<div class='alert alert-success'>$count stok opname berhasil disimpan! Menunggu persetujuan Owner.</div>";
        }
        if (!empty($errors)) {
            $msg .= "<div class='alert alert-warning'>".implode("<br>", $errors)."</div>";
        }
    }
}

// Ambil list barang
$barang_query = mysqli_query($conn, "SELECT barang_id, kode_barang, nama_barang, stok FROM barang ORDER BY nama_barang ASC");
$barang_list = [];
while ($row = mysqli_fetch_assoc($barang_query)) {
    $barang_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Input Stok Opname - Staff Gudang</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
<style>
/* Pastikan submenu terlihat ketika menu-open */
.nav-item.menu-open > .nav-treeview {
    display: block !important;
}
</style>
<script>
const barangList = <?php echo json_encode($barang_list, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const barangIndex = {};
barangList.forEach(item => {
    if (!item || !item.kode_barang) return;
    barangIndex[item.kode_barang] = {
        id: item.barang_id,
        nama: item.nama_barang,
        stok: item.stok
    };
});

function setStokSistem() {
    var select = document.getElementById('barang_id');
    var stokSistem = select.options[select.selectedIndex].getAttribute('data-stok');
    document.getElementById('stok_sistem').value = stokSistem;
    document.getElementById('stok_fisik').value = '';
    document.getElementById('selisih').value = '';
}

function syncBarangByKode() {
    var kodeInput = document.getElementById('kode_barang');
    var select = document.getElementById('barang_id');
    if (!kodeInput || !select) return;
    
    const kode = kodeInput.value.trim();
    const data = barangIndex[kode];
    if (data) {
        select.value = data.id;
        document.getElementById('stok_sistem').value = data.stok;
        document.getElementById('stok_fisik').value = '';
        document.getElementById('selisih').value = '';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var kodeInput = document.getElementById('kode_barang');
    if (kodeInput) {
        kodeInput.addEventListener('input', syncBarangByKode);
        kodeInput.addEventListener('blur', syncBarangByKode);
    }
});

function hitungSelisih() {
    var sistem = parseInt(document.getElementById('stok_sistem').value) || 0;
    var fisik = parseInt(document.getElementById('stok_fisik').value) || 0;
    document.getElementById('selisih').value = fisik - sistem;
}

function processBulkData() {
    var raw = document.getElementById('bulk_data_raw').value;
    var lines = raw.split('\n');
    var bulkData = [];
    
    lines.forEach(function(line) {
        line = line.trim();
        if (line) {
            var parts = line.split('|');
            // Format: kode_barang|stok_fisik (2 bagian) atau kode_barang|stok_sistem|stok_fisik (3 bagian)
            if (parts.length >= 2) {
                bulkData.push(line);
            }
        }
    });
    
    // Tambahkan hidden inputs
    bulkData.forEach(function(data) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'bulk_data[]';
        input.value = data;
        document.getElementById('bulkForm').appendChild(input);
    });
}
</script>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

<!-- Navbar -->
<nav class="app-header navbar navbar-expand bg-body">
  <div class="container-fluid">
    <ul class="navbar-nav ms-auto">
      <li class="nav-item">
        <span class="nav-link"><i class="bi bi-person-circle"></i> <?= $_SESSION['username'] ?></span>
      </li>
      <li class="nav-item">
        <a class="nav-link text-danger" href="logout.php">Logout</a>
      </li>
    </ul>
  </div>
</nav>

<?php $active_page = 'stokOpnameInput'; include 'include/sidebar_dynamic.php'; ?>

<!-- Main Content -->
<main class="app-main">
<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-3">Input Stok Opname</h3>
        <?php if($msg) echo "<div class='alert alert-info'>$msg</div>"; ?>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            <strong>Catatan:</strong> Stok opname akan disimpan dan menunggu persetujuan Owner. Stok akan diupdate setelah Owner menyetujui.
        </div>

        <!-- Single Input -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Input Stok Opname (Single)</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-2 mb-3">
                        <div class="col-md-2">
                            <label>Kode Barang</label>
                            <input type="text" name="kode_barang" id="kode_barang" list="kodeBarangList" class="form-control" placeholder="Masukkan kode..." autocomplete="off">
                            <datalist id="kodeBarangList">
                                <?php foreach ($barang_list as $b): 
                                  if (empty($b['kode_barang'])) continue;
                                ?>
                                  <option value="<?= htmlspecialchars($b['kode_barang']) ?>" data-id="<?= $b['barang_id'] ?>" data-stok="<?= $b['stok'] ?>"><?= htmlspecialchars($b['nama_barang']) ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-2">
                            <label>Barang</label>
                            <select name="barang_id" id="barang_id" class="form-control" onchange="setStokSistem()">
                                <option value="">-- Pilih Barang --</option>
                                <?php 
                                foreach($barang_list as $b) {
                                    echo "<option value='{$b['barang_id']}' data-stok='{$b['stok']}' data-kode='{$b['kode_barang']}'>{$b['nama_barang']} (Stok: {$b['stok']})</option>";
                                } ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Stok Sistem</label>
                            <input type="number" name="stok_sistem" id="stok_sistem" class="form-control" readonly>
                        </div>
                        <div class="col-md-2">
                            <label>Stok Fisik</label>
                            <input type="number" name="stok_fisik" id="stok_fisik" class="form-control" oninput="hitungSelisih()" required>
                        </div>
                        <div class="col-md-2">
                            <label>Selisih</label>
                            <input type="number" name="selisih" id="selisih" class="form-control" readonly>
                        </div>
                        <div class="col-md-2">
                            <label>Tanggal Opname</label>
                            <input type="date" name="tanggal_opname" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        </div>

        <!-- Bulk Input -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-list-check"></i> Input Stok Opname (Bulk)</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="bulkForm">
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label>Tanggal Opname</label>
                            <input type="date" name="tanggal_opname_bulk" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-9">
                            <label>Format: Kode Barang|Stok Fisik (satu per baris)</label>
                            <textarea name="bulk_data_raw" id="bulk_data_raw" class="form-control" rows="5"
                                      placeholder="Contoh:&#10;ELE-SAM-0001|12&#10;ALT-NON-0003|7&#10;ELE-LGX-0005|18"></textarea>
                            <small class="text-muted">
                                <strong>Format:</strong> Kode Barang|Stok Fisik (satu per baris)<br>
                                <strong>Contoh:</strong> ELE-SAM-0001|12 (Kode ELE-SAM-0001 dengan stok fisik 12)<br>
                                Stok sistem akan diambil otomatis dari database.<br>
                                <strong>Daftar Kode Barang:</strong>
                                <?php 
                                $kode_list = [];
                                foreach($barang_list as $b) {
                                    if (!empty($b['kode_barang'])) {
                                        $kode_list[] = $b['kode_barang'] . " (" . $b['nama_barang'] . ")";
                                    }
                                }
                                echo implode(", ", $kode_list);
                                ?>
                            </small>
                        </div>
                    </div>
                    <button type="submit" name="bulk_simpan" class="btn btn-success" onclick="processBulkData()">Simpan Bulk</button>
                </form>
            </div>
        </div>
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
// Fix untuk menu dropdown yang tidak bisa diklik
document.addEventListener('DOMContentLoaded', function() {
    // Gunakan event delegation untuk menangani klik pada parent menu (href="#")
    const sidebarMenu = document.querySelector('.sidebar-menu');
    if (sidebarMenu) {
        sidebarMenu.addEventListener('click', function(e) {
            const link = e.target.closest('a');
            if (!link) return;
            
            // Jika link adalah parent menu (href="#"), toggle menu
            if (link.getAttribute('href') === '#') {
                e.preventDefault();
                e.stopPropagation();
                const navItem = link.closest('.nav-item');
                if (navItem) {
                    const isOpen = navItem.classList.contains('menu-open');
                    if (isOpen) {
                        navItem.classList.remove('menu-open');
                    } else {
                        navItem.classList.add('menu-open');
                    }
                }
                return false;
            }
            // Jika link adalah submenu (href!="#"), biarkan berfungsi normal - tidak perlu prevent default
        });
    }
    
    // Pastikan semua link submenu bisa diklik
    document.querySelectorAll('.nav-treeview a').forEach(function(link) {
        link.addEventListener('click', function(e) {
            // Biarkan link berfungsi normal - navigasi ke halaman yang dituju
            // Tidak perlu prevent default
        });
    });
});
</script>
</body>
</html>
