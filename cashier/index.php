<?php
require_once '../auth/middleware.php';
checkRole(['cashier']);
require_once '../config/database.php';

$today = date('Y-m-d');
$kasir_id = $_SESSION['user_id'];

// Cards Data
$today_transactions = $conn->query("SELECT COUNT(*) as count FROM transaksi WHERE DATE(tanggal) = '$today'")->fetch_assoc()['count'];
$today_revenue = $conn->query("SELECT SUM(total) as sum FROM transaksi WHERE DATE(tanggal) = '$today' AND status = 'paid'")->fetch_assoc()['sum'] ?? 0;
$pending_transactions = $conn->query("SELECT COUNT(*) as count FROM transaksi WHERE status = 'pending'")->fetch_assoc()['count'];

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fas fa-cash-register text-primary-green"></i> Cashier Dashboard</h2>
        <p class="text-muted">Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Transaksi Hari Ini</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($today_transactions); ?></h3>
                    </div>
                    <div class="text-success bg-light p-3 rounded-circle">
                        <i class="fas fa-shopping-cart fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Pendapatan Hari Ini</h6>
                        <h3 class="fw-bold mb-0">Rp <?php echo number_format($today_revenue, 0, ',', '.'); ?></h3>
                    </div>
                    <div class="text-info bg-light p-3 rounded-circle">
                        <i class="fas fa-money-bill-wave fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Menunggu Pembayaran</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($pending_transactions); ?></h3>
                    </div>
                    <div class="text-warning bg-light p-3 rounded-circle">
                        <i class="fas fa-clock fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 text-center mt-5">
        <a href="pos.php" class="btn btn-primary-green btn-lg px-5 py-3 rounded-pill shadow">
            <i class="fas fa-cash-register me-2"></i> Buka Kasir (Point of Sale)
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
