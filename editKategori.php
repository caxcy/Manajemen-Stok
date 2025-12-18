<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: kategoriList.php");
    exit;
}

$id = $_GET['id'];
$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kategori WHERE kategori_id='$id'"));

if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    mysqli_query($conn, "UPDATE kategori SET nama_kategori='$nama' WHERE kategori_id='$id'");
    header("Location: kategoriList.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Kategori</title>
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
</head>
<body>
<div class="container mt-4">
  <h3>Edit Kategori</h3>
  <form method="POST">
    <div class="mb-3">
      <input type="text" name="nama_kategori" class="form-control" value="<?php echo $data['nama_kategori']; ?>" required>
    </div>
    <button type="submit" name="update" class="btn btn-success">Update</button>
    <a href="kategoriList.php" class="btn btn-secondary">Kembali</a>
  </form>
</div>
</body>
</html>
