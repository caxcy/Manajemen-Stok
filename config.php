<?php
// Konfigurasi Database
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'db_inventory_new';

// Membuat koneksi
$conn = mysqli_connect($host, $username, $password, $database);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

/**
 * Fungsi untuk sync stok otomatis berdasarkan semua transaksi
 * Menghitung ulang stok dari: SUM(barang_masuk) - SUM(barang_keluar) - SUM(retur) + SUM(selisih stok_opname yang sudah divalidasi)
 * 
 * @param mysqli $conn Koneksi database
 * @param int|null $barang_id ID barang yang akan di-sync (null untuk sync semua barang)
 * @return bool True jika berhasil, False jika gagal
 */
function syncStokOtomatis($conn, $barang_id = null) {
    // Cek apakah kolom status_validasi ada di stok_opname
    $check_col = mysqli_query($conn, "SHOW COLUMNS FROM stok_opname LIKE 'status_validasi'");
    $has_status_col = mysqli_num_rows($check_col) > 0;
    
    if ($barang_id !== null) {
        // Sync stok untuk satu barang saja
        $barang_id = intval($barang_id);
        
        // Hitung total masuk
        $q_masuk = mysqli_query($conn, "SELECT IFNULL(SUM(jumlah), 0) as total FROM barang_masuk WHERE barang_id = $barang_id");
        $r_masuk = mysqli_fetch_assoc($q_masuk);
        $total_masuk = floatval($r_masuk['total']);
        
        // Hitung total keluar
        $q_keluar = mysqli_query($conn, "SELECT IFNULL(SUM(jumlah), 0) as total FROM barang_keluar WHERE barang_id = $barang_id");
        $r_keluar = mysqli_fetch_assoc($q_keluar);
        $total_keluar = floatval($r_keluar['total']);
        
        // Hitung total retur (retur mengurangi stok)
        $q_retur = mysqli_query($conn, "SELECT IFNULL(SUM(jumlah), 0) as total FROM retur WHERE barang_id = $barang_id");
        $r_retur = mysqli_fetch_assoc($q_retur);
        $total_retur = floatval($r_retur['total']);
        
        // Hitung total selisih stok_opname
        if ($has_status_col) {
            // Hanya hitung stok_opname yang sudah divalidasi (status_validasi = 'disetujui' atau 'approved')
            $q_opname = mysqli_query($conn, "SELECT IFNULL(SUM(selisih), 0) as total FROM stok_opname WHERE barang_id = $barang_id AND (LOWER(status_validasi) = 'disetujui' OR LOWER(status_validasi) = 'approved')");
        } else {
            // Jika tidak ada kolom status_validasi, hitung semua stok_opname
            $q_opname = mysqli_query($conn, "SELECT IFNULL(SUM(selisih), 0) as total FROM stok_opname WHERE barang_id = $barang_id");
        }
        $r_opname = mysqli_fetch_assoc($q_opname);
        $total_opname = floatval($r_opname['total']);
        
        // Hitung stok baru: masuk - keluar - retur + selisih opname
        $stok_baru = $total_masuk - $total_keluar - $total_retur + $total_opname;
        
        // Update stok di tabel barang
        $update = mysqli_query($conn, "UPDATE barang SET stok = $stok_baru WHERE barang_id = $barang_id");
        
        return $update !== false;
    } else {
        // Sync stok untuk semua barang
        $q_barang = mysqli_query($conn, "SELECT barang_id FROM barang");
        $success = true;
        
        while ($row = mysqli_fetch_assoc($q_barang)) {
            if (!syncStokOtomatis($conn, $row['barang_id'])) {
                $success = false;
            }
        }
        
        return $success;
    }
}
?>