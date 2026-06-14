<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

// Handle AJAX actions (Update/Remove)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'update') {
        $id = (int)$_POST['id'];
        $qty = (int)$_POST['qty'];
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $id) {
                if ($qty > 0 && $qty <= $item['stok']) {
                    $item['qty'] = $qty;
                    echo json_encode(['status' => 'success']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Stok tidak mencukupi']);
                }
                exit();
            }
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] == 'remove') {
        $id = (int)$_POST['id'];
        foreach ($_SESSION['cart'] as $k => $item) {
            if ($item['id'] == $id) {
                unset($_SESSION['cart'][$k]);
                $_SESSION['cart'] = array_values($_SESSION['cart']);
                echo json_encode(['status' => 'success']);
                exit();
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-shopping-cart text-primary-green"></i> Keranjang Belanja</h3>
        <p class="text-muted">Periksa kembali pesanan Anda sebelum melakukan pembayaran.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-basket fa-4x text-muted mb-3"></i>
                        <h5>Keranjang Anda Kosong</h5>
                        <p class="text-muted">Silakan cari obat yang Anda butuhkan terlebih dahulu.</p>
                        <a href="medicines.php" class="btn btn-primary-green mt-2">Cari Obat</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th width="15%">Kuantitas</th>
                                    <th>Subtotal</th>
                                    <th width="10%">Hapus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = 0;
                                foreach ($_SESSION['cart'] as $item): 
                                    $subtotal = $item['harga'] * $item['qty'];
                                    $total += $subtotal;
                                ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($item['nama']); ?></td>
                                        <td>Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm update-qty" data-id="<?php echo $item['id']; ?>" value="<?php echo $item['qty']; ?>" min="1" max="<?php echo $item['stok']; ?>">
                                        </td>
                                        <td class="fw-bold text-primary-green">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-danger remove-item" data-id="<?php echo $item['id']; ?>"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php if (!empty($_SESSION['cart'])): ?>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body">
                <h5 class="fw-bold border-bottom pb-3 mb-3">Ringkasan Belanja</h5>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-muted">Total Harga</span>
                    <span class="fw-bold fs-5 text-primary-green">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                </div>
                <hr>
                <a href="checkout.php" class="btn btn-primary-green w-100 py-2 fw-bold">Lanjut ke Checkout <i class="fas fa-arrow-right ms-2"></i></a>
                <a href="medicines.php" class="btn btn-outline-secondary w-100 py-2 mt-2">Lanjut Belanja</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
$(document).ready(function() {
    $('.update-qty').change(function() {
        let id = $(this).data('id');
        let qty = $(this).val();
        
        $.post('cart.php', {action: 'update', id: id, qty: qty}, function(response) {
            let res = JSON.parse(response);
            if(res.status == 'success') {
                location.reload();
            } else {
                Swal.fire('Error', res.message, 'error').then(() => { location.reload(); });
            }
        });
    });

    $('.remove-item').click(function() {
        let id = $(this).data('id');
        Swal.fire({
            title: 'Hapus dari keranjang?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('cart.php', {action: 'remove', id: id}, function(response) {
                    location.reload();
                });
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
