<?php
require_once '../auth/middleware.php';
checkRole(['pharmacist']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] == 'update_status') {

        $id = (int)$_POST['id_racikan'];
        $status = $conn->real_escape_string($_POST['status']);
        $apoteker_id = (int)($_SESSION['user_id'] ?? 1);

        $stmt = $conn->prepare("UPDATE racikan SET status = ?, apoteker_id = ? WHERE id_racikan = ?");
        $stmt->bind_param("sii", $status, $apoteker_id, $id);

        if ($stmt->execute()) {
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
        <h3 class="fw-bold"><i class="fas fa-mortar-pestle"></i> Antrean Racikan & Etiket</h3>
        <p class="text-muted">Kelola antrean peracikan obat berdasarkan resep yang telah divalidasi.</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered datatable">
                <thead class="table-light">
                    <tr>
                        <th>ID Racikan</th>
                        <th>ID Resep</th>
                        <th>Pasien</th>
                        <th>Dosis & Instruksi</th>
                        <th>Catatan Khusus</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("
                        SELECT rck.*, rsp.nama_klinik, u.nama AS pasien
                        FROM racikan rck
                        JOIN resep rsp ON rck.resep_id = rsp.id_resep
                        JOIN pembeli p ON rsp.pembeli_id = p.id_pembeli
                        JOIN users u ON p.user_id = u.id
                        ORDER BY rck.id_racikan DESC
                    ");

                    while ($r = $res->fetch_assoc()) {

                        $badge = '';
                        if ($r['status'] == 'queue')       $badge = '<span class="badge bg-secondary">Menunggu</span>';
                        if ($r['status'] == 'compounding') $badge = '<span class="badge bg-warning text-dark">Sedang Diracik</span>';
                        if ($r['status'] == 'ready')       $badge = '<span class="badge bg-success">Selesai (Siap Diambil)</span>';
                        if ($r['status'] == 'completed')   $badge = '<span class="badge bg-primary">Sudah Ditebus</span>';

                        echo "<tr>";
                        echo "<td><strong>#RCK-{$r['id_racikan']}</strong></td>";
                        echo "<td><a href='prescriptions.php'>#RSP-{$r['resep_id']}</a><br><small class='text-muted'>{$r['nama_klinik']}</small></td>";
                        echo "<td>" . htmlspecialchars($r['pasien']) . "</td>";
                        echo "<td>" . htmlspecialchars($r['dosis']) . "</td>";
                        echo "<td>" . htmlspecialchars($r['catatan']) . "</td>";
                        echo "<td>{$badge}</td>";
                        echo "<td>";

                        if ($r['status'] == 'queue') {

                            echo "<button class='btn btn-warning btn-sm statusBtn'
                                    data-id='{$r['id_racikan']}'
                                    data-status='compounding'>
                                    <i class='fas fa-play'></i> Mulai Racik
                                  </button>";

                        } elseif ($r['status'] == 'compounding') {

                            $dosisKosong   = empty(trim($r['dosis']))   || $r['dosis']   == '-';
                            $catatanKosong = empty(trim($r['catatan'])) || $r['catatan'] == '-';

                            if ($dosisKosong || $catatanKosong) {
                                echo "<a href='edit_racikan.php?id={$r['id_racikan']}' class='btn btn-primary btn-sm'>
                                        <i class='fas fa-edit'></i> Isi Dosis &amp; Catatan
                                      </a>";
                            } else {
                                echo "<button class='btn btn-success btn-sm statusBtn'
                                        data-id='{$r['id_racikan']}'
                                        data-status='ready'>
                                        <i class='fas fa-check'></i> Selesai &amp; Siapkan Etiket
                                      </button>";
                            }

                        } elseif ($r['status'] == 'ready') {

                            echo "<a href='etiket.php?id={$r['id_racikan']}' target='_blank' class='btn btn-info btn-sm'>
                                    <i class='fas fa-print'></i> Cetak Etiket
                                  </a>";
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

    $('.statusBtn').click(function () {

        let id     = $(this).data('id');
        let status = $(this).data('status');

        let title = status === 'compounding'
            ? 'Mulai meracik obat ini?'
            : 'Racikan selesai dan siap dicetak etiket?';

        Swal.fire({
            title: title,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Batal'
        }).then((result) => {

            if (result.isConfirmed) {
                $.post('compounding.php', {
                    action: 'update_status',
                    id_racikan: id,
                    status: status
                }, function (res) {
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
