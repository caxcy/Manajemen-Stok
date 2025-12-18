<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($conn, "DELETE FROM supplier WHERE supplier_id=$id");
}
header("Location: supplierList.php?msg=deleted");
exit;
?>
