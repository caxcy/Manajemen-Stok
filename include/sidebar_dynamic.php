<?php
// Sidebar Dinamis berdasarkan Role
// File ini bisa digunakan oleh semua role (Admin, Owner, Staff)
// Sidebar akan otomatis menyesuaikan menu berdasarkan $_SESSION['role']

$active_page = isset($active_page) ? $active_page : 'dashboard';
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// Deteksi path relatif berdasarkan lokasi file yang memanggil sidebar
// Gunakan $_SERVER['SCRIPT_FILENAME'] untuk mendapatkan lokasi file yang sedang diakses
$current_file = $_SERVER['SCRIPT_FILENAME'] ?? '';
$current_dir = dirname($current_file);

// Deteksi apakah file yang sedang diakses ada di subfolder
$is_in_staff_folder = (strpos($current_dir, DIRECTORY_SEPARATOR . 'STAFF') !== false || strpos($current_dir, '/STAFF') !== false);
$is_in_admin_folder = (strpos($current_dir, DIRECTORY_SEPARATOR . 'ADMIN') !== false || strpos($current_dir, '/ADMIN') !== false);
$is_in_owner_folder = (strpos($current_dir, DIRECTORY_SEPARATOR . 'OWNER') !== false || strpos($current_dir, '/OWNER') !== false);

// Jika file yang sedang diakses ada di subfolder (STAFF/, ADMIN/, OWNER/)
// Maka base_path adalah '../' untuk kembali ke root
// Jika file ada di root, base_path adalah ''
if ($is_in_staff_folder || $is_in_admin_folder || $is_in_owner_folder) {
    $base_path = '../';
} else {
    $base_path = '';
}
?>

<!-- Sidebar -->
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
  <!-- Sidebar Brand -->
  <div class="sidebar-brand">
    <?php if ($user_role == 'admin'): ?>
      <a href="<?= $base_path ?>dashboardAdmin.php" class="brand-link">
        <span class="brand-text fw-light">Inventori Admin</span>
      </a>
    <?php elseif ($user_role == 'pemilik'): ?>
      <a href="<?= $base_path ?>dashboardOwner.php" class="brand-link">
        <span class="brand-text fw-light">Inventori Owner</span>
      </a>
    <?php else: // gudang/staff ?>
      <a href="<?= $base_path ?>dashboardStaff.php" class="brand-link">
        <span class="brand-text fw-light">Inventori Staff</span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Sidebar Wrapper -->
  <div class="sidebar-wrapper">
    <nav class="mt-2">
      <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" aria-label="Main navigation" data-accordion="false">

        <?php if ($user_role == 'admin'): ?>
          <!-- ========== MENU ADMIN ========== -->
          <!-- Dashboard -->
          <li class="nav-item">
            <a href="<?= $base_path ?>dashboardAdmin.php" class="nav-link <?= $active_page == 'dashboard' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-speedometer"></i>
              <p>Dashboard</p>
            </a>
          </li>

          <!-- Data Master -->
          <li class="nav-item <?= in_array($active_page, ['barang', 'kategori', 'merek', 'warna', 'ukuran', 'satuan', 'status', 'supplier', 'user']) ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-database"></i>
              <p>Data Master <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="<?= $base_path ?>barangList.php" class="nav-link <?= $active_page == 'barang' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Barang</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>kategoriList.php" class="nav-link <?= $active_page == 'kategori' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Kategori</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>merekList.php" class="nav-link <?= $active_page == 'merek' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Merek</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>warnaList.php" class="nav-link <?= $active_page == 'warna' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Warna</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>ukuranList.php" class="nav-link <?= $active_page == 'ukuran' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Ukuran</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>satuanList.php" class="nav-link <?= $active_page == 'satuan' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Satuan</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>statusList.php" class="nav-link <?= $active_page == 'status' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Status Barang</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>supplierList.php" class="nav-link <?= $active_page == 'supplier' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Supplier</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>userList.php" class="nav-link <?= $active_page == 'user' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Kelola User</p></a></li>
            </ul>
          </li>

          <!-- Daftar Barang Lengkap -->
          <li class="nav-item">
            <a href="<?= $base_path ?>daftarBarangLengkap.php" class="nav-link <?= $active_page == 'daftarBarangLengkap' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-list-ul"></i>
              <p>Daftar Barang Lengkap</p>
            </a>
          </li>

          <!-- Transaksi -->
          <li class="nav-item <?= in_array($active_page, ['barangMasuk', 'barangKeluar', 'retur']) ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-arrow-left-right"></i>
              <p>Transaksi <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="<?= $base_path ?>barangMasuk.php" class="nav-link <?= $active_page == 'barangMasuk' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Barang Masuk</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>barangKeluar.php" class="nav-link <?= $active_page == 'barangKeluar' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Barang Keluar</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>returBarang.php" class="nav-link <?= $active_page == 'retur' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Retur Barang</p></a></li>
            </ul>
          </li>

          <!-- Laporan -->
          <li class="nav-item <?= in_array($active_page, ['laporanStok', 'laporanTransaksi']) ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-file-earmark-text"></i>
              <p>Laporan <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="<?= $base_path ?>laporanStok.php" class="nav-link <?= $active_page == 'laporanStok' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Laporan Stok</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>laporanTransaksi.php" class="nav-link <?= $active_page == 'laporanTransaksi' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Laporan Transaksi</p></a></li>
            </ul>
          </li>

          <!-- Notifikasi -->
          <li class="nav-item">
            <a href="<?= $base_path ?>notifikasiAdmin.php" class="nav-link <?= $active_page == 'notifikasi' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-bell"></i>
              <p>Notifikasi</p>
            </a>
          </li>

        <?php elseif ($user_role == 'pemilik'): ?>
          <!-- ========== MENU OWNER ========== -->
          <!-- Dashboard -->
          <li class="nav-item">
            <a href="<?= $base_path ?>dashboardOwner.php" class="nav-link <?= $active_page == 'dashboard' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-speedometer"></i>
              <p>Dashboard</p>
            </a>
          </li>

          <!-- Daftar Barang -->
          <li class="nav-item">
            <a href="<?= $base_path ?>barangListOwner.php" class="nav-link <?= $active_page == 'barang' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-box"></i>
              <p>Daftar Barang</p>
            </a>
          </li>

          <!-- Validasi Stok Opname -->
          <li class="nav-item">
            <a href="<?= $base_path ?>OWNER/validasi.php" class="nav-link <?= $active_page == 'validasi' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-clipboard-check"></i>
              <p>Validasi Stok Opname</p>
            </a>
          </li>

          <!-- Notifikasi -->
          <li class="nav-item">
            <a href="<?= $base_path ?>notifikasi.php" class="nav-link <?= $active_page == 'notifikasi' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-bell"></i>
              <p>Notifikasi</p>
            </a>
          </li>

          <!-- Laporan -->
          <li class="nav-item <?= in_array($active_page, ['laporanStok', 'laporanTransaksi', 'laporanRetur', 'laporanOpname']) ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-file-earmark-text"></i>
              <p>Laporan <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="<?= $base_path ?>laporanStok.php" class="nav-link <?= $active_page == 'laporanStok' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Laporan Stok</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>laporanTransaksi.php" class="nav-link <?= $active_page == 'laporanTransaksi' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Laporan Transaksi</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>laporanRetur.php" class="nav-link <?= $active_page == 'laporanRetur' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Laporan Retur</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>laporanOpname.php" class="nav-link <?= $active_page == 'laporanOpname' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Laporan Opname</p></a></li>
            </ul>
          </li>

        <?php else: // gudang/staff ?>
          <!-- ========== MENU STAFF ========== -->
          <!-- Dashboard -->
          <li class="nav-item">
            <a href="<?= $base_path ?>dashboardStaff.php" class="nav-link <?= $active_page == 'dashboard' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-speedometer"></i>
              <p>Dashboard</p>
            </a>
          </li>

          <!-- Data Barang -->
          <li class="nav-item <?= $active_page == 'infoStok' ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-box-seam"></i>
              <p>Data Barang <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="<?= $base_path ?>barangGudang.php" class="nav-link <?= $active_page == 'infoStok' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Info Stok & Cari Barang</p></a></li>
            </ul>
          </li>

          <!-- Transaksi -->
          <li class="nav-item <?= in_array($active_page, ['barangMasuk', 'barangKeluar']) ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-arrow-left-right"></i>
              <p>Transaksi <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <?php if ($is_in_staff_folder): ?>
                <!-- Jika dipanggil dari STAFF/, path relatif ke file di folder yang sama -->
                <li class="nav-item"><a href="barangMasukStaff.php" class="nav-link <?= $active_page == 'barangMasuk' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Barang Masuk</p></a></li>
                <li class="nav-item"><a href="barangKeluarStaff.php" class="nav-link <?= $active_page == 'barangKeluar' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Barang Keluar</p></a></li>
              <?php else: ?>
                <!-- Jika dipanggil dari root, path ke STAFF/ -->
                <li class="nav-item"><a href="STAFF/barangMasukStaff.php" class="nav-link <?= $active_page == 'barangMasuk' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Barang Masuk</p></a></li>
                <li class="nav-item"><a href="STAFF/barangKeluarStaff.php" class="nav-link <?= $active_page == 'barangKeluar' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Barang Keluar</p></a></li>
              <?php endif; ?>
            </ul>
          </li>

          <!-- Stok Opname -->
          <li class="nav-item <?= in_array($active_page, ['stokOpnameInput', 'stokOpnameList']) ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-clipboard-check"></i>
              <p>Stok Opname <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="<?= $base_path ?>stokOpnameInput.php" class="nav-link <?= $active_page == 'stokOpnameInput' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Input Stok Opname</p></a></li>
              <li class="nav-item"><a href="<?= $base_path ?>stokOpnameList.php" class="nav-link <?= $active_page == 'stokOpnameList' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>List Stok Opname</p></a></li>
            </ul>
          </li>

        <?php endif; ?>

      </ul>
    </nav>
  </div>
</aside>
<!-- End Sidebar -->

