<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include "config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: barangKeluar.php");
    exit;
}

// Ambil data barang keluar
$query = "
    SELECT bk.*, b.nama_barang, b.kode_barang, u.username
    FROM barang_keluar bk
    JOIN barang b ON bk.barang_id = b.barang_id
    JOIN users u ON bk.user_id = u.user_id
    WHERE bk.keluar_id = $id
";

$result = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: barangKeluar.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Receipt Barang Keluar #<?= $id ?></title>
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
    <h2>RECEIPT BARANG KELUAR</h2>
    <p>ID Transaksi: #<?= $data['keluar_id'] ?></p>
  </div>

  <div class="info">
    <strong>Tanggal:</strong> <?= date('d-m-Y', strtotime($data['tgl_keluar'])) ?><br>
    <strong>Kode Barang:</strong> <?= $data['kode_barang'] ?><br>
    <strong>Nama Barang:</strong> <?= $data['nama_barang'] ?><br>
    <strong>Jumlah:</strong> <?= $data['jumlah'] ?><br>
    <?php if ($data['keterangan']): ?>
    <strong>Keterangan:</strong> <?= $data['keterangan'] ?><br>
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






