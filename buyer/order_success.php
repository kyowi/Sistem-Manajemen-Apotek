<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$trans_id   = (int)$_GET['id'];
$type       = $_GET['type'] ?? 'normal'; // 'normal' or 'prescription'
$user_id    = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];

// Verify transaction belongs to this buyer
$stmt = $conn->prepare("SELECT * FROM transaksi WHERE id_transaksi = ? AND pembeli_id = ?");
$stmt->bind_param("ii", $trans_id, $pembeli_id);
$stmt->execute();
$trans = $stmt->get_result()->fetch_assoc();

if (!$trans) {
    die("Transaksi tidak ditemukan atau Anda tidak memiliki akses.");
}

$is_prescription = ($type === 'prescription' || !empty($trans['resep_id']));

include '../includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6 text-center">

        <div class="mb-4">
            <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
        </div>

        <?php if ($is_prescription): ?>
            <h2 class="fw-bold mt-2">Penebusan Resep Berhasil!</h2>
            <p class="text-muted fs-6">Pesanan resep Anda telah terdaftar. Silakan datang ke apotek untuk mengambil obat dan menyelesaikan pembayaran di kasir.</p>
        <?php else: ?>
            <h2 class="fw-bold mt-2">Pesanan Berhasil!</h2>
            <p class="text-muted fs-5">Terima kasih telah berbelanja di Apotek Sehat.</p>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mt-4 text-start">
            <div class="card-body p-4 bg-light rounded">
                <h5 class="fw-bold border-bottom pb-2 mb-3">Detail Transaksi</h5>
                <p class="mb-1"><strong>Nomor Pesanan:</strong> <span class="text-primary-green">#TRX-<?php echo str_pad($trans_id, 5, '0', STR_PAD_LEFT); ?></span></p>
                <p class="mb-1"><strong>Tanggal:</strong> <?php echo date('d M Y H:i', strtotime($trans['tanggal'])); ?></p>
                <p class="mb-1"><strong>Metode Pembayaran:</strong> <?php echo htmlspecialchars($trans['metode_bayar']); ?></p>

                <?php if ($is_prescription): ?>
                    <p class="mb-1"><strong>Total:</strong> <span class="text-muted fst-italic">Diselesaikan di kasir</span></p>
                    <div class="mt-3">
                        <span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Menunggu Konfirmasi Kasir</span>
                    </div>
                    <div class="alert alert-info mt-3 py-2 mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <small>Silakan tunjukkan nomor pesanan ini kepada kasir saat pengambilan obat.</small>
                    </div>
                <?php else: ?>
                    <p class="mb-1"><strong>Total:</strong> <span class="text-primary-green fw-bold fs-5">Rp <?php echo number_format($trans['total'], 0, ',', '.'); ?></span></p>
                    <p class="mb-0 mt-3"><span class="badge bg-success"><i class="fas fa-check"></i> Pembayaran Lunas</span></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-4 d-flex justify-content-center gap-3 flex-wrap">
            <a href="transactions.php" class="btn btn-outline-secondary py-2 px-4">
                <i class="fas fa-history me-1"></i> Riwayat Transaksi
            </a>
            <?php if (!$is_prescription): ?>
                <a href="../cashier/receipt.php?id=<?php echo $trans_id; ?>" target="_blank" class="btn btn-primary-green py-2 px-4">
                    <i class="fas fa-file-invoice me-1"></i> Cetak Invoice
                </a>
            <?php endif; ?>
            <a href="prescription.php" class="btn btn-outline-primary py-2 px-4">
                <i class="fas fa-file-prescription me-1"></i> Resep Saya
            </a>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
