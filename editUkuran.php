<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: ukuranList.php");
    exit;
}
$id = intval($_GET['id']);

$result = mysqli_query($conn, "SELECT * FROM ukuran WHERE ukuran_id=$id");
if (mysqli_num_rows($result) == 0) {
    echo "<div class='alert alert-danger'>Ukuran tidak ditemukan.</div>";
    exit;
}
$data = mysqli_fetch_assoc($result);

if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_ukuran']);
    mysqli_query($conn, "UPDATE ukuran SET nama_ukuran='$nama' WHERE ukuran_id=$id");
    header("Location: ukuranList.php?msg=updated");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Ukuran</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
  <div class="container">
    <h3>Edit Ukuran</h3>
    <form method="POST" action="">
      <div class="mb-3">
        <label>Nama Ukuran</label>
        <input type="text" name="nama_ukuran" class="form-control" value="<?php echo htmlspecialchars($data['nama_ukuran']); ?>" required>
      </div>
      <button type="submit" name="update" class="btn btn-primary">Simpan</button>
      <a href="ukuranList.php" class="btn btn-secondary">Batal</a>
    </form>
  </div>
</body>
</html>
