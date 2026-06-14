<?php
require_once '../auth/middleware.php';
checkRole(['staff']);
require_once '../config/database.php';

// Fetch Cards Data
$total_medicines = $conn->query("SELECT COUNT(*) as count FROM obat")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM kategori_obat")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM obat WHERE stok < 20")->fetch_assoc()['count'];
$expired = $conn->query("SELECT COUNT(*) as count FROM obat WHERE tanggal_expired < CURRENT_DATE()")->fetch_assoc()['count'];

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fas fa-tachometer-alt text-primary-green"></i> Staff Dashboard</h2>
        <p class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Total Obat</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($total_medicines); ?></h3>
                    </div>
                    <div class="text-primary bg-light p-3 rounded-circle">
                        <i class="fas fa-pills fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Kategori Obat</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($total_categories); ?></h3>
                    </div>
                    <div class="text-info bg-light p-3 rounded-circle">
                        <i class="fas fa-tags fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Stok Menipis</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($low_stock); ?></h3>
                    </div>
                    <div class="text-warning bg-light p-3 rounded-circle">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-danger">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Obat Kadaluarsa</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($expired); ?></h3>
                    </div>
                    <div class="text-danger bg-light p-3 rounded-circle">
                        <i class="fas fa-ban fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><i class="fas fa-exclamation-circle text-warning"></i> Obat Stok Menipis (< 20)</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php
                    $q_low = $conn->query("SELECT nama_obat, stok FROM obat WHERE stok < 20 ORDER BY stok ASC LIMIT 5");
                    if($q_low->num_rows > 0) {
                        while($row = $q_low->fetch_assoc()) {
                            echo "<div class='list-group-item d-flex justify-content-between align-items-center'>
                                    {$row['nama_obat']}
                                    <span class='badge bg-warning rounded-pill'>{$row['stok']}</span>
                                  </div>";
                        }
                    } else {
                        echo "<div class='list-group-item text-muted text-center'>Semua stok aman.</div>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><i class="fas fa-ban text-danger"></i> Obat Mendekati Kadaluarsa</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php
                    $q_exp = $conn->query("SELECT nama_obat, tanggal_expired FROM obat WHERE tanggal_expired <= DATE_ADD(CURRENT_DATE(), INTERVAL 3 MONTH) ORDER BY tanggal_expired ASC LIMIT 5");
                    if($q_exp->num_rows > 0) {
                        while($row = $q_exp->fetch_assoc()) {
                            $is_exp = (strtotime($row['tanggal_expired']) < time()) ? "text-danger" : "text-warning";
                            echo "<div class='list-group-item d-flex justify-content-between align-items-center'>
                                    {$row['nama_obat']}
                                    <span class='badge bg-light {$is_exp} border'>{$row['tanggal_expired']}</span>
                                  </div>";
                        }
                    } else {
                        echo "<div class='list-group-item text-muted text-center'>Tidak ada obat yang mendekati kadaluarsa.</div>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
