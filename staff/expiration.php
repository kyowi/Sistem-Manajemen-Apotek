<?php
require_once '../auth/middleware.php';
checkRole(['staff']);
require_once '../config/database.php';

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-exclamation-triangle text-warning"></i> Monitoring Kadaluarsa Obat</h3>
        <p class="text-muted">Menampilkan daftar obat yang sudah kadaluarsa atau akan kadaluarsa dalam 3 bulan ke depan.</p>
    </div>
</div>

<div class="card border-warning">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover datatable">
                <thead class="table-light">
                    <tr>
                        <th>Kode Obat</th>
                        <th>Nama Obat</th>
                        <th>Kategori</th>
                        <th>Stok Tersisa</th>
                        <th>Tanggal Expired</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT o.*, k.nama_kategori 
                            FROM obat o 
                            JOIN kategori_obat k ON o.kategori_id = k.id_kategori 
                            WHERE o.tanggal_expired <= DATE_ADD(CURRENT_DATE(), INTERVAL 3 MONTH)
                            ORDER BY o.tanggal_expired ASC";
                    $result = $conn->query($sql);

                    while ($row = $result->fetch_assoc()) {
                        $is_expired = strtotime($row['tanggal_expired']) < time();
                        $status_badge = $is_expired 
                            ? '<span class="badge bg-danger">Sudah Kadaluarsa</span>' 
                            : '<span class="badge bg-warning text-dark">Mendekati Kadaluarsa</span>';
                        
                        echo "<tr>
                                <td>{$row['kode_obat']}</td>
                                <td>{$row['nama_obat']}</td>
                                <td>{$row['nama_kategori']}</td>
                                <td>{$row['stok']} {$row['satuan']}</td>
                                <td class='" . ($is_expired ? 'text-danger fw-bold' : '') . "'>{$row['tanggal_expired']}</td>
                                <td>{$status_badge}</td>
                              </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
