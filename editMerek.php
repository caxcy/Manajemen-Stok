<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location: merekList.php");
    exit;
}
$id = intval($_GET['id']);

// Ambil data merek berdasarkan id
$result = mysqli_query($conn, "SELECT * FROM merek WHERE merek_id=$id");
if (mysqli_num_rows($result) == 0) {
    echo "Merek tidak ditemukan!";
    exit;
}
$data = mysqli_fetch_assoc($result);

// Proses update
if (isset($_POST['update'])) {
    // Kolom di tabel adalah `nama_merek`, sesuaikan nama field yang diupdate
    $nama = mysqli_real_escape_string($conn, $_POST['nama_merk']);
    mysqli_query($conn, "UPDATE merek SET nama_merek='$nama' WHERE merek_id=$id");
    $_SESSION['success'] = "Merek berhasil diperbarui!";
    header("Location: merekList.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Merek</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="container py-4">

  <h3>Edit Merek</h3>
  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Nama Merek</label>
      <input type="text" name="nama_merk" class="form-control" value="<?php echo htmlspecialchars($data['nama_merek']); ?>" required>
    </div>
    <button type="submit" name="update" class="btn btn-success">Update</button>
    <a href="merekList.php" class="btn btn-secondary">Kembali</a>
  </form>

</body>
</html>
