<?php
/**
 * redeem_prescription.php
 * Handles the checkout flow for a validated + ready prescription.
 *
 * Flow: prescription.php → redeem_prescription.php → payment_prescription.php → order_success.php
 */
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

$user_id    = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];

$id_racikan = (int)($_GET['id_racikan'] ?? 0);
$id_resep   = (int)($_GET['id_resep']   ?? 0);

if (!$id_racikan || !$id_resep) {
    header("Location: prescription.php");
    exit();
}

// Security: verify this prescription belongs to this buyer AND is in the correct state
$stmt = $conn->prepare("
    SELECT
        rck.id_racikan,
        rck.dosis,
        rck.catatan,
        rck.status AS racik_status,
        rsp.id_resep,
        rsp.nama_klinik,
        rsp.nomor_resep,
        rsp.tanggal_upload,
        rsp.status AS resep_status,
        u.nama AS pasien
    FROM racikan rck
    JOIN resep rsp ON rck.resep_id = rsp.id_resep
    JOIN pembeli p ON rsp.pembeli_id = p.id_pembeli
    JOIN users u ON p.user_id = u.id
    WHERE rck.id_racikan = ?
      AND rsp.id_resep   = ?
      AND rsp.pembeli_id = ?
      AND rsp.status     = 'validated'
      AND rck.status     = 'ready'
");
$stmt->bind_param("iii", $id_racikan, $id_resep, $pembeli_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    // Not found, wrong owner, or status not ready — redirect with error
    echo "<script>
        Swal.fire({
            icon: 'error',
            title: 'Tidak Dapat Ditebus',
            text: 'Resep ini belum siap untuk ditebus, sudah ditebus, atau tidak ditemukan.'
        }).then(() => window.location = 'prescription.php');
    </script>";
    include '../includes/header.php';
    include '../includes/footer.php';
    exit();
}

// Fetch buyer info for shipping display
$user = $conn->query("SELECT u.nama, p.no_hp, p.alamat FROM users u JOIN pembeli p ON u.id = p.user_id WHERE u.id = $user_id")->fetch_assoc();

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-prescription-bottle-alt text-primary-green"></i> Penebusan Resep</h3>
        <p class="text-muted">Pilih metode pembayaran untuk menebus resep yang sudah selesai diracik.</p>
    </div>
</div>

<div class="row">
    <!-- Left: Prescription & Compounding Details -->
    <div class="col-md-7 mb-4">

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-file-medical text-success me-2"></i> Informasi Resep
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-sm-6">
                        <p class="mb-1"><strong>No. Resep:</strong> #RSP-<?php echo str_pad($data['id_resep'], 5, '0', STR_PAD_LEFT); ?></p>
                        <p class="mb-1"><strong>Klinik:</strong> <?php echo htmlspecialchars($data['nama_klinik']); ?></p>
                        <p class="mb-0"><strong>Tanggal Upload:</strong> <?php echo date('d M Y', strtotime($data['tanggal_upload'])); ?></p>
                    </div>
                    <div class="col-sm-6">
                        <p class="mb-1"><strong>Pasien:</strong> <?php echo htmlspecialchars($data['pasien']); ?></p>
                        <p class="mb-1"><strong>No. Racikan:</strong> #RCK-<?php echo str_pad($data['id_racikan'], 5, '0', STR_PAD_LEFT); ?></p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge bg-success">Siap Ditebus</span></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-mortar-pestle text-info me-2"></i> Instruksi Peracikan
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="fw-semibold text-muted small text-uppercase">Aturan Pakai / Dosis</label>
                    <div class="p-3 bg-light rounded mt-1 fw-bold"><?php echo htmlspecialchars($data['dosis']); ?></div>
                </div>
                <div>
                    <label class="fw-semibold text-muted small text-uppercase">Catatan Khusus</label>
                    <div class="p-3 bg-light rounded mt-1"><?php echo htmlspecialchars($data['catatan']); ?></div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-map-marker-alt text-danger me-2"></i> Data Pengiriman
            </div>
            <div class="card-body">
                <p class="mb-1"><strong><?php echo htmlspecialchars($user['nama']); ?></strong> | <?php echo htmlspecialchars($user['no_hp']); ?></p>
                <p class="mb-2 text-muted"><?php echo htmlspecialchars($user['alamat']); ?></p>
                <a href="profile.php" class="btn btn-sm btn-outline-secondary">Ubah Alamat</a>
            </div>
        </div>

    </div>

    <!-- Right: Payment -->
    <div class="col-md-5">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body">
                <h5 class="fw-bold border-bottom pb-3 mb-3">Metode Pembayaran</h5>

                <div class="alert alert-info py-2 mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <small>Biaya racikan akan ditetapkan oleh kasir saat pengambilan. Pilih metode pembayaran yang Anda inginkan.</small>
                </div>

                <form action="payment_prescription.php" method="POST">
                    <input type="hidden" name="id_racikan" value="<?php echo $data['id_racikan']; ?>">
                    <input type="hidden" name="id_resep"   value="<?php echo $data['id_resep']; ?>">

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
                                <i class="fas fa-money-bill-wave text-success fa-lg me-3"></i> Bayar di Apotek (Cash)
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-3 fw-bold fs-5 rounded-pill shadow-sm">
                        <i class="fas fa-check-circle me-2"></i> Konfirmasi Penebusan
                    </button>
                    <a href="prescription.php" class="btn btn-outline-secondary w-100 py-2 mt-2">Kembali</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
