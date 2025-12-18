<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: barangMasuk.php");
    exit;
}

$id = intval($_GET['id']);
$q = mysqli_query($conn, "SELECT * FROM barang_masuk WHERE masuk_id=$id");
$data = mysqli_fetch_assoc($q);

if (!$data) {
    header("Location: barangMasuk.php");
    exit;
}

// Proses update barang masuk
if (isset($_POST['update'])) {
    $barang_id   = intval($_POST['barang_id']);
    $jumlah      = intval($_POST['jumlah']);
    $supplier_id = intval($_POST['supplier_id']);
    $status_id   = $_POST['status_id'] ? intval($_POST['status_id']) : "NULL";
    $harga       = intval($_POST['harga']) ?: 0;
    $tgl_kadaluarsa = $_POST['tgl_kadaluarsa'] ? "'".$_POST['tgl_kadaluarsa']."'" : "NULL";
    $tgl_masuk   = $_POST['tgl_masuk'];

    // Update tabel barang_masuk
    $update = mysqli_query($conn, "UPDATE barang_masuk 
                                   SET barang_id=$barang_id, jumlah=$jumlah, supplier_id=$supplier_id, 
                                       status_id=$status_id, harga=$harga, tgl_kadaluarsa=$tgl_kadaluarsa, tgl_masuk='$tgl_masuk'
                                   WHERE masuk_id=$id");

    if ($update) {
        // Sync stok otomatis dari semua transaksi
        syncStokOtomatis($conn, $barang_id);
        // Jika barang_id berubah, sync juga barang lama
        if ($data['barang_id'] != $barang_id) {
            syncStokOtomatis($conn, $data['barang_id']);
        }

        header("Location: barangMasuk.php?msg=updated");
        exit;
    } else {
        $error = "Gagal update data: ".mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang Masuk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body class="p-4 bg-light">

<div class="container">
    <h3 class="mb-4">Edit Barang Masuk</h3>

    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <form method="POST">
        <div class="row mb-3">
            <div class="col-md-6">
                <label>Barang</label>
                <select name="barang_id" class="form-control" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php
                    $barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang ASC");
                    while ($b = mysqli_fetch_assoc($barang)) {
                        $selected = ($b['barang_id'] == $data['barang_id']) ? "selected" : "";
                        echo "<option value='".$b['barang_id']."' $selected>".$b['nama_barang']."</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-6">
                <label>Supplier</label>
                <select name="supplier_id" class="form-control" required>
                    <option value="">-- Pilih Supplier --</option>
                    <?php
                    $supplier = mysqli_query($conn, "SELECT * FROM supplier ORDER BY nama_supplier ASC");
                    while ($s = mysqli_fetch_assoc($supplier)) {
                        $selected = ($s['supplier_id'] == $data['supplier_id']) ? "selected" : "";
                        echo "<option value='".$s['supplier_id']."' $selected>".$s['nama_supplier']."</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label>Jumlah</label>
                <input type="number" name="jumlah" class="form-control" value="<?php echo $data['jumlah']; ?>" required>
            </div>
            <div class="col-md-3">
                <label>Status</label>
                <select name="status_id" class="form-control">
                    <option value="">-- Pilih Status --</option>
                    <?php
                    $status = mysqli_query($conn, "SELECT * FROM status_barang ORDER BY nama_status ASC");
                    while ($st = mysqli_fetch_assoc($status)) {
                        $selected = ($st['status_id'] == ($data['status_id'] ?? '')) ? "selected" : "";
                        echo "<option value='".$st['status_id']."' $selected>".$st['nama_status']."</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3">
                <label>Harga Per Unit</label>
                <input type="number" name="harga" class="form-control" value="<?php echo $data['harga'] ?? 0; ?>" placeholder="Harga per unit">
            </div>
            <div class="col-md-3">
                <label>Tgl Kadaluarsa</label>
                <input type="date" name="tgl_kadaluarsa" class="form-control" value="<?php echo $data['tgl_kadaluarsa'] ?? ''; ?>">
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <label>Tanggal Masuk</label>
                <input type="date" name="tgl_masuk" class="form-control" value="<?php echo $data['tgl_masuk']; ?>" required>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" name="update" class="btn btn-success me-2">Update</button>
            <a href="barangMasuk.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
