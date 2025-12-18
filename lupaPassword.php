<?php
session_start();
include 'config.php';

$msg = '';
$show_form = true;

// Proses reset password
if (isset($_POST['reset'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    
    if (empty($username) || empty($password_baru) || empty($konfirmasi_password)) {
        $msg = '<div class="alert alert-danger">Semua field harus diisi!</div>';
    } elseif ($password_baru != $konfirmasi_password) {
        $msg = '<div class="alert alert-danger">Password baru dan konfirmasi password tidak sama!</div>';
    } elseif (strlen($password_baru) < 6) {
        $msg = '<div class="alert alert-danger">Password minimal 6 karakter!</div>';
    } else {
        // Cek username ada
        $cek = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
        if (mysqli_num_rows($cek) == 0) {
            $msg = '<div class="alert alert-danger">Username tidak ditemukan!</div>';
        } else {
            // Update password
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $update = mysqli_query($conn, "UPDATE users SET password = '$password_hash' WHERE username = '$username'");
            
            if ($update) {
                $msg = '<div class="alert alert-success">
                    <strong>Berhasil!</strong> Password Anda telah direset.<br>
                    Silakan <a href="login.php">login</a> dengan password baru Anda.
                </div>';
                $show_form = false;
            } else {
                $msg = '<div class="alert alert-danger">Gagal mereset password. Silakan coba lagi.</div>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Lupa Password - Sistem Inventory</title>
  <link rel="stylesheet" href="template/adminlte/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="template/adminlte/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="css/login.css">
  <style>
    .info-box {
      background-color: #e3f2fd;
      border-left: 4px solid #2196F3;
      padding: 15px;
      margin-bottom: 20px;
      border-radius: 4px;
    }
    .info-box i {
      color: #2196F3;
      margin-right: 10px;
    }
    .step-number {
      display: inline-block;
      width: 30px;
      height: 30px;
      background-color: #5a5a5a;
      color: white;
      border-radius: 50%;
      text-align: center;
      line-height: 30px;
      font-weight: bold;
      margin-right: 10px;
    }
  </style>
</head>
<body class="hold-transition login-page">

<div class="login-box">
  <div class="login-logo">
    LUPA PASSWORD
  </div>
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Reset Password Anda</p>
      
      <?php echo $msg; ?>
      
      <?php if ($show_form): ?>
      <div class="info-box">
        <i class="fas fa-info-circle"></i>
        <strong>Cara Reset Password:</strong>
        <ol style="margin: 10px 0 0 20px; padding: 0;">
          <li>Masukkan username Anda</li>
          <li>Masukkan password baru (minimal 6 karakter)</li>
          <li>Konfirmasi password baru</li>
          <li>Klik tombol "Reset Password"</li>
        </ol>
      </div>
      
      <form action="lupaPassword.php" method="post">
        <div class="form-group">
          <label class="form-label">
            <span class="step-number">1</span>Username <span class="text-danger">*</span>
          </label>
          <input type="text" name="username" class="form-control" placeholder="Masukkan username Anda" required autofocus>
          <small class="text-muted">Masukkan username yang terdaftar</small>
        </div>
        
        <div class="form-group">
          <label class="form-label">
            <span class="step-number">2</span>Password Baru <span class="text-danger">*</span>
          </label>
          <input type="password" name="password_baru" id="password_baru" class="form-control" placeholder="Masukkan password baru" required>
          <div class="mt-2">
            <input type="checkbox" id="showPassword1" style="cursor: pointer;">
            <label for="showPassword1" style="cursor: pointer; margin-left: 5px; font-weight: normal; color: #666; font-size: 14px;">
              Tampilkan Password
            </label>
          </div>
          <small class="text-muted">Minimal 6 karakter</small>
        </div>
        
        <div class="form-group">
          <label class="form-label">
            <span class="step-number">3</span>Konfirmasi Password Baru <span class="text-danger">*</span>
          </label>
          <input type="password" name="konfirmasi_password" id="konfirmasi_password" class="form-control" placeholder="Masukkan ulang password baru" required>
          <div class="mt-2">
            <input type="checkbox" id="showPassword2" style="cursor: pointer;">
            <label for="showPassword2" style="cursor: pointer; margin-left: 5px; font-weight: normal; color: #666; font-size: 14px;">
              Tampilkan Password
            </label>
          </div>
          <small class="text-muted">Harus sama dengan password baru</small>
        </div>
        
        <button type="submit" name="reset" class="btn btn-login btn-block">
          <i class="fas fa-key"></i> Reset Password
        </button>
        
        <div class="text-center mt-3">
          <a href="login.php" class="text-muted">
            <i class="fas fa-arrow-left"></i> Kembali ke Halaman Login
          </a>
        </div>
      </form>
      <?php else: ?>
      <div class="text-center mt-3">
        <a href="login.php" class="btn btn-primary">
          <i class="fas fa-sign-in-alt"></i> Kembali ke Login
        </a>
      </div>
      <?php endif; ?>
      
    </div>
  </div>
</div>

<script src="template/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="template/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="template/adminlte/dist/js/adminlte.min.js"></script>
<script>
// Toggle show/hide password baru dengan checkbox
document.getElementById('showPassword1').addEventListener('change', function() {
    const passwordField = document.getElementById('password_baru');
    
    if (this.checked) {
        passwordField.type = 'text';
    } else {
        passwordField.type = 'password';
    }
});

// Toggle show/hide konfirmasi password dengan checkbox
document.getElementById('showPassword2').addEventListener('change', function() {
    const passwordField = document.getElementById('konfirmasi_password');
    
    if (this.checked) {
        passwordField.type = 'text';
    } else {
        passwordField.type = 'password';
    }
});
</script>
</body>
</html>

