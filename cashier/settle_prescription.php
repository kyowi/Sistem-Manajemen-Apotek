<?php
/**
 * cashier/settle_prescription.php
 * Allows cashier to set the final price and mark a prescription transaction as 'paid'.
 * This handles prescription redemptions where total was initially set to 0 (pending).
 */
require_once '../auth/middleware.php';
checkRole(['cashier']);
require_once '../config/database.php';

// Handle settle POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'settle') {
    $trans_id  = (int)$_POST['trans_id'];
    $total     = (float)$_POST['total'];
    $kasir_id  = (int)$_SESSION['user_id'];
    $metode    = $conn->real_escape_string($_POST['metode_bayar']);

    $conn->begin_transaction();
    try {
        // Update transaction with real total, kasir, and mark as paid
        $conn->query("
            UPDATE transaksi
            SET total = $total, kasir_id = $kasir_id, metode_bayar = '$metode', status = 'paid'
            WHERE id_transaksi = $trans_id AND status IN ('pending', 'waiting_cashier')
        ");

        if ($conn->affected_rows == 0) {
            throw new Exception("Transaksi tidak ditemukan atau sudah diselesaikan.");
        }

        $conn->commit();
        echo json_encode(['status' => 'success', 'trans_id' => $trans_id]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit();
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-file-prescription text-primary-green"></i> Selesaikan Penebusan Resep</h3>
        <p class="text-muted">Daftar transaksi resep yang menunggu penyelesaian pembayaran di kasir.</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable">
                <thead class="table-light">
                    <tr>
                        <th>No. Transaksi</th>
                        <th>No. Resep</th>
                        <th>Pasien</th>
                        <th>Metode</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("
                        SELECT t.*, rsp.id_resep, u.nama AS pasien
                        FROM transaksi t
                        JOIN resep rsp ON t.resep_id = rsp.id_resep
                        JOIN pembeli p ON rsp.pembeli_id = p.id_pembeli
                        JOIN users u ON p.user_id = u.id
                        WHERE t.resep_id IS NOT NULL
                        ORDER BY t.tanggal DESC
                    ");

                    while ($r = $res->fetch_assoc()) {
                        $badge = $r['status'] == 'paid'
                            ? '<span class="badge bg-success">Lunas</span>'
                            : '<span class="badge bg-warning text-dark">Menunggu Kasir</span>';

                        $btn = '';
                        if ($r['status'] == 'pending' || $r['status'] == 'waiting_cashier') {
                            $btn = "<button class='btn btn-success btn-sm settleBtn'
                                        data-id='{$r['id_transaksi']}'
                                        data-pasien='" . htmlspecialchars($r['pasien']) . "'
                                        data-metode='{$r['metode_bayar']}'>
                                        <i class='fas fa-cash-register'></i> Selesaikan &amp; Bayar
                                    </button>";
                        } else {
                            $btn = "<a href='receipt.php?id={$r['id_transaksi']}' target='_blank' class='btn btn-outline-secondary btn-sm'><i class='fas fa-print'></i> Struk</a>";
                        }

                        echo "<tr>
                                <td><strong>#TRX-" . str_pad($r['id_transaksi'], 5, '0', STR_PAD_LEFT) . "</strong></td>
                                <td>#RSP-" . str_pad($r['id_resep'], 5, '0', STR_PAD_LEFT) . "</td>
                                <td>" . htmlspecialchars($r['pasien']) . "</td>
                                <td>{$r['metode_bayar']}</td>
                                <td>" . date('d/m/Y H:i', strtotime($r['tanggal'])) . "</td>
                                <td>{$badge}</td>
                                <td>{$btn}</td>
                              </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Settle Modal -->
<div class="modal fade" id="settleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-cash-register me-2"></i> Selesaikan Pembayaran Resep</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">Pasien: <strong id="modalPasien"></strong></p>
                <input type="hidden" id="modalTransId">

                <div class="mb-3">
                    <label class="form-label fw-bold">Total Biaya Racikan (Rp)</label>
                    <input type="number" id="modalTotal" class="form-control form-control-lg" placeholder="Masukkan total biaya" min="0" step="500" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Metode Pembayaran</label>
                    <select id="modalMetode" class="form-select">
                        <option value="Cash">Cash</option>
                        <option value="QRIS">QRIS</option>
                        <option value="Transfer">Transfer Bank</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success fw-bold" id="confirmSettleBtn">
                    <i class="fas fa-check-circle"></i> Konfirmasi Pembayaran
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {

    $('.settleBtn').click(function () {
        let id     = $(this).data('id');
        let pasien = $(this).data('pasien');
        let metode = $(this).data('metode');

        $('#modalTransId').val(id);
        $('#modalPasien').text(pasien);
        $('#modalMetode').val(metode);
        $('#modalTotal').val('');
        $('#settleModal').modal('show');
    });

    $('#confirmSettleBtn').click(function () {
        let trans_id    = $('#modalTransId').val();
        let total       = $('#modalTotal').val();
        let metode_bayar = $('#modalMetode').val();

        if (!total || total <= 0) {
            Swal.fire('Error', 'Masukkan total biaya yang valid.', 'error');
            return;
        }

        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memproses...');

        $.post('settle_prescription.php', {
            action: 'settle',
            trans_id: trans_id,
            total: total,
            metode_bayar: metode_bayar
        }, function (res) {
            let data = JSON.parse(res);
            if (data.status === 'success') {
                $('#settleModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Pembayaran Berhasil!',
                    showCancelButton: true,
                    confirmButtonText: 'Cetak Struk',
                    cancelButtonText: 'Tutup'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.open('receipt.php?id=' + data.trans_id, '_blank');
                    }
                    location.reload();
                });
            } else {
                Swal.fire('Error', data.message, 'error');
                $('#confirmSettleBtn').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi Pembayaran');
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
