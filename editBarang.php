<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Ambil ID barang
if (!isset($_GET['id'])) {
    header("Location: barangList.php");
    exit;
}
$id = $_GET['id'];

// Ambil data barang
$sql = "SELECT * FROM barang WHERE barang_id='$id'";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    echo "Barang tidak ditemukan!";
    exit;
}
$data = mysqli_fetch_assoc($result);

// UPDATE barang (tanpa status, supplier, harga, tgl_kadaluarsa)
if (isset($_POST['update'])) {
    $kode_barang    = $_POST['kode_barang'];
    $nama_barang    = $_POST['nama_barang'];
    $kategori_id    = $_POST['kategori_id'];
    $merek_id       = $_POST['merek_id'] ?: "NULL";
    $warna_id       = $_POST['warna_id'] ?: "NULL";
    $ukuran_id      = $_POST['ukuran_id'] ?: "NULL";
    $satuan_id      = $_POST['satuan_id'];

    $update = "UPDATE barang SET
                kode_barang='$kode_barang',
                nama_barang='$nama_barang',
                kategori_id='$kategori_id',
                merek_id=$merek_id,
                warna_id=$warna_id,
                ukuran_id=$ukuran_id,
                satuan_id='$satuan_id'
               WHERE barang_id='$id'";
    mysqli_query($conn, $update);
    header("Location: barangList.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
    <!-- Container -->
    <div class="content-wrapper">
        <div class="container mt-4">
            <div class="card">
                <div class="card-header"><h5>Edit Barang</h5></div>
                <div class="card-body">
                    <form method="post">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Kode Barang</label>
                                <input type="text" name="kode_barang" class="form-control" value="<?= $data['kode_barang']; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label>Nama Barang</label>
                                <input type="text" name="nama_barang" class="form-control" value="<?= $data['nama_barang']; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label>Kategori</label>
                                <select name="kategori_id" class="form-control" required>
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM kategori");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        $sel = ($data['kategori_id']==$row['kategori_id']) ? "selected" : "";
                                        echo "<option value='{$row['kategori_id']}' $sel>{$row['nama_kategori']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Merek</label>
                                <select name="merek_id" class="form-control">
                                    <option value="">Pilih</option>
                                    <?php
                                    $q = mysqli_query($conn, "SELECT * FROM merek");
                                    while ($row = mysqli_fetch_assoc($q)) {
                                        $sel = ($data['merek_id']==$row['merek_id']) ? "selected" : "";
                                        echo "<option value='{$row['merek_id']}' $sel>{$row['nama_merek']}</option>";
                                    }
                                    ?>
                                </select>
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
                                        $sel = ($data['warna_id']==$row['warna_id']) ? "selected" : "";
                                        echo "<option value='{$row['warna_id']}' $sel>{$row['nama_warna']}</option>";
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
                                        $sel = ($data['ukuran_id']==$row['ukuran_id']) ? "selected" : "";
                                        echo "<option value='{$row['ukuran_id']}' $sel>{$row['nama_ukuran']}</option>";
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
                                        $sel = ($data['satuan_id']==$row['satuan_id']) ? "selected" : "";
                                        echo "<option value='{$row['satuan_id']}' $sel>{$row['nama_satuan']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Catatan:</strong> Status, Supplier, Harga, dan Tanggal Kadaluarsa sekarang diinput saat Barang Masuk. 
                            Untuk melihat detail lengkap, klik tombol "Detail" di halaman Data Barang.
                        </div>

                        <button type="submit" name="update" class="btn btn-success"><i class="bi bi-check-lg"></i> Update</button>
                        <a href="barangList.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="template/adminlte/dist/js/adminlte.min.js"></script>
</body>
</html>
