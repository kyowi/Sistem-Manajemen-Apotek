<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

if (isset($_POST['action']) && $_POST['action'] == 'add_to_cart') {
    $id = (int)$_POST['id'];
    $nama = $_POST['nama'];
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $qty = 1;

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $id) {
            if ($item['qty'] < $stok) {
                $item['qty'] += $qty;
                echo json_encode(['status' => 'success', 'message' => 'Kuantitas obat diperbarui di keranjang.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Stok tidak mencukupi!']);
            }
            $found = true;
            break;
        }
    }

    if (!$found) {
        $_SESSION['cart'][] = [
            'id' => $id,
            'nama' => $nama,
            'harga' => $harga,
            'stok' => $stok,
            'qty' => $qty
        ];
        echo json_encode(['status' => 'success', 'message' => 'Obat berhasil ditambahkan ke keranjang.']);
    }
    exit();
}

if (isset($_GET['action']) && $_GET['action'] == 'search') {
    $q = $conn->real_escape_string($_GET['q']);
    $sql = "SELECT o.*, k.nama_kategori 
            FROM obat o 
            JOIN kategori_obat k ON o.kategori_id = k.id_kategori 
            WHERE o.nama_obat LIKE '%$q%' OR o.kandungan LIKE '%$q%' OR k.nama_kategori LIKE '%$q%'";
    $res = $conn->query($sql);
    
    $html = "";
    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $stok_badge = $row['stok'] > 0 ? '<span class="badge bg-success">Stok: '.$row['stok'].'</span>' : '<span class="badge bg-danger">Habis</span>';
            $is_racik = $row['is_racikan'] ? '<span class="badge bg-warning text-dark"><i class="fas fa-mortar-pestle"></i> Harus Dirik</span>' : '';
            
            $btn_buy = '';
            if ($row['stok'] > 0 && !$row['is_racikan']) {
                $btn_buy = "<button class='btn btn-primary-green w-100 add-to-cart' data-id='{$row['id_obat']}' data-nama='{$row['nama_obat']}' data-harga='{$row['harga_jual']}' data-stok='{$row['stok']}'><i class='fas fa-cart-plus'></i> Tambah ke Keranjang</button>";
            } else if ($row['is_racikan']) {
                $btn_buy = "<a href='prescription.php' class='btn btn-warning w-100'><i class='fas fa-file-prescription'></i> Upload Resep</a>";
            } else {
                $btn_buy = "<button class='btn btn-secondary w-100' disabled>Stok Habis</button>";
            }

            $html .= "
            <div class='col-md-4 mb-4'>
                <div class='card h-100 shadow-sm border-0'>
                    <div class='card-body'>
                        <h5 class='card-title fw-bold text-primary-green'>{$row['nama_obat']}</h5>
                        <h6 class='card-subtitle mb-2 text-muted'>{$row['nama_kategori']}</h6>
                        <p class='card-text small mb-1'><strong>Kandungan:</strong> {$row['kandungan']}</p>
                        <p class='card-text fs-5 fw-bold text-dark mb-2'>Rp " . number_format($row['harga_jual'], 0, ',', '.') . " / {$row['satuan']}</p>
                        <div class='mb-3'>{$stok_badge} {$is_racik}</div>
                        {$btn_buy}
                    </div>
                </div>
            </div>";
        }
    } else {
        $html = "<div class='col-12'><div class='alert alert-warning text-center'>Maaf, obat yang Anda cari tidak ditemukan. Coba cari menggunakan nama kandungan.</div></div>";
    }
    echo $html;
    exit();
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12 text-center">
        <h2 class="fw-bold text-dark mb-3">Pencarian Obat</h2>
        <p class="text-muted">Cari ketersediaan obat, vitamin, atau alat kesehatan di sini.</p>
        
        <div class="input-group input-group-lg mb-3 shadow-sm mx-auto" style="max-width: 600px;">
            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="searchInput" class="form-control border-start-0 ps-0" placeholder="Ketik nama obat, kandungan, atau kategori...">
            <button class="btn btn-primary-green px-4" id="searchBtn">Cari</button>
        </div>
    </div>
</div>

<div class="row" id="resultArea">
    <!-- Results will be loaded here via AJAX -->
</div>

<script>
$(document).ready(function() {
    function loadObat(query = '') {
        $('#resultArea').html('<div class="col-12 text-center py-5"><i class="fas fa-spinner fa-spin fa-3x text-primary-green"></i></div>');
        $.get('medicines.php?action=search&q=' + query, function(data) {
            $('#resultArea').html(data);
        });
    }

    // Initial load
    loadObat();

    $('#searchBtn').click(function() {
        loadObat($('#searchInput').val());
    });

    $('#searchInput').keypress(function(e) {
        if(e.which == 13) {
            loadObat($(this).val());
        }
    });

    $(document).on('click', '.add-to-cart', function() {
        let btn = $(this);
        let data = {
            action: 'add_to_cart',
            id: btn.data('id'),
            nama: btn.data('nama'),
            harga: btn.data('harga'),
            stok: btn.data('stok')
        };

        btn.html('<i class="fas fa-spinner fa-spin"></i> Menambahkan...').prop('disabled', true);

        $.post('medicines.php', data, function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message,
                    showCancelButton: true,
                    confirmButtonText: 'Lanjut ke Keranjang',
                    cancelButtonText: 'Tutup'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'cart.php';
                    }
                });
            } else {
                Swal.fire('Error', res.message, 'error');
            }
            btn.html('<i class="fas fa-cart-plus"></i> Tambah ke Keranjang').prop('disabled', false);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
