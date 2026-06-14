<?php
require_once '../auth/middleware.php';
checkRole(['pharmacist']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] == 'update_status') {

        $id     = (int)$_POST['id_resep'];
        $status = $conn->real_escape_string($_POST['status']);

        if ($conn->query("UPDATE resep SET status = '$status' WHERE id_resep = $id")) {

            // Auto-insert into racikan queue when validated
            if ($status == 'validated') {

                $cek = $conn->query("SELECT id_racikan FROM racikan WHERE resep_id = $id");

                if ($cek && $cek->num_rows == 0) {

                    $apoteker_id = (int)($_SESSION['user_id'] ?? 1);

                    $conn->query("
                        INSERT INTO racikan (resep_id, apoteker_id, dosis, catatan, status)
                        VALUES ($id, $apoteker_id, '-', '-', 'queue')
                    ");
                }
            }

            echo json_encode(['status' => 'success']);

        } else {
            echo json_encode(['status' => 'error', 'message' => $conn->error]);
        }

        exit();
    }
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-check-circle"></i> Validasi Resep</h3>
        <p class="text-muted">Periksa keaslian resep, stempel klinik, dan instruksi dokter.</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered datatable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Pasien</th>
                        <th>Nama Klinik</th>
                        <th>Nomor Resep</th>
                        <th>File Resep</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("
                        SELECT r.*, u.nama AS pasien
                        FROM resep r
                        JOIN pembeli p ON r.pembeli_id = p.id_pembeli
                        JOIN users u ON p.user_id = u.id
                        ORDER BY r.tanggal_upload DESC
                    ");

                    while ($r = $res->fetch_assoc()) {

                        $badge = '';
                        if ($r['status'] == 'pending')   $badge = '<span class="badge bg-warning text-dark">Pending</span>';
                        if ($r['status'] == 'validated') $badge = '<span class="badge bg-success">Divalidasi</span>';
                        if ($r['status'] == 'redeemed')  $badge = '<span class="badge bg-primary">Sudah Ditebus</span>';
                        if ($r['status'] == 'completed') $badge = '<span class="badge bg-secondary">Selesai</span>';
                        if ($r['status'] == 'rejected')  $badge = '<span class="badge bg-danger">Ditolak</span>';

                        $file_link = $r['file_resep']
                            ? "<a href='../uploads/resep/{$r['file_resep']}' target='_blank' class='btn btn-sm btn-primary'><i class='fas fa-eye'></i> Lihat</a>"
                            : "Tidak ada file";

                        echo "<tr>
                                <td>#RSP-{$r['id_resep']}</td>
                                <td>{$r['tanggal_upload']}</td>
                                <td>" . htmlspecialchars($r['pasien']) . "</td>
                                <td>" . htmlspecialchars($r['nama_klinik']) . "</td>
                                <td>" . htmlspecialchars($r['nomor_resep']) . "</td>
                                <td>{$file_link}</td>
                                <td>{$badge}</td>
                                <td>";

                        if ($r['status'] == 'pending') {
                            echo "<button class='btn btn-sm btn-success validBtn me-1' data-id='{$r['id_resep']}'><i class='fas fa-check'></i> Validasi</button>
                                  <button class='btn btn-sm btn-danger tolakBtn'  data-id='{$r['id_resep']}'><i class='fas fa-times'></i> Tolak</button>";
                        } else {
                            echo "<span class='text-muted'>-</span>";
                        }

                        echo "</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {

    $('.validBtn').click(function () {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Validasi Resep?',
            text: 'Pastikan stempel dan tanda tangan dokter sudah diverifikasi.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Validasi',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('prescriptions.php', {action: 'update_status', id_resep: id, status: 'validated'}, function (res) {
                    let data = JSON.parse(res);
                    if (data.status === 'success') {
                        Swal.fire('Berhasil!', 'Resep divalidasi dan masuk antrean racikan.', 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                });
            }
        });
    });

    $('.tolakBtn').click(function () {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Tolak Resep?',
            text: 'Resep tidak valid atau terindikasi palsu.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Tolak',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('prescriptions.php', {action: 'update_status', id_resep: id, status: 'rejected'}, function (res) {
                    let data = JSON.parse(res);
                    if (data.status === 'success') {
                        location.reload();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                });
            }
        });
    });

});
</script>

<?php include '../includes/footer.php'; ?>
