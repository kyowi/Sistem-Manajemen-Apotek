<?php
require_once '../auth/middleware.php';
checkRole(['pharmacist']);
require_once '../config/database.php';

$pending_resep = $conn->query("SELECT COUNT(*) as count FROM resep WHERE status = 'pending'")->fetch_assoc()['count'];
$queue_racik = $conn->query("SELECT COUNT(*) as count FROM racikan WHERE status = 'queue' OR status = 'compounding'")->fetch_assoc()['count'];

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fas fa-stethoscope text-primary-green"></i> Pharmacist Dashboard</h2>
        <p class="text-muted">Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Menunggu Validasi Resep</h6>
                        <h3 class="fw-bold mb-0 text-warning"><?php echo number_format($pending_resep); ?></h3>
                        <a href="prescriptions.php" class="btn btn-sm btn-outline-warning mt-2">Lihat Antrean</a>
                    </div>
                    <div class="text-warning bg-light p-3 rounded-circle">
                        <i class="fas fa-file-prescription fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Antrean Racikan</h6>
                        <h3 class="fw-bold mb-0 text-info"><?php echo number_format($queue_racik); ?></h3>
                        <a href="compounding.php" class="btn btn-sm btn-outline-info mt-2">Lihat Racikan</a>
                    </div>
                    <div class="text-info bg-light p-3 rounded-circle">
                        <i class="fas fa-mortar-pestle fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
