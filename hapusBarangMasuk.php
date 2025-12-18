<?php
session_start();
include "config.php";

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Ambil data barang_masuk
    $q = mysqli_query($conn, "SELECT * FROM barang_masuk WHERE masuk_id=$id");
    $data = mysqli_fetch_assoc($q);

    if ($data) {
        $barang_id = $data['barang_id'];

        // Hapus record barang_masuk
        mysqli_query($conn, "DELETE FROM barang_masuk WHERE masuk_id=$id");
        
        // Sync stok otomatis dari semua transaksi
        syncStokOtomatis($conn, $barang_id);
    }
}

header("Location: barangMasuk.php?msg=deleted");
exit;
?>
