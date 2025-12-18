<?php
session_start();
include "config.php";

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Ambil data barang_keluar
    $q = mysqli_query($conn, "SELECT * FROM barang_keluar WHERE keluar_id=$id");
    $data = mysqli_fetch_assoc($q);

    if ($data) {
        $barang_id = $data['barang_id'];

        // Hapus record barang_keluar
        mysqli_query($conn, "DELETE FROM barang_keluar WHERE keluar_id=$id");
        
        // Sync stok otomatis dari semua transaksi
        syncStokOtomatis($conn, $barang_id);
    }
}

header("Location: barangKeluar.php?msg=deleted");
exit;
?>
