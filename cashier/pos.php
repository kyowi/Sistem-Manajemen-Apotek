<?php
require_once '../auth/middleware.php';
checkRole(['cashier']);
require_once '../config/database.php';

// Handle Checkout AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'checkout') {
    $pembeli_id = empty($_POST['pembeli_id']) ? NULL : (int)$_POST['pembeli_id'];
    $metode_bayar = $_POST['metode_bayar'];
    $items = json_decode($_POST['items'], true);
    $kasir_id = $_SESSION['user_id'];
    
    if (empty($items)) {
        echo json_encode(['status' => 'error', 'message' => 'Keranjang kosong!']);
        exit();
    }

    $total = 0;
    foreach ($items as $item) {
        $total += ($item['qty'] * $item['harga']);
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO transaksi (pembeli_id, kasir_id, total, metode_bayar, status) VALUES (?, ?, ?, ?, 'paid')");
        $stmt->bind_param("iids", $pembeli_id, $kasir_id, $total, $metode_bayar);
        $stmt->execute();
        $trans_id = $conn->insert_id;

        $stmt_det = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, obat_id, qty, harga, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt_upd = $conn->prepare("UPDATE obat SET stok = stok - ? WHERE id_obat = ? AND stok >= ?");

        foreach ($items as $item) {
            $subtotal = $item['qty'] * $item['harga'];
            $stmt_det->bind_param("iiidd", $trans_id, $item['id'], $item['qty'], $item['harga'], $subtotal);
            $stmt_det->execute();

            $stmt_upd->bind_param("iii", $item['qty'], $item['id'], $item['qty']);
            $stmt_upd->execute();
            if ($stmt_upd->affected_rows == 0) {
                throw new Exception("Stok tidak mencukupi untuk salah satu item, transaksi dibatalkan.");
            }
        }

        $conn->commit();
        echo json_encode(['status' => 'success', 'transaksi_id' => $trans_id]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit();
}

// Fetch Data for Selects
$obat_res = $conn->query("SELECT id_obat, nama_obat, harga_jual, stok FROM obat WHERE stok > 0 AND is_racikan = 0");
$obat_options = [];
while ($o = $obat_res->fetch_assoc()) {
    $obat_options[] = $o;
}

$pembeli_res = $conn->query("SELECT id_pembeli, users.nama FROM pembeli JOIN users ON pembeli.user_id = users.id");

include '../includes/header.php';
?>

<div class="row">
    <!-- POS Area -->
    <div class="col-md-8 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold"><i class="fas fa-shopping-cart text-primary-green"></i> Point of Sale</div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-10">
                        <select id="obatSelect" class="form-select select2">
                            <option value="">-- Cari Obat --</option>
                            <?php foreach($obat_options as $o): ?>
                                <option value="<?php echo $o['id_obat']; ?>" data-nama="<?php echo htmlspecialchars($o['nama_obat']); ?>" data-harga="<?php echo $o['harga_jual']; ?>" data-stok="<?php echo $o['stok']; ?>">
                                    <?php echo $o['nama_obat']; ?> - Rp <?php echo number_format($o['harga_jual'], 0, ',', '.'); ?> (Stok: <?php echo $o['stok']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary-green w-100" id="addToListBtn"><i class="fas fa-plus"></i></button>
                    </div>
                </div>

                <div class="table-responsive" style="min-height: 300px;">
                    <table class="table table-bordered" id="cartTable">
                        <thead class="table-light">
                            <tr>
                                <th>Obat</th>
                                <th width="15%">Harga</th>
                                <th width="15%">Qty</th>
                                <th width="20%">Subtotal</th>
                                <th width="10%">Hapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Cart items -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Checkout Area -->
    <div class="col-md-4 mb-4">
        <div class="card h-100 bg-light">
            <div class="card-body">
                <h4 class="fw-bold mb-4">Ringkasan Pembayaran</h4>
                
                <div class="mb-3">
                    <label>Pembeli (Opsional)</label>
                    <select id="pembeliSelect" class="form-select">
                        <option value="">-- Umum --</option>
                        <?php while($p = $pembeli_res->fetch_assoc()): ?>
                            <option value="<?php echo $p['id_pembeli']; ?>"><?php echo htmlspecialchars($p['nama']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label>Metode Pembayaran</label>
                    <select id="metodeBayar" class="form-select">
                        <option value="Cash">Cash</option>
                        <option value="QRIS">QRIS</option>
                        <option value="Transfer">Transfer Bank</option>
                    </select>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="fs-5">Total Bayar:</span>
                    <span class="fs-4 fw-bold text-primary-green" id="totalDisplay">Rp 0</span>
                </div>
                
                <div class="mb-3" id="cashInputArea">
                    <label>Uang Tunai</label>
                    <input type="number" id="cashInput" class="form-control form-control-lg text-end" value="0">
                </div>

                <div class="d-flex justify-content-between mb-4 text-danger fw-bold" id="kembalianArea">
                    <span class="fs-5">Kembalian:</span>
                    <span class="fs-5" id="kembalianDisplay">Rp 0</span>
                </div>

                <button class="btn btn-primary-green btn-lg w-100" id="checkoutBtn" disabled><i class="fas fa-check-circle"></i> Proses Pembayaran</button>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaksi Berhasil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <i class="fas fa-check-circle text-success fa-4x mb-3"></i>
                <h4>Pembayaran Selesai!</h4>
                <p>Silakan cetak struk untuk pembeli.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.location.reload()">Tutup</button>
                <a href="#" target="_blank" class="btn btn-primary-green" id="printReceiptBtn"><i class="fas fa-print"></i> Cetak Struk</a>
            </div>
        </div>
    </div>
</div>

<script>
let cart = [];

function formatRupiah(number) {
    return 'Rp ' + number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function updateCart() {
    let tbody = $('#cartTable tbody');
    tbody.empty();
    
    let total = 0;
    cart.forEach((item, index) => {
        let subtotal = item.qty * item.harga;
        total += subtotal;
        
        tbody.append(`
            <tr>
                <td>${item.nama}</td>
                <td>${formatRupiah(item.harga)}</td>
                <td>
                    <input type="number" class="form-control form-control-sm qty-input" data-index="${index}" value="${item.qty}" min="1" max="${item.stok}">
                </td>
                <td>${formatRupiah(subtotal)}</td>
                <td><button class="btn btn-sm btn-danger remove-item" data-index="${index}"><i class="fas fa-trash"></i></button></td>
            </tr>
        `);
    });

    $('#totalDisplay').text(formatRupiah(total));
    $('#checkoutBtn').prop('disabled', cart.length === 0);
    calculateKembalian();
}

function calculateKembalian() {
    let total = cart.reduce((sum, item) => sum + (item.qty * item.harga), 0);
    let cash = parseInt($('#cashInput').val()) || 0;
    
    if ($('#metodeBayar').val() === 'Cash') {
        $('#cashInputArea').show();
        $('#kembalianArea').show();
        let kembalian = cash - total;
        if (kembalian < 0) {
            $('#kembalianDisplay').text('Kurang: ' + formatRupiah(Math.abs(kembalian)));
            $('#checkoutBtn').prop('disabled', true);
        } else {
            $('#kembalianDisplay').text(formatRupiah(kembalian));
            if(cart.length > 0) $('#checkoutBtn').prop('disabled', false);
        }
    } else {
        $('#cashInputArea').hide();
        $('#kembalianArea').hide();
        if(cart.length > 0) $('#checkoutBtn').prop('disabled', false);
    }
}

$(document).ready(function() {
    $('#addToListBtn').click(function() {
        let option = $('#obatSelect option:selected');
        if (!option.val()) return;

        let id = option.val();
        let nama = option.data('nama');
        let harga = parseInt(option.data('harga'));
        let stok = parseInt(option.data('stok'));

        // Check if exists
        let existing = cart.find(item => item.id == id);
        if (existing) {
            if (existing.qty < stok) {
                existing.qty++;
            } else {
                Swal.fire('Error', 'Stok tidak mencukupi!', 'error');
            }
        } else {
            cart.push({id: id, nama: nama, harga: harga, stok: stok, qty: 1});
        }

        updateCart();
        $('#obatSelect').val('');
    });

    $(document).on('change', '.qty-input', function() {
        let index = $(this).data('index');
        let val = parseInt($(this).val());
        if (val > cart[index].stok) {
            Swal.fire('Error', 'Stok tidak mencukupi! Maksimal: ' + cart[index].stok, 'error');
            $(this).val(cart[index].stok);
            cart[index].qty = cart[index].stok;
        } else if (val < 1) {
            $(this).val(1);
            cart[index].qty = 1;
        } else {
            cart[index].qty = val;
        }
        updateCart();
    });

    $(document).on('click', '.remove-item', function() {
        cart.splice($(this).data('index'), 1);
        updateCart();
    });

    $('#metodeBayar').change(function() {
        calculateKembalian();
    });

    $('#cashInput').on('input', function() {
        calculateKembalian();
    });

    $('#checkoutBtn').click(function() {
        let total = cart.reduce((sum, item) => sum + (item.qty * item.harga), 0);
        let cash = parseInt($('#cashInput').val()) || 0;
        let metode = $('#metodeBayar').val();

        if (metode === 'Cash' && cash < total) {
            Swal.fire('Error', 'Uang tunai kurang!', 'error');
            return;
        }

        let data = {
            action: 'checkout',
            pembeli_id: $('#pembeliSelect').val(),
            metode_bayar: metode,
            items: JSON.stringify(cart)
        };

        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memproses...');

        $.post('pos.php', data, function(response) {
            let res = JSON.parse(response);
            if (res.status == 'success') {
                $('#printReceiptBtn').attr('href', 'receipt.php?id=' + res.transaksi_id);
                $('#receiptModal').modal({backdrop: 'static', keyboard: false}).modal('show');
            } else {
                Swal.fire('Error', res.message, 'error');
                $('#checkoutBtn').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Proses Pembayaran');
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
