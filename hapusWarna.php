<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($conn, "DELETE FROM warna WHERE warna_id=$id");
}
header("Location: warnaList.php?msg=deleted");
exit;
?>
