<?php
require_once '../auth/middleware.php';
checkRole(['admin']);
require_once '../config/database.php';

// Handle AJAX Request for Suppliers
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'list') {
        $result = $conn->query("SELECT id_supplier, nama_supplier, alamat, telepon, jadwal_kirim FROM supplier");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['id_supplier'],
                $row['nama_supplier'],
                $row['telepon'],
                $row['jadwal_kirim'],
                $row['alamat'],
                "<button class='btn btn-sm btn-info editBtn' data-id='{$row['id_supplier']}'><i class='fas fa-edit'></i></button>
                 <button class='btn btn-sm btn-danger deleteBtn' data-id='{$row['id_supplier']}'><i class='fas fa-trash'></i></button>"
            ];
        }
        echo json_encode(['data' => $data]);
        exit();
    }
    
    if ($_GET['action'] == 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $conn->query("SELECT * FROM supplier WHERE id_supplier = $id");
        echo json_encode($res->fetch_assoc());
        exit();
    }
}

// Handle POST Requests (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $id = $_POST['id_supplier'] ?? '';
        $nama = $conn->real_escape_string($_POST['nama_supplier']);
        $telepon = $conn->real_escape_string($_POST['telepon']);
        $jadwal = $conn->real_escape_string($_POST['jadwal_kirim']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        
        if ($id) {
            $sql = "UPDATE supplier SET nama_supplier='$nama', telepon='$telepon', jadwal_kirim='$jadwal', alamat='$alamat' WHERE id_supplier=$id";
        } else {
            $sql = "INSERT INTO supplier (nama_supplier, telepon, jadwal_kirim, alamat) VALUES ('$nama', '$telepon', '$jadwal', '$alamat')";
        }
        
        if ($conn->query($sql)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $conn->error]);
        }
        exit();
    }
    
    if ($action == 'delete') {
        $id = (int)$_POST['id'];
        if ($conn->query("DELETE FROM supplier WHERE id_supplier=$id")) {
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
    <div class="col-6">
        <h3 class="fw-bold">Data Supplier</h3>
    </div>
    <div class="col-6 text-end">
        <button class="btn btn-primary-green" id="addBtn"><i class="fas fa-plus"></i> Tambah Supplier</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover datatable" id="supplierTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nama Supplier</th>
                        <th>Telepon</th>
                        <th>Jadwal Kirim</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="supplierForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id_supplier" id="supplierId">
                    <div class="mb-3">
                        <label>Nama Supplier</label>
                        <input type="text" name="nama_supplier" id="nama_supplier" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Telepon</label>
                        <input type="text" name="telepon" id="telepon" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Jadwal Kirim</label>
                        <input type="text" name="jadwal_kirim" id="jadwal_kirim" class="form-control" placeholder="Contoh: Senin, Rabu">
                    </div>
                    <div class="mb-3">
                        <label>Alamat</label>
                        <textarea name="alamat" id="alamat" class="form-control" rows="3" required></textarea>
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
    let table = $('#supplierTable').DataTable({
        ajax: 'suppliers.php?action=list',
        destroy: true
    });

    $('#addBtn').click(function() {
        $('#supplierForm')[0].reset();
        $('#supplierId').val('');
        $('#modalTitle').text('Tambah Supplier');
        $('#supplierModal').modal('show');
    });

    $(document).on('click', '.editBtn', function() {
        let id = $(this).data('id');
        $.get('suppliers.php?action=get&id=' + id, function(data) {
            let supp = JSON.parse(data);
            $('#supplierId').val(supp.id_supplier);
            $('#nama_supplier').val(supp.nama_supplier);
            $('#telepon').val(supp.telepon);
            $('#jadwal_kirim').val(supp.jadwal_kirim);
            $('#alamat').val(supp.alamat);
            $('#modalTitle').text('Edit Supplier');
            $('#supplierModal').modal('show');
        });
    });

    $('#supplierForm').submit(function(e) {
        e.preventDefault();
        $.post('suppliers.php', $(this).serialize(), function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                $('#supplierModal').modal('hide');
                table.ajax.reload();
                Swal.fire('Sukses', 'Data berhasil disimpan', 'success');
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
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('suppliers.php', {action: 'delete', id: id}, function(response) {
                    table.ajax.reload();
                    Swal.fire('Terhapus', '', 'success');
                });
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
