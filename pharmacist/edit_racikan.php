<?php
require_once '../auth/middleware.php';
checkRole(['pharmacist']);
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header("Location: compounding.php");
    exit();
}

$racikan = $conn->query("
    SELECT rck.*, rsp.nama_klinik, rsp.tanggal_upload, u.nama AS pasien
    FROM racikan rck
    JOIN resep rsp ON rck.resep_id = rsp.id_resep
    JOIN pembeli p ON rsp.pembeli_id = p.id_pembeli
    JOIN users u ON p.user_id = u.id
    WHERE rck.id_racikan = $id
    AND rck.status = 'compounding'
")->fetch_assoc();

if (!$racikan) {
    echo "<script>alert('Data racikan tidak ditemukan atau statusnya bukan compounding.'); window.location='compounding.php';</script>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dosis   = trim($conn->real_escape_string($_POST['dosis']));
    $catatan = trim($conn->real_escape_string($_POST['catatan']));

    if (empty($dosis)) {
        $error = "Dosis & instruksi tidak boleh kosong.";
    } else {
        $conn->query("UPDATE racikan SET dosis = '$dosis', catatan = '$catatan' WHERE id_racikan = $id");
        header("Location: compounding.php");
        exit();
    }
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-edit text-primary-green"></i> Isi Dosis & Catatan Racikan</h3>
        <p class="text-muted">Lengkapi instruksi sebelum racikan dapat diselesaikan dan dicetak etiketnya.</p>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-7">

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-info-circle text-info me-2"></i> Informasi Racikan
            </div>
            <div class="card-body row gy-2">
                <div class="col-sm-6">
                    <span class="text-muted small">No. Racikan</span>
                    <div class="fw-bold">#RCK-<?php echo str_pad($racikan['id_racikan'], 5, '0', STR_PAD_LEFT); ?></div>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small">Pasien</span>
                    <div class="fw-bold"><?php echo htmlspecialchars($racikan['pasien']); ?></div>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small">Klinik</span>
                    <div><?php echo htmlspecialchars($racikan['nama_klinik']); ?></div>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small">Tanggal Resep</span>
                    <div><?php echo date('d M Y', strtotime($racikan['tanggal_upload'])); ?></div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label fw-bold">
                            Dosis & Aturan Pakai <span class="text-danger">*</span>
                        </label>
                        <textarea name="dosis" class="form-control" rows="4" placeholder="Contoh: 3x sehari 1 tablet sesudah makan" required><?php echo htmlspecialchars($racikan['dosis'] == '-' ? '' : $racikan['dosis']); ?></textarea>
                        <small class="text-muted">Tulis dengan jelas — teks ini akan dicetak pada label etiket obat.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Catatan Khusus</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Simpan di tempat sejuk, hindari sinar matahari langsung"><?php echo htmlspecialchars($racikan['catatan'] == '-' ? '' : $racikan['catatan']); ?></textarea>
                        <small class="text-muted">Opsional. Peringatan, pantangan, atau instruksi penyimpanan.</small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary-green px-4 py-2 fw-bold">
                            <i class="fas fa-save me-1"></i> Simpan & Kembali
                        </button>
                        <a href="compounding.php" class="btn btn-outline-secondary px-4 py-2">
                            <i class="fas fa-arrow-left me-1"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>