<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Ambil ID warna dari URL
if (!isset($_GET['id'])) {
    header("Location: warnaList.php");
    exit;
}
$id = intval($_GET['id']);

// Ambil data warna
$result = mysqli_query($conn, "SELECT * FROM warna WHERE warna_id=$id");
if (mysqli_num_rows($result) == 0) {
    echo "<div class='alert alert-danger'>Warna tidak ditemukan.</div>";
    exit;
}
$data = mysqli_fetch_assoc($result);

// Proses update
if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_warna']);
    mysqli_query($conn, "UPDATE warna SET nama_warna='$nama' WHERE warna_id=$id");
    header("Location: warnaList.php?msg=updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Warna</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
  <div class="container">
    <h3>Edit Warna</h3>
    <form method="POST" action="">
      <div class="mb-3">
        <label>Nama Warna</label>
        <input type="text" name="nama_warna" class="form-control" value="<?php echo htmlspecialchars($data['nama_warna']); ?>" required>
      </div>
      <button type="submit" name="update" class="btn btn-primary">Simpan</button>
      <a href="warnaList.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</body>
</html>
