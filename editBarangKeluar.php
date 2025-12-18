<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: barangKeluar.php");
    exit;
}

$id = intval($_GET['id']);
$q = mysqli_query($conn, "SELECT * FROM barang_keluar WHERE keluar_id=$id");
$data = mysqli_fetch_assoc($q);

if (!$data) {
    header("Location: barangKeluar.php");
    exit;
}

if (isset($_POST['update'])) {
    $barang_id   = intval($_POST['barang_id']);
    $jumlah_baru = intval($_POST['jumlah']);
    $tgl_keluar  = $_POST['tgl_keluar'];

    // Validasi stok sebelum update (jika jumlah baru lebih besar)
    if ($data['barang_id'] == $barang_id && $jumlah_baru > $data['jumlah']) {
        // Cek stok cukup jika jumlah baru lebih besar
        $stok = mysqli_query($conn, "SELECT stok FROM barang WHERE barang_id=$barang_id");
        $s = mysqli_fetch_assoc($stok);
        $selisih = $jumlah_baru - $data['jumlah'];
        if (!$s || $s['stok'] < $selisih) {
            $msg = "Stok tidak cukup!";
            goto end_update;
        }
    } elseif ($data['barang_id'] != $barang_id) {
        // Jika barang_id berbeda, cek stok barang baru
        $stok = mysqli_query($conn, "SELECT stok FROM barang WHERE barang_id=$barang_id");
        $s = mysqli_fetch_assoc($stok);
        if (!$s || $s['stok'] < $jumlah_baru) {
            $msg = "Stok tidak cukup!";
            goto end_update;
        }
    }
    
    if (!isset($msg)) {

        // update barang_keluar
        $update = mysqli_query($conn, "UPDATE barang_keluar 
                             SET barang_id=$barang_id, jumlah=$jumlah_baru, tgl_keluar='$tgl_keluar'
                             WHERE keluar_id=$id");

        if ($update) {
            // Sync stok otomatis dari semua transaksi
            syncStokOtomatis($conn, $barang_id);
            // Jika barang_id berubah, sync juga barang lama
            if ($data['barang_id'] != $barang_id) {
                syncStokOtomatis($conn, $data['barang_id']);
            }
            header("Location: barangKeluar.php?msg=updated");
            exit;
        }
    }
    
    end_update:
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Barang Keluar</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
<div class="container">
  <h3>Edit Barang Keluar</h3>
  <?php if (!empty($msg)) echo "<div class='alert alert-danger'>$msg</div>"; ?>
  <form method="POST">
    <div class="mb-3">
      <label>Barang</label>
      <select name="barang_id" class="form-control" required>
        <?php
        $barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang ASC");
        while ($b = mysqli_fetch_assoc($barang)) {
            $selected = ($b['barang_id'] == $data['barang_id']) ? "selected" : "";
            echo "<option value='".$b['barang_id']."' $selected>".$b['nama_barang']."</option>";
        }
        ?>
      </select>
    </div>
    <div class="mb-3">
      <label>Jumlah</label>
      <input type="number" name="jumlah" class="form-control" value="<?php echo $data['jumlah']; ?>" required>
    </div>
    <div class="mb-3">
      <label>Tanggal Keluar</label>
      <input type="date" name="tgl_keluar" class="form-control" value="<?php echo $data['tgl_keluar']; ?>" required>
    </div>
    <button type="submit" name="update" class="btn btn-success">Update</button>
    <a href="barangKeluar.php" class="btn btn-secondary">Batal</a>
  </form>
</div>
</body>
</html>
