<nav id="sidebar">
    <div class="sidebar-header text-center">
        <h4><i class="fas fa-plus-square text-primary-green fa-2x mb-2"></i><br>Apotek Sehat</h4>
        <small class="text-muted">Role: <?php echo ucfirst($_SESSION['role'] ?? ''); ?></small>
    </div>

    <ul class="list-unstyled components">
        <?php $role = $_SESSION['role'] ?? ''; ?>
        
        <?php if ($role == 'admin'): ?>
            <li><a href="/sistem-apotek/admin/index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li><a href="/sistem-apotek/admin/users.php"><i class="fas fa-users me-2"></i> Kelola Users</a></li>
            <li><a href="/sistem-apotek/admin/suppliers.php"><i class="fas fa-truck me-2"></i> Data Supplier</a></li>
            <li><a href="/sistem-apotek/admin/reports.php"><i class="fas fa-chart-bar me-2"></i> Laporan</a></li>
        <?php endif; ?>

        <?php if ($role == 'staff'): ?>
            <li><a href="/sistem-apotek/staff/index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li><a href="/sistem-apotek/staff/categories.php"><i class="fas fa-tags me-2"></i> Kategori Obat</a></li>
            <li><a href="/sistem-apotek/staff/medicines.php"><i class="fas fa-pills me-2"></i> Data Obat</a></li>
            <li><a href="/sistem-apotek/staff/substitutes.php"><i class="fas fa-exchange-alt me-2"></i> Substitusi Obat</a></li>
            <li><a href="/sistem-apotek/staff/purchases.php"><i class="fas fa-shopping-basket me-2"></i> Pembelian (Supplier)</a></li>
            <li><a href="/sistem-apotek/staff/expiration.php"><i class="fas fa-exclamation-triangle me-2"></i> Cek Kadaluarsa</a></li>
        <?php endif; ?>

        <?php if ($role == 'buyer'): ?>
            <li><a href="/sistem-apotek/buyer/index.php"><i class="fas fa-home me-2"></i> Beranda</a></li>
            <li><a href="/sistem-apotek/buyer/medicines.php"><i class="fas fa-search me-2"></i> Cari Obat</a></li>
            <li><a href="/sistem-apotek/buyer/prescription.php"><i class="fas fa-file-prescription me-2"></i> Upload Resep</a></li>
            <li><a href="/sistem-apotek/buyer/cart.php"><i class="fas fa-shopping-cart me-2"></i> Keranjang Belanja</a></li>
            <li><a href="/sistem-apotek/buyer/transactions.php"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a></li>
        <?php endif; ?>

        <?php if ($role == 'cashier'): ?>
            <li><a href="/sistem-apotek/cashier/index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li><a href="/sistem-apotek/cashier/pos.php"><i class="fas fa-cash-register me-2"></i> Kasir / POS</a></li>
            <li><a href="/sistem-apotek/cashier/settle_prescription.php"><i class="fas fa-file-prescription me-2"></i> Selesaikan Resep</a></li>
            <li><a href="/sistem-apotek/cashier/transactions.php"><i class="fas fa-receipt me-2"></i> Riwayat Transaksi</a></li>
        <?php endif; ?>

        <?php if ($role == 'pharmacist'): ?>
            <li><a href="/sistem-apotek/pharmacist/index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li><a href="/sistem-apotek/pharmacist/prescriptions.php"><i class="fas fa-check-circle me-2"></i> Validasi Resep</a></li>
            <li><a href="/sistem-apotek/pharmacist/compounding.php"><i class="fas fa-mortar-pestle me-2"></i> Antrean Racikan</a></li>
            <li><a href="/sistem-apotek/pharmacist/sipnap.php"><i class="fas fa-file-medical-alt me-2"></i> Laporan SIPNAP</a></li>
        <?php endif; ?>
    </ul>
</nav>
