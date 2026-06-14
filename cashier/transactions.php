<?php
require_once '../auth/middleware.php';
checkRole(['cashier']);
require_once '../config/database.php';

// Handle AJAX detail
if (isset($_GET['action']) && $_GET['action'] == 'get_detail') {
    $id = (int)$_GET['id'];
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
        <h3 class="fw-bold"><i class="fas fa-receipt"></i> Riwayat Seluruh Transaksi</h3>
        <p class="text-muted">Semua transaksi penjualan (Point of Sale).</p>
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
                        <th>Kasir</th>
                        <th>Pembeli</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("SELECT t.*, u.nama as kasir, p_u.nama as pembeli 
                                         FROM transaksi t 
                                         JOIN users u ON t.kasir_id = u.id 
                                         LEFT JOIN pembeli p ON t.pembeli_id = p.id_pembeli
                                         LEFT JOIN users p_u ON p.user_id = p_u.id
                                         ORDER BY t.tanggal DESC");
                    while ($r = $res->fetch_assoc()) {
                        $pembeli = $r['pembeli'] ? $r['pembeli'] : 'Umum';
                        echo "<tr>
                                <td class='fw-bold'>#TRX-" . str_pad($r['id_transaksi'], 5, '0', STR_PAD_LEFT) . "</td>
                                <td>" . date('d/m/Y H:i', strtotime($r['tanggal'])) . "</td>
                                <td>{$r['kasir']}</td>
                                <td>{$pembeli}</td>
                                <td>{$r['metode_bayar']}</td>
                                <td>Rp " . number_format($r['total'], 0, ',', '.') . "</td>
                                <td>
                                    <button class='btn btn-sm btn-info viewBtn' data-id='{$r['id_transaksi']}'><i class='fas fa-eye'></i> Detail</button>
                                    <a href='receipt.php?id={$r['id_transaksi']}' class='btn btn-sm btn-secondary' target='_blank'><i class='fas fa-print'></i> Struk</a>
                                </td>
                              </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailBody"></div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.viewBtn').click(function() {
        let id = $(this).data('id');
        $('#detailBody').html('Loading...');
        $('#detailModal').modal('show');
        $.get('transactions.php?action=get_detail&id=' + id, function(data) {
            $('#detailBody').html(data);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
