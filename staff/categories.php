<?php
require_once '../auth/middleware.php';
checkRole(['staff']);
require_once '../config/database.php';

if (isset($_GET['action'])) {
    if ($_GET['action'] == 'list') {
        $result = $conn->query("SELECT * FROM kategori_obat");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['id_kategori'],
                $row['nama_kategori'],
                "<button class='btn btn-sm btn-info editBtn' data-id='{$row['id_kategori']}' data-nama='{$row['nama_kategori']}'><i class='fas fa-edit'></i></button>
                 <button class='btn btn-sm btn-danger deleteBtn' data-id='{$row['id_kategori']}'><i class='fas fa-trash'></i></button>"
            ];
        }
        echo json_encode(['data' => $data]);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $id = $_POST['id_kategori'] ?? '';
        $nama = $conn->real_escape_string($_POST['nama_kategori']);
        
        if ($id) {
            $sql = "UPDATE kategori_obat SET nama_kategori='$nama' WHERE id_kategori=$id";
        } else {
            $sql = "INSERT INTO kategori_obat (nama_kategori) VALUES ('$nama')";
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
        if ($conn->query("DELETE FROM kategori_obat WHERE id_kategori=$id")) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Tidak dapat menghapus kategori yang sedang digunakan!']);
        }
        exit();
    }
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-6">
        <h3 class="fw-bold">Kategori Obat</h3>
    </div>
    <div class="col-6 text-end">
        <button class="btn btn-primary-green" id="addBtn"><i class="fas fa-plus"></i> Tambah Kategori</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-bordered table-hover datatable" id="catTable">
            <thead class="table-light">
                <tr>
                    <th width="10%">ID</th>
                    <th>Nama Kategori</th>
                    <th width="15%">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="catForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id_kategori" id="catId">
                    <div class="mb-3">
                        <label>Nama Kategori</label>
                        <input type="text" name="nama_kategori" id="nama_kategori" class="form-control" required>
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
    let table = $('#catTable').DataTable({
        ajax: 'categories.php?action=list',
        destroy: true
    });

    $('#addBtn').click(function() {
        $('#catForm')[0].reset();
        $('#catId').val('');
        $('#modalTitle').text('Tambah Kategori');
        $('#catModal').modal('show');
    });

    $(document).on('click', '.editBtn', function() {
        $('#catId').val($(this).data('id'));
        $('#nama_kategori').val($(this).data('nama'));
        $('#modalTitle').text('Edit Kategori');
        $('#catModal').modal('show');
    });

    $('#catForm').submit(function(e) {
        e.preventDefault();
        $.post('categories.php', $(this).serialize(), function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                $('#catModal').modal('hide');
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
            title: 'Hapus kategori?',
            text: 'Data obat yang memiliki kategori ini mungkin akan terpengaruh.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('categories.php', {action: 'delete', id: id}, function(response) {
                    let res = JSON.parse(response);
                    if (res.status == 'success') {
                        table.ajax.reload();
                        Swal.fire('Terhapus', '', 'success');
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                });
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
