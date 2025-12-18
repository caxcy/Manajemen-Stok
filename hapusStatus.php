<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($conn, "DELETE FROM statusbarang WHERE status_id=$id");
}
header("Location: statusList.php?msg=deleted");
exit;
?>
