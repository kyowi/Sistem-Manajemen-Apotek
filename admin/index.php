<?php
require_once '../auth/middleware.php';
checkRole(['admin']);
require_once '../config/database.php';

// Fetch Cards Data
$users_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$medicines_count = $conn->query("SELECT COUNT(*) as count FROM obat")->fetch_assoc()['count'];
$transactions_count = $conn->query("SELECT COUNT(*) as count FROM transaksi WHERE status = 'paid'")->fetch_assoc()['count'];
$revenue = $conn->query("SELECT SUM(total) as sum FROM transaksi WHERE status = 'paid' AND MONTH(tanggal) = MONTH(CURRENT_DATE())")->fetch_assoc()['sum'] ?? 0;
$low_stock = $conn->query("SELECT COUNT(*) as count FROM obat WHERE stok < 20")->fetch_assoc()['count'];
$expired = $conn->query("SELECT COUNT(*) as count FROM obat WHERE tanggal_expired < CURRENT_DATE()")->fetch_assoc()['count'];

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold text-dark"><i class="fas fa-tachometer-alt text-primary-green"></i> Admin Dashboard</h2>
        <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</p>
    </div>
</div>

<!-- Dashboard Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Total Users</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($users_count); ?></h3>
                    </div>
                    <div class="text-primary bg-light p-3 rounded-circle">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-white h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Total Medicines</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($medicines_count); ?></h3>
                    </div>
                    <div class="text-success bg-light p-3 rounded-circle">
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
                        <h6 class="text-muted fw-normal mb-1">Monthly Revenue</h6>
                        <h3 class="fw-bold mb-0">Rp <?php echo number_format($revenue, 0, ',', '.'); ?></h3>
                    </div>
                    <div class="text-info bg-light p-3 rounded-circle">
                        <i class="fas fa-money-bill-wave fa-lg"></i>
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
                        <h6 class="text-muted fw-normal mb-1">Low Stock</h6>
                        <h3 class="fw-bold mb-0"><?php echo number_format($low_stock); ?></h3>
                    </div>
                    <div class="text-warning bg-light p-3 rounded-circle">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <div class="col-md-8 mb-4">
        <div class="card h-100">
            <div class="card-header">Monthly Revenue Overview</div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100">
            <div class="card-header">Users by Role</div>
            <div class="card-body">
                <canvas id="roleChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php
// Prepare chart data
$months = [];
$revenues = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $months[] = date('M Y', strtotime("-$i months"));
    
    $rev = $conn->query("SELECT SUM(total) as sum FROM transaksi WHERE status = 'paid' AND DATE_FORMAT(tanggal, '%Y-%m') = '$month'")->fetch_assoc()['sum'] ?? 0;
    $revenues[] = $rev;
}

$roles_query = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$roles = [];
$role_counts = [];
while ($row = $roles_query->fetch_assoc()) {
    $roles[] = ucfirst($row['role']);
    $role_counts[] = $row['count'];
}
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const ctx1 = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Revenue (Rp)',
                data: <?php echo json_encode($revenues); ?>,
                borderColor: '#2ecc71',
                backgroundColor: 'rgba(46, 204, 113, 0.2)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            }
        }
    });

    // Roles Chart
    const ctx2 = document.getElementById('roleChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($roles); ?>,
            datasets: [{
                data: <?php echo json_encode($role_counts); ?>,
                backgroundColor: ['#3498db', '#e74c3c', '#f1c40f', '#2ecc71', '#9b59b6']
            }]
        },
        options: {
            responsive: true
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
