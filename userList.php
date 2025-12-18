<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}
include "config.php";

$msg = "";

// Proses tambah user
if (isset($_POST['tambah'])) {
    $user_id = intval($_POST['user_id']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    $errors = [];
    if ($user_id <= 0) {
        $errors[] = "ID user harus diisi dengan angka positif!";
    } else {
        $cek_id = mysqli_query($conn, "SELECT user_id FROM users WHERE user_id = $user_id");
        if (mysqli_num_rows($cek_id) > 0) {
            $errors[] = "ID user sudah dipakai!";
        }
    }

    $cek_username = mysqli_query($conn, "SELECT user_id FROM users WHERE username='$username'");
    if (mysqli_num_rows($cek_username) > 0) {
        $errors[] = "Username user sudah dipakai!";
    }

    if (empty($errors)) {
        $insert = mysqli_query($conn, "INSERT INTO users (user_id, username, password, role) VALUES ($user_id, '$username', '$password', '$role')");
        if ($insert) {
            $msg = "<div class='alert alert-success'>User berhasil ditambahkan!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>Gagal menambahkan user: ".mysqli_error($conn)."</div>";
        }
    } else {
        $msg = "<div class='alert alert-danger'>".implode("<br>", $errors)."</div>";
    }
}

// Proses edit user
if (isset($_POST['update'])) {
    $user_id = intval($_POST['user_id']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $password = $_POST['password'] ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
    
    // Cek username sudah ada (kecuali user yang sedang diupdate)
    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND user_id != $user_id");
    if (mysqli_num_rows($cek) > 0) {
        $msg = "<div class='alert alert-danger'>Username sudah digunakan!</div>";
    } else {
        if ($password) {
            $update = mysqli_query($conn, "UPDATE users SET username='$username', password='$password', role='$role' WHERE user_id=$user_id");
        } else {
            $update = mysqli_query($conn, "UPDATE users SET username='$username', role='$role' WHERE user_id=$user_id");
        }
        if ($update) {
            $msg = "<div class='alert alert-success'>User berhasil diupdate!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>Gagal mengupdate user: ".mysqli_error($conn)."</div>";
        }
    }
}

// Hapus user
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    // Jangan hapus user yang sedang login
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE user_id=$id");
        $msg = "<div class='alert alert-success'>User berhasil dihapus!</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Tidak dapat menghapus user yang sedang login!</div>";
    }
}

// Ambil data users urut naik agar mulai dari ID terkecil
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY user_id ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kelola User</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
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

<?php $active_page = 'dashboard'; include 'include/sidebar_dynamic.php'; ?>

  <!-- Main Content -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <h3 class="mb-3">Kelola User</h3>
        <?php echo $msg; ?>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">

        <!-- Form Tambah User -->
        <form method="POST" class="mb-3">
          <div class="row g-2">
            <div class="col-md-2">
              <input type="number" name="user_id" class="form-control" placeholder="ID User" min="1" required>
            </div>
            <div class="col-md-3">
              <input type="text" name="username" class="form-control" placeholder="Username" required>
            </div>
            <div class="col-md-3">
              <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <div class="col-md-2">
              <select name="role" class="form-control" required>
                <option value="">-- Pilih Role --</option>
                <option value="Admin">Admin</option>
                <option value="Gudang">Gudang</option>
                <option value="Pemilik">Pemilik</option>
              </select>
            </div>
            <div class="col-md-2">
              <button type="submit" name="tambah" class="btn btn-primary w-100">Tambah User</button>
            </div>
          </div>
        </form>

        <!-- Tabel User -->
        <table class="table table-bordered">
          <thead class="table-secondary">
            <tr>
              <th>ID</th>
              <th>Username</th>
              <th>Role</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            if (mysqli_num_rows($users) > 0) {
                while ($row = mysqli_fetch_assoc($users)) {
                    echo "<tr>
                      <td>".$row['user_id']."</td>
                      <td>".$row['username']."</td>
                      <td>".$row['role']."</td>
                      <td>";
                    if ($row['user_id'] != $_SESSION['user_id']) {
                        echo "<button type='button' class='btn btn-warning btn-sm' data-bs-toggle='modal' data-bs-target='#modalEdit".$row['user_id']."'><i class='bi bi-pencil'></i> Edit</button> ";
                        echo "<a href='?hapus=".$row['user_id']."' class='btn btn-danger btn-sm' onclick=\"return confirm('Hapus user ini?')\"><i class='bi bi-trash'></i> Hapus</a> ";
                        echo "<a href='activityLog.php?user_id=".$row['user_id']."' class='btn btn-info btn-sm'><i class='bi bi-clock-history'></i> Activity Log</a>";
                    } else {
                        echo "<span class='text-muted'>User Aktif</span> ";
                        echo "<a href='activityLog.php?user_id=".$row['user_id']."' class='btn btn-info btn-sm'><i class='bi bi-clock-history'></i> Activity Log</a>";
                    }
                    echo "</td>
                    </tr>";
                    $no++;
                }
            } else {
                echo "<tr><td colspan='4' class='text-center'>Belum ada data user</td></tr>";
            }
            ?>
          </tbody>
        </table>

      </div>
    </div>
  </main>

  <footer class="app-footer text-center">
    <strong>&copy; 2025 Sistem Manajemen Inventori</strong>
  </footer>

</div>

<!-- Modal Edit User -->
<?php
mysqli_data_seek($users, 0);
while ($row = mysqli_fetch_assoc($users)) {
    echo "<div class='modal fade' id='modalEdit".$row['user_id']."' tabindex='-1'>
      <div class='modal-dialog'>
        <div class='modal-content'>
          <div class='modal-header'>
            <h5 class='modal-title'>Edit User - ".$row['username']."</h5>
            <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
          </div>
          <form method='POST'>
            <div class='modal-body'>
              <input type='hidden' name='user_id' value='".$row['user_id']."'>
              <div class='mb-3'>
                <label>Username</label>
                <input type='text' name='username' class='form-control' value='".$row['username']."' required>
              </div>
              <div class='mb-3'>
                <label>Password (Kosongkan jika tidak ingin mengubah)</label>
                <input type='password' name='password' class='form-control' placeholder='Password baru'>
              </div>
              <div class='mb-3'>
                <label>Role</label>
                <select name='role' class='form-control' required>
                  <option value='Admin' ".($row['role'] == 'Admin' ? 'selected' : '').">Admin</option>
                  <option value='Gudang' ".($row['role'] == 'Gudang' ? 'selected' : '').">Gudang</option>
                  <option value='Pemilik' ".($row['role'] == 'Pemilik' ? 'selected' : '').">Pemilik</option>
                </select>
              </div>
            </div>
            <div class='modal-footer'>
              <button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Batal</button>
              <button type='submit' name='update' class='btn btn-primary'>Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>";
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.js"></script>
</body>
</html>

