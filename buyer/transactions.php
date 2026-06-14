<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];

if (isset($_GET['action']) && $_GET['action'] == 'get_detail') {
    $id = (int)$_GET['id'];
    
    // Check ownership
    $stmt = $conn->prepare("SELECT id_transaksi FROM transaksi WHERE id_transaksi = ? AND pembeli_id = ?");
    $stmt->bind_param("ii", $id, $pembeli_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows == 0) {
        echo "<div class='alert alert-danger'>Akses Ditolak!</div>";
        exit();
    }
    
    $sql = "SELECT d.*, o.nama_obat FROM detail_transaksi d JOIN obat o ON d.obat_id = o.id_obat WHERE d.transaksi_id = $id";
    $res = $conn->query($sql);
    
    $html = "<table class='table table-sm'><thead><tr><th>Obat</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody>";
    while ($r = $res->fetch_assoc()) {
        $html .= "<tr>
                    <td>{$r['nama_obat']}</td>
                    <td>{$r['qty']}</td>
                    <td>Rp " . number_format($r['harga'], 0, ',', '.') . "</td>
                    <td>Rp " . number_format($r['subtotal'], 0, ',', '.') . "</td>
                  </tr>";
    }
    $html .= "</tbody></table>";
    echo $html;
    exit();
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-history"></i> Riwayat Transaksi Anda</h3>
        <p class="text-muted">Lihat semua riwayat pembelian obat Anda di Apotek Sehat.</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable">
                <thead class="table-light">
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Metode Pembayaran</th>
                        <th>Total Belanja</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("SELECT * FROM transaksi WHERE pembeli_id = $pembeli_id ORDER BY tanggal DESC");
                    while ($r = $res->fetch_assoc()) {
                        $badge = $r['status'] == 'paid' ? '<span class="badge bg-success">Lunas</span>' : '<span class="badge bg-warning">Menunggu</span>';
                        echo "<tr>
                                <td class='fw-bold text-primary-green'>#TRX-" . str_pad($r['id_transaksi'], 5, '0', STR_PAD_LEFT) . "</td>
                                <td>" . date('d/m/Y H:i', strtotime($r['tanggal'])) . "</td>
                                <td>{$r['metode_bayar']}</td>
                                <td>Rp " . number_format($r['total'], 0, ',', '.') . "</td>
                                <td>{$badge}</td>
                                <td>
                                    <button class='btn btn-sm btn-outline-info viewBtn' data-id='{$r['id_transaksi']}'><i class='fas fa-eye'></i> Detail</button>
                                </td>
                              </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Detail Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailBody">
                <div class="text-center py-3"><i class="fas fa-spinner fa-spin fa-2x text-primary-green"></i></div>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.viewBtn').click(function() {
        let id = $(this).data('id');
        $('#detailModal').modal('show');
        $('#detailBody').html('<div class="text-center py-3"><i class="fas fa-spinner fa-spin fa-2x text-primary-green"></i></div>');
        
        $.get('transactions.php?action=get_detail&id=' + id, function(data) {
            $('#detailBody').html(data);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
