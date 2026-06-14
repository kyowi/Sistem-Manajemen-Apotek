<?php
require_once '../auth/middleware.php';
checkRole(['staff']);
require_once '../config/database.php';

if (isset($_GET['action'])) {
    if ($_GET['action'] == 'list') {
        $result = $conn->query("SELECT s.id, o1.nama_obat as asal, o2.nama_obat as pengganti 
                                FROM substitusi_obat s 
                                JOIN obat o1 ON s.obat_asal = o1.id_obat 
                                JOIN obat o2 ON s.obat_pengganti = o2.id_obat");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['asal'],
                $row['pengganti'],
                "<button class='btn btn-sm btn-danger deleteBtn' data-id='{$row['id']}'><i class='fas fa-trash'></i></button>"
            ];
        }
        echo json_encode(['data' => $data]);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $asal = (int)$_POST['obat_asal'];
        $pengganti = (int)$_POST['obat_pengganti'];
        
        if ($asal == $pengganti) {
            echo json_encode(['status' => 'error', 'message' => 'Obat asal dan pengganti tidak boleh sama!']);
            exit();
        }

        $sql = "INSERT INTO substitusi_obat (obat_asal, obat_pengganti) VALUES ($asal, $pengganti)";
        if ($conn->query($sql)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $conn->error]);
        }
        exit();
    }
    
    if ($action == 'delete') {
        $id = (int)$_POST['id'];
        if ($conn->query("DELETE FROM substitusi_obat WHERE id=$id")) {
            echo json_encode(['status' => 'success']);
        }
        exit();
    }
}

$obatList = $conn->query("SELECT id_obat, nama_obat FROM obat");
$obatOptions = "";
while ($o = $obatList->fetch_assoc()) {
    $obatOptions .= "<option value='{$o['id_obat']}'>{$o['nama_obat']}</option>";
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-6">
        <h3 class="fw-bold">Manajemen Substitusi Obat</h3>
        <p class="text-muted">Atur rekomendasi obat pengganti (biasanya kandungan yang sama).</p>
    </div>
    <div class="col-6 text-end">
        <button class="btn btn-primary-green" id="addBtn"><i class="fas fa-plus"></i> Tambah Substitusi</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-bordered table-hover datatable" id="subTable">
            <thead class="table-light">
                <tr>
                    <th>Obat Asal (Pencarian)</th>
                    <th>Rekomendasi Pengganti</th>
                    <th width="10%">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal fade" id="subModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="subForm">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Substitusi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <div class="mb-3">
                        <label>Obat Asal</label>
                        <select name="obat_asal" class="form-select" required>
                            <option value="">Pilih Obat...</option>
                            <?php echo $obatOptions; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Obat Pengganti</label>
                        <select name="obat_pengganti" class="form-select" required>
                            <option value="">Pilih Obat Pengganti...</option>
                            <?php echo $obatOptions; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary-green">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let table = $('#subTable').DataTable({
        ajax: 'substitutes.php?action=list',
        destroy: true
    });

    $('#addBtn').click(function() {
        $('#subForm')[0].reset();
        $('#subModal').modal('show');
    });

    $('#subForm').submit(function(e) {
        e.preventDefault();
        $.post('substitutes.php', $(this).serialize(), function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                $('#subModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses', 'Berhasil ditambahkan', 'success');
            } else {
                Swal.fire('Error', res.message, 'error');
            }
        });
    });

    $(document).on('click', '.deleteBtn', function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Hapus data ini?',
            icon: 'warning',
            showCancelButton: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('substitutes.php', {action: 'delete', id: id}, function() {
                    table.ajax.reload();
                    Swal.fire('Terhapus', '', 'success');
                });
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
