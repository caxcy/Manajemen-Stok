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
  <title>Data Supplier</title>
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
        <h3 class="mb-3">Data Supplier</h3>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Form Tambah -->
        <form method="POST" action="">
          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <input type="text" name="nama_supplier" class="form-control" placeholder="Nama Supplier" required>
            </div>
            <div class="col-md-3">
              <input type="text" name="alamat" class="form-control" placeholder="Alamat" required>
            </div>
            <div class="col-md-2">
              <input type="text" name="no_telp" class="form-control" placeholder="No. Telepon" required>
            </div>
            <div class="col-md-2">
              <button type="submit" name="tambah" class="btn btn-primary">Tambah</button>
            </div>
          </div>
        </form>

        <?php
        // Proses tambah supplier
        if (isset($_POST['tambah'])) {
            $nama   = mysqli_real_escape_string($conn, $_POST['nama_supplier']);
            $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
            $telp   = mysqli_real_escape_string($conn, $_POST['no_telp']);

            // Cek nama sudah ada
            $cek_nama = mysqli_query($conn, "SELECT * FROM supplier WHERE nama_supplier='$nama'");
            if (mysqli_num_rows($cek_nama) == 0) {
                mysqli_query($conn, "INSERT INTO supplier (nama_supplier, alamat, no_telp) VALUES ('$nama','$alamat','$telp')");
                echo "<div class='alert alert-success'>Supplier berhasil ditambahkan!</div>";
            } else {
                echo "<div class='alert alert-warning'>Supplier sudah ada!</div>";
            }
        }
        ?>

        <!-- Form Cari -->
        <form method="GET" action="" class="mb-3">
          <div class="row g-2">
            <div class="col-md-6">
              <input type="text" name="cari" class="form-control" placeholder="Cari supplier..."
                     value="<?php echo isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : ''; ?>">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-secondary">Cari</button>
              <a href="supplierList.php" class="btn btn-outline-secondary">Reset</a>
            </div>
          </div>
        </form>

<!-- Tabel -->
<table class="table table-bordered mt-3">
  <thead class="table-secondary">
    <tr>
      <th>No</th>
      <th>Nama Supplier</th>
      <th>Alamat</th>
      <th>No. Telepon</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $where = "";
    if (isset($_GET['cari']) && $_GET['cari'] != "") {
        $cari = mysqli_real_escape_string($conn, $_GET['cari']);
        $where = "WHERE nama_supplier LIKE '%$cari%' OR alamat LIKE '%$cari%' OR no_telp LIKE '%$cari%'";
    }

    $result = mysqli_query($conn, "SELECT * FROM supplier $where ORDER BY supplier_id ASC");
    $no = 1;
    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>
              <td>".$no."</td>
              <td>".$row['nama_supplier']."</td>
              <td>".$row['alamat']."</td>
              <td>".$row['no_telp']."</td>
              <td>
                <a href='editSupplier.php?id=".$row['supplier_id']."' class='btn btn-warning btn-sm'>Edit</a>
              </td>
            </tr>";
            $no++;
        }
    } else {
        echo "<tr><td colspan='5' class='text-center'>Tidak ada supplier ditemukan</td></tr>";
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
