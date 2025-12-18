<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Ambil data retur berdasarkan ID
if (!isset($_GET['id'])) {
    header("Location: returBarang.php");
    exit;
}
$id = $_GET['id'];
$q = mysqli_query($conn, "SELECT * FROM retur WHERE retur_id='$id'");
$data = mysqli_fetch_assoc($q);

if (!$data) {
    echo "Data tidak ditemukan!";
    exit;
}

// Proses update
if (isset($_POST['update'])) {
    $barang_id = $_POST['barang_id'];
    $jumlah_baru = $_POST['jumlah'];
    $tgl_retur = $_POST['tgl_retur'];
    $supplier_id = $_POST['supplier_id'];
    $user_id = $_SESSION['user_id'];

    // Update retur
    $update = mysqli_query($conn, "UPDATE retur 
        SET barang_id=$barang_id, jumlah=$jumlah_baru, tanggal_retur='$tgl_retur', supplier_id=$supplier_id, user_id=$user_id 
        WHERE retur_id=$id");

    if ($update) {
        // Sync stok otomatis dari semua transaksi
        syncStokOtomatis($conn, $barang_id);
        // Jika barang_id berubah, sync juga barang lama
        if ($data['barang_id'] != $barang_id) {
            syncStokOtomatis($conn, $data['barang_id']);
        }
    }

    echo "<script>alert('Data retur berhasil diperbarui!');window.location='returBarang.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Retur</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body class="p-4">
  <div class="container">
    <h3>Edit Retur Barang</h3>
    <form method="POST">
      <div class="mb-3">
        <label>Barang</label>
        <select name="barang_id" class="form-control" required>
          <?php
          $barang = mysqli_query($conn, "SELECT * FROM barang");
          while ($b = mysqli_fetch_assoc($barang)) {
              $sel = ($b['barang_id'] == $data['barang_id']) ? "selected" : "";
              echo "<option value='".$b['barang_id']."' $sel>".$b['nama_barang']."</option>";
          }
          ?>
        </select>
      </div>
      <div class="mb-3">
        <label>Jumlah</label>
        <input type="number" name="jumlah" class="form-control" value="<?php echo $data['jumlah']; ?>" required>
      </div>
      <div class="mb-3">
        <label>Supplier</label>
        <select name="supplier_id" class="form-control" required>
          <?php
          $supplier = mysqli_query($conn, "SELECT * FROM supplier");
          while ($s = mysqli_fetch_assoc($supplier)) {
              $sel = ($s['supplier_id'] == $data['supplier_id']) ? "selected" : "";
              echo "<option value='".$s['supplier_id']."' $sel>".$s['nama_supplier']."</option>";
          }
          ?>
        </select>
      </div>
      <div class="mb-3">
        <label>Tanggal Retur</label>
        <input type="date" name="tgl_retur" class="form-control" value="<?php echo $data['tanggal_retur']; ?>" required>
      </div>
      <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
      <a href="returBarang.php" class="btn btn-secondary">Kembali</a>
    </form>
  </div>
</body>
</html>
