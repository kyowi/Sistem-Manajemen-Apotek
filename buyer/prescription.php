<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

$user_id   = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];

// Handle prescription upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_resep'])) {

    $nama_klinik = $conn->real_escape_string($_POST['nama_klinik']);
    $nomor_resep = $conn->real_escape_string($_POST['nomor_resep'] ?? '');

    $target_dir  = "../uploads/resep/";
    $file_name   = time() . '_' . basename($_FILES["file_resep"]["name"]);
    $target_file = $target_dir . $file_name;

    $ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'])) {
        echo "<script>Swal.fire('Format Salah', 'Hanya file JPG, JPEG, PNG & PDF yang diperbolehkan.', 'error');</script>";
    } else {
        if (move_uploaded_file($_FILES["file_resep"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO resep (pembeli_id, file_resep, nama_klinik, nomor_resep, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->bind_param("isss", $pembeli_id, $file_name, $nama_klinik, $nomor_resep);
            if ($stmt->execute()) {
                echo "<script>Swal.fire('Berhasil!', 'Resep berhasil diunggah. Apoteker kami akan segera memvalidasi.', 'success').then(() => window.location='prescription.php');</script>";
            } else {
                echo "<script>Swal.fire('Error', 'Terjadi kesalahan database.', 'error');</script>";
            }
        } else {
            echo "<script>Swal.fire('Error', 'Terjadi kesalahan saat mengunggah file.', 'error');</script>";
        }
    }
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-file-prescription text-primary-green"></i> Upload & Penebusan Resep</h3>
        <p class="text-muted">Upload resep dokter Anda, tunggu validasi apoteker, lalu tebus obat setelah racikan selesai.</p>
    </div>
</div>

<div class="row">
    <!-- Upload Form -->
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-bold border-bottom">
                <i class="fas fa-upload text-primary-green me-2"></i> Upload Resep Baru
            </div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Klinik / RS / Dokter <span class="text-danger">*</span></label>
                        <input type="text" name="nama_klinik" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor Resep <span class="text-muted">(opsional)</span></label>
                        <input type="text" name="nomor_resep" class="form-control">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Foto / Scan Resep <span class="text-danger">*</span></label>
                        <input type="file" name="file_resep" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        <small class="text-muted">Format: JPG, PNG, PDF (maks 2MB). Pastikan stempel & tanda tangan jelas.</small>
                    </div>
                    <button type="submit" class="btn btn-primary-green w-100 py-2 fw-bold">
                        <i class="fas fa-cloud-upload-alt me-1"></i> Kirim Resep
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Prescription History -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold border-bottom">
                <i class="fas fa-list-alt text-primary-green me-2"></i> Riwayat Resep Anda
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Klinik</th>
                                <th>Status Resep</th>
                                <th>Status Racikan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = $conn->query("
                                SELECT r.*, rck.id_racikan, rck.status AS racik_status
                                FROM resep r
                                LEFT JOIN racikan rck ON r.id_resep = rck.resep_id
                                WHERE r.pembeli_id = $pembeli_id
                                ORDER BY r.tanggal_upload DESC
                            ");

                            if ($res->num_rows > 0) {
                                while ($row = $res->fetch_assoc()) {

                                    // Prescription status badge
                                    $status_resep = match($row['status']) {
                                        'pending'   => '<span class="badge bg-warning text-dark">Menunggu Validasi</span>',
                                        'validated' => '<span class="badge bg-success">Valid ✓</span>',
                                        'redeemed'  => '<span class="badge bg-primary">Sudah Ditebus ✓</span>',
                                        'rejected'  => '<span class="badge bg-danger">Ditolak ✗</span>',
                                        default     => '<span class="badge bg-secondary">-</span>'
                                    };

                                    // Compounding status badge
                                    $status_racik = '<span class="text-muted">-</span>';
                                    if ($row['racik_status']) {
                                        $status_racik = match($row['racik_status']) {
                                            'queue'       => '<span class="badge bg-secondary">Antre Racik</span>',
                                            'compounding' => '<span class="badge bg-warning text-dark">Proses Racik ⚗️</span>',
                                            'ready'       => '<span class="badge bg-success">Selesai ✓ (Siap Ditebus)</span>',
                                            'completed'   => '<span class="badge bg-primary">Selesai ✓</span>',
                                            default       => '<span class="badge bg-secondary">-</span>'
                                        };
                                    }

                                    // Action button — CORE FIX: show "Tebus Resep" when both conditions are met
                                    $aksi = '<span class="text-muted small">-</span>';

                                    if ($row['status'] === 'validated' && $row['racik_status'] === 'ready') {
                                        $aksi = "<a href='redeem_prescription.php?id_racikan={$row['id_racikan']}&id_resep={$row['id_resep']}'
                                                     class='btn btn-success btn-sm fw-bold'>
                                                     <i class='fas fa-shopping-bag'></i> Tebus Resep
                                                 </a>";
                                    } elseif ($row['status'] === 'validated' && $row['racik_status'] !== 'ready') {
                                        $aksi = '<small class="text-muted">Menunggu selesai diracik...</small>';
                                    } elseif ($row['status'] === 'redeemed') {
                                        $aksi = '<small class="text-success fw-bold">Penebusan Selesai.</small>';
                                    } elseif ($row['status'] === 'pending') {
                                        $aksi = '<small class="text-muted">Menunggu validasi apoteker...</small>';
                                    } elseif ($row['status'] === 'rejected') {
                                        $aksi = '<small class="text-danger">Resep ditolak.</small>';
                                    }

                                    $tanggal = date('d/m/Y H:i', strtotime($row['tanggal_upload']));
                                    echo "<tr>
                                            <td>{$tanggal}</td>
                                            <td>" . htmlspecialchars($row['nama_klinik']) . "</td>
                                            <td>{$status_resep}</td>
                                            <td>{$status_racik}</td>
                                            <td>{$aksi}</td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center text-muted py-4'>Belum ada resep yang diunggah.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Workflow Info -->
        <div class="card border-0 bg-light mt-3">
            <div class="card-body py-3">
                <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary-green"></i> Alur Penebusan Resep</h6>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-warning text-dark px-3 py-2">1. Upload Resep</span>
                    <i class="fas fa-arrow-right text-muted"></i>
                    <span class="badge bg-primary px-3 py-2">2. Validasi Apoteker</span>
                    <i class="fas fa-arrow-right text-muted"></i>
                    <span class="badge bg-info text-dark px-3 py-2">3. Peracikan Obat</span>
                    <i class="fas fa-arrow-right text-muted"></i>
                    <span class="badge bg-success px-3 py-2">4. Tebus &amp; Bayar</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
