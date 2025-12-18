<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Kategori</title>
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <!-- AdminLTE CSS -->
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

  <!-- Navbar -->
  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <span class="nav-link"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?></span>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </nav>
  <!-- End Navbar -->

<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Data Kategori</h3>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Form Tambah -->
        <form method="POST" action="">
          <div class="row g-2 mb-3">
            <div class="col-md-5">
              <input type="text" name="nama_kategori" class="form-control" placeholder="Nama Kategori" required>
            </div>
            <div class="col-md-2">
              <button type="submit" name="tambah" class="btn btn-primary">Tambah</button>
            </div>
          </div>
        </form>

        <?php
        // Proses tambah kategori
        if (isset($_POST['tambah'])) {
            $nama = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
            
            // Cek nama sudah ada
            $cek_nama = mysqli_query($conn, "SELECT * FROM kategori WHERE nama_kategori='$nama'");
            if (mysqli_num_rows($cek_nama) == 0) {
                mysqli_query($conn, "INSERT INTO kategori (nama_kategori) VALUES ('$nama')");
                echo "<div class='alert alert-success'>Kategori berhasil ditambahkan!</div>";
            } else {
                echo "<div class='alert alert-warning'>Kategori sudah ada!</div>";
            }
        }
        ?>

        <!-- Form Cari -->
        <form method="GET" action="" class="mb-3">
          <div class="row g-2">
            <div class="col-md-6">
              <input type="text" name="cari" class="form-control" placeholder="Cari kategori..."
                     value="<?php echo isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : ''; ?>">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-secondary">Cari</button>
              <a href="kategoriList.php" class="btn btn-outline-secondary">Reset</a>
            </div>
          </div>
        </form>

 <!-- Tabel -->
<table class="table table-bordered mt-3">
  <thead class="table-secondary">
    <tr>
      <th>No</th>
      <th>Nama Kategori</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $where = "";
    if (isset($_GET['cari']) && $_GET['cari'] != "") {
        $cari = mysqli_real_escape_string($conn, $_GET['cari']);
        $where = "WHERE nama_kategori LIKE '%$cari%'";
    }

    $result = mysqli_query($conn, "SELECT * FROM kategori $where ORDER BY kategori_id ASC");
    $no = 1;
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>
              <td>".$no."</td>
              <td>".$row['nama_kategori']."</td>
              <td>
                <a href='editKategori.php?id=".$row['kategori_id']."' class='btn btn-warning btn-sm'>Edit</a>
              </td>
            </tr>";
            $no++;
        }
    } else {
        echo "<tr><td colspan='3' class='text-center'>Tidak ada kategori ditemukan</td></tr>";
    }
    ?>
  </tbody>
</table>


      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="app-footer text-center">
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>

</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
</body>
</html>
