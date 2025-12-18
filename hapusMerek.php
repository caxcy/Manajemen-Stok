<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (!isset($_GET['id'])) {
    header("Location: merekList.php");
    exit;
}
$id = intval($_GET['id']);

// Hapus data
mysqli_query($conn, "DELETE FROM merek WHERE merek_id=$id");

$_SESSION['success'] = "Merek berhasil dihapus!";
header("Location: merekList.php");
exit;
?>
