<?php
require_once '../auth/middleware.php';
require_once '../config/database.php';

if (!isset($_GET['id'])) {
    die("ID Transaksi tidak ditemukan.");
}

$id = (int)$_GET['id'];

// Fetch transaction data
$stmt = $conn->prepare("
    SELECT 
        t.*, 
        u.nama AS kasir, 
        p.nama AS pembeli
    FROM transaksi t
    LEFT JOIN users u ON t.kasir_id = u.id
    LEFT JOIN pembeli p_tbl ON t.pembeli_id = p_tbl.id_pembeli
    LEFT JOIN users p ON p_tbl.user_id = p.id
    WHERE t.id_transaksi = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$trans = $stmt->get_result()->fetch_assoc();

if (!$trans) {
    die("Transaksi tidak ditemukan.");
}

// Fetch details
$stmt_det = $conn->prepare("
    SELECT d.*, o.nama_obat
    FROM detail_transaksi d
    JOIN obat o ON d.obat_id = o.id_obat
    WHERE d.transaksi_id = ?
");

$stmt_det->bind_param("i", $id);
$stmt_det->execute();
$details = $stmt_det->get_result();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Pembayaran #<?php echo $id; ?></title>
    <style>
        body {
            font-family: monospace;
            width: 300px;
            margin: 0 auto;
            padding: 20px;
            color: #000;
        }

        .text-center {
            text-align: center;
        }

        .border-bottom {
            border-bottom: 1px dashed #000;
            margin-bottom: 10px;
            padding-bottom: 10px;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
        }

        @media print {
            body {
                width: 100%;
                margin: 0;
                padding: 0;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body onload="window.print()">

<div class="text-center border-bottom">
    <h2>APOTEK SEHAT</h2>
    <p>
        Jl. Merdeka No. 123, Jakarta<br>
        Telp: 021-5551234
    </p>
</div>

<div class="border-bottom">
    <p>
        No Trans: #TRX-<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?><br>

        Tanggal:
        <?php echo date('d-m-Y H:i', strtotime($trans['tanggal'])); ?><br>

        Kasir:
        <?php echo !empty($trans['kasir']) ? htmlspecialchars($trans['kasir']) : 'Online System'; ?><br>

        Pembeli:
        <?php echo !empty($trans['pembeli']) ? htmlspecialchars($trans['pembeli']) : 'Umum'; ?>
    </p>
</div>

<div class="border-bottom">
    <?php while ($d = $details->fetch_assoc()): ?>
        <div class="item-row">
            <span><?php echo htmlspecialchars($d['nama_obat']); ?></span>
        </div>

        <div class="item-row">
            <span>
                <?php echo $d['qty']; ?> x
                <?php echo number_format($d['harga'], 0, ',', '.'); ?>
            </span>

            <span>
                <?php echo number_format($d['subtotal'], 0, ',', '.'); ?>
            </span>
        </div>
    <?php endwhile; ?>
</div>

<div class="border-bottom">
    <div class="total-row">
        <span>TOTAL:</span>
        <span>Rp <?php echo number_format($trans['total'], 0, ',', '.'); ?></span>
    </div>

    <div class="item-row">
        <span>Metode Bayar:</span>
        <span><?php echo htmlspecialchars($trans['metode_bayar']); ?></span>
    </div>
</div>

<div class="text-center">
    <p>
        Terima Kasih<br>
        Semoga Lekas Sembuh
    </p>

    <button class="no-print"
            onclick="window.print()"
            style="padding:5px 15px; margin-top:10px;">
        Cetak Struk
    </button>
</div>

</body>
</html>