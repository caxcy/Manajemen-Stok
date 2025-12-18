<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: satuanList.php");
    exit;
}
$id = intval($_GET['id']);

$result = mysqli_query($conn, "SELECT * FROM satuan WHERE satuan_id=$id");
if (mysqli_num_rows($result) == 0) {
    echo "<div class='alert alert-danger'>Satuan tidak ditemukan.</div>";
    exit;
}
$data = mysqli_fetch_assoc($result);

if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_satuan']);
    mysqli_query($conn, "UPDATE satuan SET nama_satuan='$nama' WHERE satuan_id=$id");
    header("Location: satuanList.php?msg=updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Satuan</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
  <div class="container">
    <h3>Edit Satuan</h3>
    <form method="POST" action="">
      <div class="mb-3">
        <label>Nama Satuan</label>
        <input type="text" name="nama_satuan" class="form-control" value="<?php echo htmlspecialchars($data['nama_satuan']); ?>" required>
      </div>
      <button type="submit" name="update" class="btn btn-primary">Simpan</button>
      <a href="satuanList.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</body>
</html>
