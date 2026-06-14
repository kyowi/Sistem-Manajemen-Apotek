<?php
require_once '../auth/middleware.php';
checkRole(['admin']);
require_once '../config/database.php';

// Handle AJAX Request for Users
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'list') {
        $result = $conn->query("SELECT id, nama, username, role, created_at FROM users");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                $row['id'],
                $row['nama'],
                $row['username'],
                ucfirst($row['role']),
                "<button class='btn btn-sm btn-info editBtn' data-id='{$row['id']}'><i class='fas fa-edit'></i></button>
                 <button class='btn btn-sm btn-danger deleteBtn' data-id='{$row['id']}'><i class='fas fa-trash'></i></button>"
            ];
        }
        echo json_encode(['data' => $data]);
        exit();
    }
    
    if ($_GET['action'] == 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $conn->query("SELECT id, nama, username, role FROM users WHERE id = $id");
        echo json_encode($res->fetch_assoc());
        exit();
    }
}

// Handle POST Requests (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $id = $_POST['id'] ?? '';
        $nama = $conn->real_escape_string($_POST['nama']);
        $username = $conn->real_escape_string($_POST['username']);
        $role = $conn->real_escape_string($_POST['role']);
        
        if ($id) {
            // Update
            $sql = "UPDATE users SET nama='$nama', username='$username', role='$role'";
            if (!empty($_POST['password'])) {
                $pwd = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql .= ", password='$pwd'";
            }
            $sql .= " WHERE id=$id";
        } else {
            // Insert
            $pwd = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (nama, username, password, role) VALUES ('$nama', '$username', '$pwd', '$role')";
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
        if ($conn->query("DELETE FROM users WHERE id=$id")) {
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
        <h3 class="fw-bold">Manajemen Users</h3>
    </div>
    <div class="col-6 text-end">
        <button class="btn btn-primary-green" id="addBtn"><i class="fas fa-plus"></i> Tambah User</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="usersTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="userForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" id="userId">
                    <div class="mb-3">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Username</label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Kosongkan jika tidak ingin diubah (saat edit)">
                    </div>
                    <div class="mb-3">
                        <label>Role</label>
                        <select name="role" id="role" class="form-select" required>
                            <option value="admin">Admin</option>
                            <option value="buyer">Buyer</option>
                            <option value="staff">Pharmacy Staff</option>
                            <option value="cashier">Cashier</option>
                            <option value="pharmacist">Pharmacist</option>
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
    let table = $('#usersTable').DataTable({
        ajax: 'users.php?action=list'
    });

    $('#addBtn').click(function() {
        $('#userForm')[0].reset();
        $('#userId').val('');
        $('#modalTitle').text('Tambah User');
        $('#password').attr('required', true);
        $('#userModal').modal('show');
    });

    $(document).on('click', '.editBtn', function() {
        let id = $(this).data('id');
        $.get('users.php?action=get&id=' + id, function(data) {
            let user = JSON.parse(data);
            $('#userId').val(user.id);
            $('#nama').val(user.nama);
            $('#username').val(user.username);
            $('#role').val(user.role);
            $('#password').removeAttr('required');
            $('#modalTitle').text('Edit User');
            $('#userModal').modal('show');
        });
    });

    $('#userForm').submit(function(e) {
        e.preventDefault();
        $.post('users.php', $(this).serialize(), function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                $('#userModal').modal('hide');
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
                $.post('users.php', {action: 'delete', id: id}, function(response) {
                    table.ajax.reload();
                    Swal.fire('Terhapus', '', 'success');
                });
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
