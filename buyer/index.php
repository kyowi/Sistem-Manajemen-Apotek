<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];

$total_trx = $conn->query("SELECT COUNT(*) as count FROM transaksi WHERE pembeli_id = $pembeli_id")->fetch_assoc()['count'];
$resep_pending = $conn->query("SELECT COUNT(*) as count FROM resep WHERE pembeli_id = $pembeli_id AND status = 'pending'")->fetch_assoc()['count'];

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fas fa-home text-primary-green"></i> Dashboard Pembeli</h2>
        <p class="text-muted">Selamat datang, <?php echo htmlspecialchars($_SESSION['nama']); ?>! Cari kebutuhan kesehatan Anda di Apotek Sehat.</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-success shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Total Transaksi</h6>
                        <h3 class="fw-bold mb-0 text-success"><?php echo number_format($total_trx); ?></h3>
                        <a href="transactions.php" class="btn btn-sm btn-outline-success mt-2">Lihat Riwayat</a>
                    </div>
                    <div class="text-success bg-light p-3 rounded-circle">
                        <i class="fas fa-shopping-bag fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-warning shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Resep Menunggu Validasi</h6>
                        <h3 class="fw-bold mb-0 text-warning"><?php echo number_format($resep_pending); ?></h3>
                        <a href="prescription.php" class="btn btn-sm btn-outline-warning mt-2">Cek Status Resep</a>
                    </div>
                    <div class="text-warning bg-light p-3 rounded-circle">
                        <i class="fas fa-file-medical fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 text-center mt-4">
        <h4 class="fw-bold mb-4">Layanan Apotek Sehat</h4>
        <div class="d-flex justify-content-center gap-3">
            <a href="medicines.php" class="btn btn-primary-green btn-lg py-3 px-4 shadow-sm">
                <i class="fas fa-search mb-2 fa-2x d-block"></i> Cari Obat & Stok
            </a>
            <a href="prescription.php" class="btn btn-info text-white btn-lg py-3 px-4 shadow-sm">
                <i class="fas fa-upload mb-2 fa-2x d-block"></i> Upload Resep Dokter
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
