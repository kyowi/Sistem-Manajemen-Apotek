<?php
require_once '../auth/middleware.php';
checkRole(['staff']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'save_pembelian') {
        $supplier_id = (int)$_POST['supplier_id'];
        $tanggal = $_POST['tanggal'];
        $obat_ids = $_POST['obat_id'];
        $qtys = $_POST['qty'];
        $hargas = $_POST['harga'];

        $total = 0;
        foreach ($qtys as $k => $v) {
            $total += ($v * $hargas[$k]);
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO pembelian_obat (supplier_id, tanggal, total, status) VALUES (?, ?, ?, 'completed')");
            $stmt->bind_param("isd", $supplier_id, $tanggal, $total);
            $stmt->execute();
            $pembelian_id = $conn->insert_id;

            $stmt_det = $conn->prepare("INSERT INTO detail_pembelian (pembelian_id, obat_id, qty, harga) VALUES (?, ?, ?, ?)");
            $stmt_upd = $conn->prepare("UPDATE obat SET stok = stok + ?, harga_beli = ? WHERE id_obat = ?");

            for ($i = 0; $i < count($obat_ids); $i++) {
                $o_id = (int)$obat_ids[$i];
                $q = (int)$qtys[$i];
                $h = (float)$hargas[$i];

                $stmt_det->bind_param("iiid", $pembelian_id, $o_id, $q, $h);
                $stmt_det->execute();

                $stmt_upd->bind_param("idi", $q, $h, $o_id);
                $stmt_upd->execute();
            }

            $conn->commit();
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit();
    }
}

$suppliers = $conn->query("SELECT * FROM supplier");
$obat = $conn->query("SELECT id_obat, nama_obat, harga_beli FROM obat");

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-6">
        <h3 class="fw-bold"><i class="fas fa-shopping-basket"></i> Pembelian ke Supplier</h3>
    </div>
    <div class="col-6 text-end">
        <button class="btn btn-primary-green" data-bs-toggle="modal" data-bs-target="#beliModal"><i class="fas fa-plus"></i> Buat Pembelian Baru</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-bordered datatable">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Total Pembelian</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $res = $conn->query("SELECT p.*, s.nama_supplier FROM pembelian_obat p JOIN supplier s ON p.supplier_id = s.id_supplier ORDER BY p.tanggal DESC");
                while ($r = $res->fetch_assoc()) {
                    $status = $r['status'] == 'completed' ? '<span class="badge bg-success">Selesai</span>' : '<span class="badge bg-warning">Pending</span>';
                    echo "<tr>
                            <td>#PO-".str_pad($r['id_pembelian'], 4, '0', STR_PAD_LEFT)."</td>
                            <td>{$r['tanggal']}</td>
                            <td>{$r['nama_supplier']}</td>
                            <td>Rp ".number_format($r['total'], 0, ',', '.')."</td>
                            <td>{$status}</td>
                          </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="beliModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="beliForm">
                <div class="modal-header">
                    <h5 class="modal-title">Pembelian Obat Masuk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save_pembelian">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label>Supplier</label>
                            <select name="supplier_id" class="form-select" required>
                                <option value="">Pilih Supplier...</option>
                                <?php while($s = $suppliers->fetch_assoc()): ?>
                                    <option value="<?php echo $s['id_supplier']; ?>"><?php echo $s['nama_supplier']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Tanggal Masuk</label>
                            <input type="date" name="tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered" id="itemTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Obat</th>
                                    <th width="15%">Qty</th>
                                    <th width="25%">Harga Satuan (Beli)</th>
                                    <th width="10%">Hapus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Items will be appended here -->
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4">
                                        <button type="button" class="btn btn-sm btn-secondary" id="addItem"><i class="fas fa-plus"></i> Tambah Baris Obat</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-green">Simpan & Masukkan Stok</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let obatOptions = `<?php
        $obat->data_seek(0);
        while($o = $obat->fetch_assoc()) {
            echo "<option value='{$o['id_obat']}'>{$o['nama_obat']}</option>";
        }
    ?>`;

    $('#addItem').click(function() {
        let row = `<tr>
            <td><select name="obat_id[]" class="form-select" required><option value="">Pilih Obat</option>${obatOptions}</select></td>
            <td><input type="number" name="qty[]" class="form-control" required min="1"></td>
            <td><input type="number" name="harga[]" class="form-control" required min="0"></td>
            <td><button type="button" class="btn btn-danger btn-sm removeRow"><i class="fas fa-times"></i></button></td>
        </tr>`;
        $('#itemTable tbody').append(row);
    });

    // Add first row by default
    $('#addItem').click();

    $(document).on('click', '.removeRow', function() {
        $(this).closest('tr').remove();
    });

    $('#beliForm').submit(function(e) {
        e.preventDefault();
        
        if($('#itemTable tbody tr').length == 0) {
            Swal.fire('Error', 'Silakan tambah minimal 1 obat', 'error');
            return;
        }

        $.ajax({
            type: 'POST',
            url: 'purchases.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if(res.status == 'success') {
                    Swal.fire('Sukses', 'Stok berhasil ditambahkan', 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
