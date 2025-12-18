-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2025 at 08:01 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_inventory_new`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `barang_id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `merek_id` int(11) DEFAULT NULL,
  `warna_id` int(11) DEFAULT NULL,
  `ukuran_id` int(11) DEFAULT NULL,
  `satuan_id` int(11) NOT NULL,
  `status_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `harga` int(11) NOT NULL DEFAULT 0,
  `tgl_kadaluarsa` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`barang_id`, `kode_barang`, `nama_barang`, `kategori_id`, `merek_id`, `warna_id`, `ukuran_id`, `satuan_id`, `status_id`, `supplier_id`, `stok`, `harga`, `tgl_kadaluarsa`) VALUES
(1, 'BAH-PAD-0001', 'Semen Padang', 1, 4, NULL, 1, 1, 4, 1, 13, 73000, '2026-12-28'),
(2, 'BAH-CON-0001', 'Semen Conch', 1, 5, NULL, 1, 1, 4, 1, 50, 70000, '2026-07-28'),
(3, 'BAH-PUT-0001', 'Semen Putih', 1, 6, NULL, 2, 1, 4, 2, 40, 135000, '2027-03-28'),
(6, 'PER-PHI-0001', 'Lampu ', 2, 7, 3, 3, 4, 4, 4, 15, 300000, '2026-01-31'),
(7, 'PER-PHI-0002', 'Lampu Bulat', 2, 7, 3, 4, 4, NULL, NULL, 20, 0, NULL),
(8, 'PER-PAN-0001', 'Stopkontak', 2, 8, NULL, NULL, 6, NULL, NULL, 0, 0, NULL),
(9, 'PER-PAR-0001', 'Pipa', 3, 9, NULL, 5, 2, NULL, NULL, 20, 0, NULL),
(10, 'PER-PAR-0002', 'Pipa', 3, 9, NULL, 6, 2, NULL, NULL, 20, 0, NULL),
(11, 'CAT-MOW-0001', 'Cat Tembok', 5, 14, 4, 25, 1, NULL, NULL, 15, 0, NULL),
(12, 'PER-ORT-0001', 'Wastafel', 3, 10, 3, NULL, 6, NULL, NULL, 15, 0, NULL),
(13, 'CAT-MUL-0001', 'Keramik', 5, 17, 4, 27, 5, NULL, NULL, 20, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `barang_keluar`
--

CREATE TABLE `barang_keluar` (
  `keluar_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tgl_keluar` date DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang_keluar`
--

INSERT INTO `barang_keluar` (`keluar_id`, `barang_id`, `user_id`, `tgl_keluar`, `jumlah`, `keterangan`) VALUES
(1, 6, 1, '2025-10-31', 10, 'Tidak Menyala'),
(2, 3, 1, '2025-10-30', 10, 'dijual'),
(3, 6, 1, '2025-11-20', 5, 'Tidak Menyala'),
(4, 6, 1, '2025-11-20', 30, 'Tidak Menyala'),
(5, 11, 1, '2025-11-24', 5, 'dijual'),
(6, 12, 1, '2025-11-24', 5, 'dijual'),
(7, 13, 1, '2025-12-04', 20, 'dijual');

--
-- Triggers `barang_keluar`
--
DELIMITER $$
CREATE TRIGGER `trg_barang_keluar_after_insert` AFTER INSERT ON `barang_keluar` FOR EACH ROW BEGIN
    UPDATE barang
    SET stok = 
        (SELECT IFNULL(SUM(jumlah),0) FROM barang_masuk WHERE barang_id = NEW.barang_id)
        - (SELECT IFNULL(SUM(jumlah),0) FROM barang_keluar WHERE barang_id = NEW.barang_id)
        + (SELECT IFNULL(SUM(selisih),0) FROM stok_opname WHERE barang_id = NEW.barang_id)
    WHERE barang_id = NEW.barang_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `barang_masuk`
--

CREATE TABLE `barang_masuk` (
  `masuk_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `status_id` int(11) DEFAULT NULL,
  `harga` int(11) DEFAULT 0,
  `tgl_kadaluarsa` date DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `tgl_masuk` date DEFAULT NULL,
  `jumlah` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang_masuk`
--

INSERT INTO `barang_masuk` (`masuk_id`, `barang_id`, `supplier_id`, `status_id`, `harga`, `tgl_kadaluarsa`, `user_id`, `tgl_masuk`, `jumlah`) VALUES
(1, 6, 4, NULL, 0, NULL, 1, '2025-10-30', 50),
(2, 3, 2, NULL, 0, NULL, 1, '2025-10-30', 50),
(3, 1, 1, NULL, 0, NULL, 1, '2025-10-30', 50),
(4, 2, 1, NULL, 0, NULL, 1, '2025-10-30', 50),
(5, 6, 1, 4, 20000, '2025-11-21', 1, '2025-11-20', 20),
(6, 7, 2, 4, 20000, '2025-11-21', 1, '2025-11-21', 15),
(7, 9, 4, 4, 15000, NULL, 1, '2025-11-21', 20),
(8, 10, 1, 4, 15000, NULL, 1, '2025-11-21', 20),
(9, 11, 4, 4, 120000, '2025-11-24', 1, '2025-11-24', 20),
(10, 12, 4, 4, 200000, '2025-11-25', 1, '2025-11-24', 20),
(11, 13, 1, 4, 50000, '2025-12-04', 1, '2025-12-04', 50);

--
-- Triggers `barang_masuk`
--
DELIMITER $$
CREATE TRIGGER `trg_barang_masuk_after_insert` AFTER INSERT ON `barang_masuk` FOR EACH ROW BEGIN
    UPDATE barang
    SET stok = 
        (SELECT IFNULL(SUM(jumlah),0) FROM barang_masuk WHERE barang_id = NEW.barang_id)
        - (SELECT IFNULL(SUM(jumlah),0) FROM barang_keluar WHERE barang_id = NEW.barang_id)
        + (SELECT IFNULL(SUM(selisih),0) FROM stok_opname WHERE barang_id = NEW.barang_id)
    WHERE barang_id = NEW.barang_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `kategori_id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`kategori_id`, `nama_kategori`) VALUES
(1, 'Bahan Bangunan'),
(2, 'Perlengkapan Listrik'),
(3, 'Perlengkapan Sanitasi'),
(4, 'Perlengkapan Pengencang'),
(5, 'Cat dan Dekorasi'),
(6, 'Perkakas dan Peralatan');

-- --------------------------------------------------------

--
-- Table structure for table `logtindakanowner`
--

CREATE TABLE `logtindakanowner` (
  `log_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `jenis_peringatan` enum('Kadaluarsa','Slow_Moving') NOT NULL,
  `tindakan` varchar(100) NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reminder_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logtindakanowner`
--

INSERT INTO `logtindakanowner` (`log_id`, `barang_id`, `user_id`, `jenis_peringatan`, `tindakan`, `catatan`, `created_at`, `reminder_date`) VALUES
(1, 7, 3, 'Kadaluarsa', 'Stop_Pembelian', 'ke tb jayaa', '2025-11-22 10:16:28', '2025-11-22'),
(2, 7, 3, 'Kadaluarsa', '', 'ke tb jaya', '2025-11-22 10:16:54', '2025-11-23'),
(3, 7, 3, 'Slow_Moving', '', '', '2025-11-22 10:17:18', NULL),
(4, 12, 3, 'Kadaluarsa', 'Retur', 'Retur Supplier ABCD', '2025-11-24 18:21:46', '2025-11-27'),
(6, 6, 3, 'Kadaluarsa', 'Retur', 'Retur ke toko aan', '2025-12-03 22:41:47', '2025-12-04'),
(7, 13, 3, 'Kadaluarsa', 'Retur', 'Retur Ke Suplier abc', '2025-12-04 12:17:17', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `merek`
--

CREATE TABLE `merek` (
  `merek_id` int(11) NOT NULL,
  `nama_merek` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `merek`
--

INSERT INTO `merek` (`merek_id`, `nama_merek`) VALUES
(4, 'Padang'),
(5, 'Conch'),
(6, 'Putih'),
(7, 'Philips'),
(8, 'Panasonik'),
(9, 'Paralon'),
(10, 'Orta'),
(11, 'Avena'),
(12, 'Volk'),
(13, 'Avian'),
(14, 'Mowilex'),
(15, 'Kuda Terbang'),
(16, 'Platone'),
(17, 'Mulia'),
(18, 'Platinum'),
(19, 'ACE'),
(20, 'Prima');

-- --------------------------------------------------------

--
-- Table structure for table `retur`
--

CREATE TABLE `retur` (
  `retur_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `kode_retur` varchar(50) NOT NULL,
  `tanggal_retur` date NOT NULL,
  `jumlah` int(11) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `status_retur` enum('pending','diproses','selesai') NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `retur`
--

INSERT INTO `retur` (`retur_id`, `barang_id`, `kode_retur`, `tanggal_retur`, `jumlah`, `keterangan`, `status_retur`, `supplier_id`, `user_id`) VALUES
(1, 6, 'RET-20251203-6', '2025-12-03', 35, 'Retur otomatis - Barang kadaluarsa', 'pending', NULL, 3),
(5, 12, 'RET-20251124-0012', '2025-11-24', 5, 'Pecah', 'pending', 1, 1),
(6, 13, 'RET-20251204-0013', '2025-12-04', 5, 'Pecah', 'pending', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `satuan`
--

CREATE TABLE `satuan` (
  `satuan_id` int(11) NOT NULL,
  `nama_satuan` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `satuan`
--

INSERT INTO `satuan` (`satuan_id`, `nama_satuan`) VALUES
(1, 'KG'),
(2, 'Inch'),
(3, 'Ons'),
(4, 'Watt'),
(5, 'CM'),
(6, 'PCS');

-- --------------------------------------------------------

--
-- Table structure for table `status_barang`
--

CREATE TABLE `status_barang` (
  `status_id` int(11) NOT NULL,
  `nama_status` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status_barang`
--

INSERT INTO `status_barang` (`status_id`, `nama_status`) VALUES
(1, 'Slow Moving'),
(2, 'Retur'),
(3, 'Kadaluarsa'),
(4, 'Aman');

-- --------------------------------------------------------

--
-- Table structure for table `stok_opname`
--

CREATE TABLE `stok_opname` (
  `opname_id` int(11) NOT NULL,
  `barang_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `stok_sistem` int(11) NOT NULL,
  `stok_fisik` int(11) NOT NULL,
  `selisih` int(11) NOT NULL,
  `tanggal_opname` date NOT NULL,
  `status_validasi` varchar(20) DEFAULT NULL COMMENT 'disetujui, ditolak, atau NULL (pending)',
  `catatan` text DEFAULT NULL,
  `tanggal_validasi` datetime DEFAULT NULL,
  `user_validasi` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stok_opname`
--

INSERT INTO `stok_opname` (`opname_id`, `barang_id`, `user_id`, `stok_sistem`, `stok_fisik`, `selisih`, `tanggal_opname`, `status_validasi`, `catatan`, `tanggal_validasi`, `user_validasi`) VALUES
(2, 6, 2, 30, 40, 10, '2025-10-30', 'disetujui', 'bagus', '2025-11-21 01:05:10', 3),
(3, 8, 2, 0, 10, 10, '2025-11-22', 'disetujui', NULL, '2025-11-22 10:15:51', 3),
(4, 12, 2, 10, 15, 5, '2025-11-24', 'disetujui', NULL, '2025-11-24 18:20:14', 3),
(5, 1, 2, 50, 13, -37, '2025-12-03', 'disetujui', NULL, '2025-12-03 22:45:33', 3),
(6, 13, 2, 25, 20, -5, '2025-12-04', 'disetujui', NULL, '2025-12-04 12:12:29', 3),
(7, 6, 2, 0, 15, 15, '2025-12-16', 'disetujui', NULL, '2025-12-16 16:05:19', 3),
(8, 7, 2, 15, 20, 5, '2025-12-16', 'disetujui', NULL, '2025-12-16 19:08:18', 3);

--
-- Triggers `stok_opname`
--
DELIMITER $$
CREATE TRIGGER `trg_stok_opname_after_insert` AFTER INSERT ON `stok_opname` FOR EACH ROW BEGIN
    UPDATE barang
    SET stok = 
        (SELECT IFNULL(SUM(jumlah),0) FROM barang_masuk WHERE barang_id = NEW.barang_id)
        - (SELECT IFNULL(SUM(jumlah),0) FROM barang_keluar WHERE barang_id = NEW.barang_id)
        + (SELECT IFNULL(SUM(selisih),0) FROM stok_opname WHERE barang_id = NEW.barang_id)
    WHERE barang_id = NEW.barang_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `supplier_id` int(11) NOT NULL,
  `nama_supplier` varchar(100) NOT NULL,
  `alamat` varchar(200) DEFAULT NULL,
  `no_telp` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`supplier_id`, `nama_supplier`, `alamat`, `no_telp`) VALUES
(1, 'TB Maju ', 'JL. Koba', '031-11223344'),
(2, 'UD Berkah Jaya', 'Jl. Ahmad Yani No. 67, Pangkalpinang', '031-11223345'),
(4, 'CV Sejahtera', 'Jl. Gatot Subroto No. 45, Pangkalpinang', '022-87654328');

-- --------------------------------------------------------

--
-- Table structure for table `ukuran`
--

CREATE TABLE `ukuran` (
  `ukuran_id` int(11) NOT NULL,
  `nama_ukuran` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ukuran`
--

INSERT INTO `ukuran` (`ukuran_id`, `nama_ukuran`) VALUES
(1, '50'),
(2, '40'),
(3, '7'),
(4, '9'),
(5, '1/2'),
(6, '3/4'),
(7, '1'),
(8, '2'),
(9, '3'),
(10, '3 1/2'),
(11, '4'),
(12, '5'),
(13, '6'),
(14, '8'),
(15, '10'),
(16, '11'),
(17, '12'),
(18, '13'),
(19, '14'),
(20, '15'),
(21, '16'),
(22, '17'),
(23, '18'),
(24, '2,5'),
(25, '20'),
(26, '25x40'),
(27, '40x40'),
(28, '50x50'),
(29, '60x60');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `role` enum('Admin','Gudang','Pemilik') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$BamwQWBne7hDBmY3wye6bO8JKRr430FSPCGgoYkSXRz5TxwHI58L.', 'Admin'),
(2, 'gudang', '$2y$10$UT8n/zOwa.QNlPSY2MBq/.8ZxSyur7OjxKOdMEGOjHEa/CMphDGQO', 'Gudang'),
(3, 'pemilik', '$2y$10$l8R4Rmb8uwWkRkc7gdPA7OuOCowl3XWu5foe4e1vus4l5QK3OtIk6', 'Pemilik');

-- --------------------------------------------------------

--
-- Table structure for table `warna`
--

CREATE TABLE `warna` (
  `warna_id` int(11) NOT NULL,
  `nama_warna` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `warna`
--

INSERT INTO `warna` (`warna_id`, `nama_warna`) VALUES
(1, 'Maroon'),
(2, 'Biru'),
(3, 'Putih'),
(4, 'Pink'),
(5, 'Merah');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`barang_id`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `kategori_id` (`kategori_id`),
  ADD KEY `merek_id` (`merek_id`),
  ADD KEY `warna_id` (`warna_id`),
  ADD KEY `ukuran_id` (`ukuran_id`),
  ADD KEY `satuan_id` (`satuan_id`),
  ADD KEY `status_id` (`status_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `barang_keluar`
--
ALTER TABLE `barang_keluar`
  ADD PRIMARY KEY (`keluar_id`),
  ADD KEY `barang_id` (`barang_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `barang_masuk`
--
ALTER TABLE `barang_masuk`
  ADD PRIMARY KEY (`masuk_id`),
  ADD KEY `barang_id` (`barang_id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_barang_masuk_status` (`status_id`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`kategori_id`);

--
-- Indexes for table `logtindakanowner`
--
ALTER TABLE `logtindakanowner`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `barang_id` (`barang_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `merek`
--
ALTER TABLE `merek`
  ADD PRIMARY KEY (`merek_id`);

--
-- Indexes for table `retur`
--
ALTER TABLE `retur`
  ADD PRIMARY KEY (`retur_id`),
  ADD UNIQUE KEY `kode_retur` (`kode_retur`),
  ADD KEY `barang_id` (`barang_id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `satuan`
--
ALTER TABLE `satuan`
  ADD PRIMARY KEY (`satuan_id`);

--
-- Indexes for table `status_barang`
--
ALTER TABLE `status_barang`
  ADD PRIMARY KEY (`status_id`);

--
-- Indexes for table `stok_opname`
--
ALTER TABLE `stok_opname`
  ADD PRIMARY KEY (`opname_id`),
  ADD KEY `barang_id` (`barang_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `ukuran`
--
ALTER TABLE `ukuran`
  ADD PRIMARY KEY (`ukuran_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `warna`
--
ALTER TABLE `warna`
  ADD PRIMARY KEY (`warna_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `barang_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `barang_keluar`
--
ALTER TABLE `barang_keluar`
  MODIFY `keluar_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `barang_masuk`
--
ALTER TABLE `barang_masuk`
  MODIFY `masuk_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `kategori_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `logtindakanowner`
--
ALTER TABLE `logtindakanowner`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `merek`
--
ALTER TABLE `merek`
  MODIFY `merek_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `retur`
--
ALTER TABLE `retur`
  MODIFY `retur_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `satuan`
--
ALTER TABLE `satuan`
  MODIFY `satuan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `status_barang`
--
ALTER TABLE `status_barang`
  MODIFY `status_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `stok_opname`
--
ALTER TABLE `stok_opname`
  MODIFY `opname_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ukuran`
--
ALTER TABLE `ukuran`
  MODIFY `ukuran_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `warna`
--
ALTER TABLE `warna`
  MODIFY `warna_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`kategori_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_ibfk_2` FOREIGN KEY (`merek_id`) REFERENCES `merek` (`merek_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_ibfk_3` FOREIGN KEY (`warna_id`) REFERENCES `warna` (`warna_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_ibfk_4` FOREIGN KEY (`ukuran_id`) REFERENCES `ukuran` (`ukuran_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_ibfk_5` FOREIGN KEY (`satuan_id`) REFERENCES `satuan` (`satuan_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_ibfk_6` FOREIGN KEY (`status_id`) REFERENCES `status_barang` (`status_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_ibfk_7` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`supplier_id`) ON UPDATE CASCADE;

--
-- Constraints for table `barang_keluar`
--
ALTER TABLE `barang_keluar`
  ADD CONSTRAINT `barang_keluar_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_keluar_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `barang_masuk`
--
ALTER TABLE `barang_masuk`
  ADD CONSTRAINT `barang_masuk_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_masuk_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`supplier_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `barang_masuk_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_barang_masuk_status` FOREIGN KEY (`status_id`) REFERENCES `status_barang` (`status_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `logtindakanowner`
--
ALTER TABLE `logtindakanowner`
  ADD CONSTRAINT `logtindakanowner_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`),
  ADD CONSTRAINT `logtindakanowner_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `retur`
--
ALTER TABLE `retur`
  ADD CONSTRAINT `retur_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `retur_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `retur_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `stok_opname`
--
ALTER TABLE `stok_opname`
  ADD CONSTRAINT `stok_opname_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `stok_opname_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
