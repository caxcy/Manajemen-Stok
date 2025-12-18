<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: barangMasuk.php");
    exit;
}

// Ambil data barang masuk
$query = "
    SELECT bm.*, b.nama_barang, b.kode_barang, s.nama_supplier, s.alamat, s.no_telp,
           sb.nama_status, u.username
    FROM barang_masuk bm
    JOIN barang b ON bm.barang_id = b.barang_id
    JOIN supplier s ON bm.supplier_id = s.supplier_id
    LEFT JOIN status_barang sb ON bm.status_id = sb.status_id
    JOIN users u ON bm.user_id = u.user_id
    WHERE bm.masuk_id = $id
";

$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: barangMasuk.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Receipt Barang Masuk #<?= $id ?></title>
  <style>
    @media print {
      body { margin: 0; padding: 20px; }
      .no-print { display: none; }
    }
    body {
      font-family: Arial, sans-serif;
      max-width: 400px;
      margin: 20px auto;
      padding: 20px;
      border: 1px solid #ddd;
    }
    .header {
      text-align: center;
      border-bottom: 2px solid #000;
      padding-bottom: 10px;
      margin-bottom: 20px;
    }
    .info {
      margin-bottom: 15px;
    }
    .info strong {
      display: inline-block;
      width: 120px;
    }
    .footer {
      margin-top: 30px;
      padding-top: 10px;
      border-top: 1px solid #ddd;
      text-align: center;
      font-size: 12px;
    }
  </style>
</head>
<body>
  <div class="header">
    <h2>RECEIPT BARANG MASUK</h2>
    <p>ID Transaksi: #<?= $data['masuk_id'] ?></p>
  </div>

  <div class="info">
    <strong>Tanggal:</strong> <?= date('d-m-Y', strtotime($data['tgl_masuk'])) ?><br>
    <strong>Kode Barang:</strong> <?= $data['kode_barang'] ?><br>
    <strong>Nama Barang:</strong> <?= $data['nama_barang'] ?><br>
    <strong>Jumlah:</strong> <?= $data['jumlah'] ?><br>
    <strong>Supplier:</strong> <?= $data['nama_supplier'] ?><br>
    <?php if ($data['nama_status']): ?>
    <strong>Status:</strong> <?= $data['nama_status'] ?><br>
    <?php endif; ?>
    <?php if ($data['harga'] > 0): ?>
    <strong>Harga Per Unit:</strong> Rp <?= number_format($data['harga'], 0, ',', '.') ?><br>
    <?php endif; ?>
    <?php if ($data['tgl_kadaluarsa']): ?>
    <strong>Tgl Kadaluarsa:</strong> <?= date('d-m-Y', strtotime($data['tgl_kadaluarsa'])) ?><br>
    <?php endif; ?>
    <strong>Input Oleh:</strong> <?= $data['username'] ?><br>
  </div>

  <div class="footer">
    <p>Terima kasih atas kepercayaan Anda</p>
    <p><?= date('d-m-Y H:i:s') ?></p>
  </div>

  <div class="no-print" style="text-align: center; margin-top: 20px;">
    <button onclick="window.print()" class="btn btn-primary">Print</button>
    <button onclick="window.close()" class="btn btn-secondary">Tutup</button>
  </div>

  <script>
    window.onload = function() {
      window.print();
    }
  </script>
</body>
</html>






