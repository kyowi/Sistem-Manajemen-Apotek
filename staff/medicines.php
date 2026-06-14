<?php
require_once '../auth/middleware.php';
checkRole(['staff']);
require_once '../config/database.php';

if (isset($_GET['action'])) {
    if ($_GET['action'] == 'list') {
        $result = $conn->query("SELECT o.*, k.nama_kategori FROM obat o JOIN kategori_obat k ON o.kategori_id = k.id_kategori");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $is_racikan = $row['is_racikan'] ? '<span class="badge bg-warning">Ya</span>' : '<span class="badge bg-secondary">Tidak</span>';
            
            $data[] = [
                $row['kode_obat'],
                $row['nama_obat'],
                $row['nama_kategori'],
                "Rp " . number_format($row['harga_jual'], 0, ',', '.'),
                $row['stok'] . ' ' . $row['satuan'],
                $row['tanggal_expired'],
                $is_racikan,
                "<button class='btn btn-sm btn-info editBtn' data-id='{$row['id_obat']}'><i class='fas fa-edit'></i></button>
                 <button class='btn btn-sm btn-danger deleteBtn' data-id='{$row['id_obat']}'><i class='fas fa-trash'></i></button>"
            ];
        }
        echo json_encode(['data' => $data]);
        exit();
    }
    
    if ($_GET['action'] == 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $conn->query("SELECT * FROM obat WHERE id_obat = $id");
        echo json_encode($res->fetch_assoc());
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'save') {
        $id = $_POST['id_obat'] ?? '';
        $kode = $conn->real_escape_string($_POST['kode_obat']);
        $nama = $conn->real_escape_string($_POST['nama_obat']);
        $kategori = (int)$_POST['kategori_id'];
        $kandungan = $conn->real_escape_string($_POST['kandungan']);
        $harga_beli = (float)$_POST['harga_beli'];
        $harga_jual = (float)$_POST['harga_jual'];
        $stok = (int)$_POST['stok'];
        $satuan = $conn->real_escape_string($_POST['satuan']);
        $expired = $conn->real_escape_string($_POST['tanggal_expired']);
        $is_racikan = isset($_POST['is_racikan']) ? 1 : 0;
        
        if ($id) {
            $sql = "UPDATE obat SET kode_obat='$kode', nama_obat='$nama', kategori_id=$kategori, kandungan='$kandungan', harga_beli=$harga_beli, harga_jual=$harga_jual, stok=$stok, satuan='$satuan', tanggal_expired='$expired', is_racikan=$is_racikan WHERE id_obat=$id";
        } else {
            $sql = "INSERT INTO obat (kode_obat, nama_obat, kategori_id, kandungan, harga_beli, harga_jual, stok, satuan, tanggal_expired, is_racikan) 
                    VALUES ('$kode', '$nama', $kategori, '$kandungan', $harga_beli, $harga_jual, $stok, '$satuan', '$expired', $is_racikan)";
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
        if ($conn->query("DELETE FROM obat WHERE id_obat=$id")) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Obat ini sedang digunakan dalam transaksi/resep.']);
        }
        exit();
    }
}

$categories = $conn->query("SELECT * FROM kategori_obat");

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-6">
        <h3 class="fw-bold">Data Obat</h3>
    </div>
    <div class="col-6 text-end">
        <button class="btn btn-primary-green" id="addBtn"><i class="fas fa-plus"></i> Tambah Obat</button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover datatable" id="obatTable">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama Obat</th>
                        <th>Kategori</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Expired</th>
                        <th>Bahan Racik?</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="obatModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="obatForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Obat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id_obat" id="obatId">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Kode Obat</label>
                            <input type="text" name="kode_obat" id="kode_obat" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Nama Obat</label>
                            <input type="text" name="nama_obat" id="nama_obat" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Kategori</label>
                            <select name="kategori_id" id="kategori_id" class="form-select" required>
                                <?php while($c = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id_kategori']; ?>"><?php echo $c['nama_kategori']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Kandungan</label>
                            <input type="text" name="kandungan" id="kandungan" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Harga Beli</label>
                            <input type="number" name="harga_beli" id="harga_beli" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Harga Jual</label>
                            <input type="number" name="harga_jual" id="harga_jual" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Stok</label>
                            <input type="number" name="stok" id="stok" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Satuan</label>
                            <input type="text" name="satuan" id="satuan" class="form-control" placeholder="Strip/Botol/Tablet" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Tanggal Expired</label>
                            <input type="date" name="tanggal_expired" id="tanggal_expired" class="form-control" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_racikan" id="is_racikan" value="1">
                                <label class="form-check-label" for="is_racikan">
                                    Ini adalah bahan baku racikan
                                </label>
                            </div>
                        </div>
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
    let table = $('#obatTable').DataTable({
        ajax: 'medicines.php?action=list',
        destroy: true
    });

    $('#addBtn').click(function() {
        $('#obatForm')[0].reset();
        $('#obatId').val('');
        $('#modalTitle').text('Tambah Obat');
        $('#obatModal').modal('show');
    });

    $(document).on('click', '.editBtn', function() {
        let id = $(this).data('id');
        $.get('medicines.php?action=get&id=' + id, function(data) {
            let obat = JSON.parse(data);
            $('#obatId').val(obat.id_obat);
            $('#kode_obat').val(obat.kode_obat);
            $('#nama_obat').val(obat.nama_obat);
            $('#kategori_id').val(obat.kategori_id);
            $('#kandungan').val(obat.kandungan);
            $('#harga_beli').val(obat.harga_beli);
            $('#harga_jual').val(obat.harga_jual);
            $('#stok').val(obat.stok);
            $('#satuan').val(obat.satuan);
            $('#tanggal_expired').val(obat.tanggal_expired);
            if(obat.is_racikan == 1) {
                $('#is_racikan').prop('checked', true);
            } else {
                $('#is_racikan').prop('checked', false);
            }
            $('#modalTitle').text('Edit Obat');
            $('#obatModal').modal('show');
        });
    });

    $('#obatForm').submit(function(e) {
        e.preventDefault();
        $.post('medicines.php', $(this).serialize(), function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                $('#obatModal').modal('hide');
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
                $.post('medicines.php', {action: 'delete', id: id}, function(response) {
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
