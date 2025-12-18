<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Username dan Password harus diisi!';
        header('Location: login.php');
        exit();
    }

    $query = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = strtolower($user['role']); // normalisasi ke huruf kecil
            $_SESSION['logged_in'] = true;

            $_SESSION['success'] = 'Login berhasil! Selamat datang, ' . $user['username'];

            // Redirect sesuai role
            if ($_SESSION['role'] == 'admin') {
                header('Location: dashboardAdmin.php');
            } elseif ($_SESSION['role'] == 'gudang') {
                header('Location: dashboardStaff.php');
            } elseif ($_SESSION['role'] == 'pemilik') {
                header('Location: dashboardOwner.php');
            }
            exit();

        } else {
            $_SESSION['error'] = 'Password salah!';
            header('Location: login.php');
            exit();
        }
    } else {
        $_SESSION['error'] = 'Username tidak ditemukan!';
        header('Location: login.php');
        exit();
    }
} else {
    header('Location: login.php');
    exit();
}
?>
