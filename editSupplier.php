<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: supplierList.php");
    exit;
}
$id = intval($_GET['id']);

$result = mysqli_query($conn, "SELECT * FROM supplier WHERE supplier_id=$id");
if (mysqli_num_rows($result) == 0) {
    echo "<div class='alert alert-danger'>Supplier tidak ditemukan.</div>";
    exit;
}
$data = mysqli_fetch_assoc($result);

if (isset($_POST['update'])) {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama_supplier']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $telp   = mysqli_real_escape_string($conn, $_POST['no_telp']);

    mysqli_query($conn, "UPDATE supplier SET nama_supplier='$nama', alamat='$alamat', no_telp='$telp' WHERE supplier_id=$id");
    header("Location: supplierList.php?msg=updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Supplier</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
  <div class="container">
    <h3>Edit Supplier</h3>
    <form method="POST" action="">
      <div class="mb-3">
        <label>Nama Supplier</label>
        <input type="text" name="nama_supplier" class="form-control" value="<?php echo htmlspecialchars($data['nama_supplier']); ?>" required>
      </div>
      <div class="mb-3">
        <label>Alamat</label>
        <input type="text" name="alamat" class="form-control" value="<?php echo htmlspecialchars($data['alamat']); ?>" required>
      </div>
      <div class="mb-3">
        <label>No. Telepon</label>
        <input type="text" name="no_telp" class="form-control" value="<?php echo htmlspecialchars($data['no_telp']); ?>" required>
      </div>
      <button type="submit" name="update" class="btn btn-primary">Simpan</button>
      <a href="supplierList.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</body>
</html>
