<?php
session_start();
include 'config.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] == true) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: dashboardAdmin.php');
    } elseif ($_SESSION['role'] == 'gudang') {
        header('Location: dashboardStaff.php');
    } elseif ($_SESSION['role'] == 'pemilik') {
        header('Location: dashboardOwner.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Login - Sistem Inventory</title>

  <!-- AdminLTE CSS -->
  <link rel="stylesheet" href="template/adminlte/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="template/adminlte/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  
  <!-- Custom Login CSS -->
  <link rel="stylesheet" href="css/login.css">
</head>
<body class="hold-transition login-page">

<div class="login-box">
  <div class="login-logo">
    SISTEM INVENTORY
  </div>
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Login</p>
      
      <?php
      // Tampilkan pesan error/success
      if (isset($_SESSION['error'])) {
          echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                  <i class="fas fa-exclamation-circle"></i> ' . $_SESSION['error'] . '
                  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>';
          unset($_SESSION['error']);
      }
      if (isset($_SESSION['success'])) {
          echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                  <i class="fas fa-check-circle"></i> ' . $_SESSION['success'] . '
                  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>';
          unset($_SESSION['success']);
      }
      
      ?>
      
      <form action="proses_login.php" method="post">
        <div class="form-group">
          <label class="form-label">Username <span class="text-danger">*</span></label>
          <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
        </div>
        
        <div class="form-group">
          <label class="form-label">Password <span class="text-danger">*</span></label>
          <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
          <div class="mt-2">
            <input type="checkbox" id="showPassword" style="cursor: pointer;">
            <label for="showPassword" style="cursor: pointer; margin-left: 5px; font-weight: normal; color: #666; font-size: 14px;">
              Tampilkan Password
            </label>
          </div>
        </div>
        
        <button type="submit" class="btn btn-login btn-block">
          <i class="fas fa-sign-in-alt"></i> LOGIN
        </button>
        
        <div class="forgot-password">
          <a href="lupaPassword.php">
            <i class="fas fa-question-circle"></i> Lupa password?
          </a>
        </div>
      </form>
      
    </div>
  </div>
</div>

<!-- AdminLTE JS -->
<script src="template/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="template/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.min.js"></script>
<script>
// Toggle show/hide password dengan checkbox
document.getElementById('showPassword').addEventListener('change', function() {
    const passwordField = document.getElementById('password');
    
    if (this.checked) {
        passwordField.type = 'text';
    } else {
        passwordField.type = 'password';
    }
});
</script>
</body>
</html>