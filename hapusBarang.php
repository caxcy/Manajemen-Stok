<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

// Pastikan ada ID barang
if (!isset($_GET['id'])) {
    header("Location: barangList.php");
    exit;
}

$id = $_GET['id'];

// Hapus stok terkait barang (opsional)
mysqli_query($conn, "DELETE FROM barang WHERE barang_id='$id'");

// Hapus barang
$hapus = mysqli_query($conn, "DELETE FROM barang WHERE barang_id='$id'");

if ($hapus) {
    $_SESSION['success'] = "Barang berhasil dihapus";
} else {
    $_SESSION['error'] = "Gagal menghapus barang: " . mysqli_error($conn);
}

header("Location: barangList.php");
exit;
?>
