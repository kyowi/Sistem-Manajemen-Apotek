<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

if (empty($_SESSION['cart'])) {
    header("Location: medicines.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT u.nama, p.no_hp, p.alamat FROM users u JOIN pembeli p ON u.id = p.user_id WHERE u.id = $user_id")->fetch_assoc();

$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['harga'] * $item['qty'];
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-cash-register text-primary-green"></i> Checkout Pesanan</h3>
        <p class="text-muted">Pilih metode pembayaran dan pastikan alamat pengiriman Anda benar.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-7 mb-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold"><i class="fas fa-map-marker-alt text-danger"></i> Data Pengiriman</div>
            <div class="card-body">
                <p class="mb-1"><strong><?php echo htmlspecialchars($user['nama']); ?></strong> (<?php echo htmlspecialchars($user['no_hp']); ?>)</p>
                <p class="mb-0 text-muted"><?php echo htmlspecialchars($user['alamat']); ?></p>
                <a href="profile.php" class="btn btn-sm btn-outline-secondary mt-3">Ubah Alamat</a>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold"><i class="fas fa-box text-primary"></i> Rincian Pesanan</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                            <div>
                                <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($item['nama']); ?></h6>
                                <small class="text-muted"><?php echo $item['qty']; ?> x Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></small>
                            </div>
                            <span class="fw-bold">Rp <?php echo number_format($item['qty'] * $item['harga'], 0, ',', '.'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body">
                <h5 class="fw-bold border-bottom pb-3 mb-3">Metode Pembayaran</h5>
                <form action="payment.php" method="POST" id="checkoutForm">
                    
                    <div class="mb-4">
                        <div class="form-check border p-3 rounded bg-white mb-2 shadow-sm">
                            <input class="form-check-input" type="radio" name="metode_bayar" id="Transfer" value="Transfer" checked required>
                            <label class="form-check-label ms-2 d-flex align-items-center w-100" style="cursor:pointer;" for="Transfer">
                                <i class="fas fa-university text-primary fa-lg me-3"></i> Transfer Bank
                            </label>
                        </div>
                        <div class="form-check border p-3 rounded bg-white mb-2 shadow-sm">
                            <input class="form-check-input" type="radio" name="metode_bayar" id="QRIS" value="QRIS" required>
                            <label class="form-check-label ms-2 d-flex align-items-center w-100" style="cursor:pointer;" for="QRIS">
                                <i class="fas fa-qrcode text-dark fa-lg me-3"></i> QRIS
                            </label>
                        </div>
                        <div class="form-check border p-3 rounded bg-white mb-2 shadow-sm">
                            <input class="form-check-input" type="radio" name="metode_bayar" id="Cash" value="Cash" required>
                            <label class="form-check-label ms-2 d-flex align-items-center w-100" style="cursor:pointer;" for="Cash">
                                <i class="fas fa-money-bill-wave text-success fa-lg me-3"></i> Bayar di Tempat (COD/Cash)
                            </label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-3 border-top pt-3">
                        <span class="fw-bold">Total Pembayaran</span>
                        <span class="fw-bold fs-4 text-primary-green">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-green w-100 py-3 fw-bold fs-5 rounded-pill shadow-sm">Buat Pesanan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
