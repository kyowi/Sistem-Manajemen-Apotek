<?php
require_once '../auth/middleware.php';
checkRole(['pharmacist']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_laporan'])) {
    $bulan = (int)$_POST['bulan'];
    $tahun = (int)$_POST['tahun'];
    
    $target_dir = "../uploads/resep/"; // using same dir for simplicity or create new
    $file_name = time() . '_' . basename($_FILES["file_laporan"]["name"]);
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($_FILES["file_laporan"]["tmp_name"], $target_file)) {
        $stmt = $conn->prepare("INSERT INTO sipnap_report (bulan, tahun, file_laporan) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $bulan, $tahun, $file_name);
        if ($stmt->execute()) {
            echo "<script>alert('Laporan SIPNAP berhasil diunggah dan disimpan!'); window.location='sipnap.php';</script>";
        } else {
            echo "<script>alert('Gagal menyimpan ke database.');</script>";
        }
    } else {
        echo "<script>alert('Gagal mengunggah file.');</script>";
    }
}

include '../includes/header.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="fw-bold"><i class="fas fa-file-medical-alt"></i> Pelaporan SIPNAP</h3>
        <p class="text-muted">Pelaporan Narkotika dan Psikotropika (SIPNAP) bulanan.</p>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white fw-bold">Kirim Laporan Baru</div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label>Bulan</label>
                        <select name="bulan" class="form-select" required>
                            <?php for($i=1; $i<=12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i == date('n') ? 'selected' : ''; ?>><?php echo date('F', mktime(0, 0, 0, $i, 10)); ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Tahun</label>
                        <select name="tahun" class="form-select" required>
                            <?php for($i=date('Y')-2; $i<=date('Y'); $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i == date('Y') ? 'selected' : ''; ?>><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>File Laporan (.pdf / .xlsx)</label>
                        <input type="file" name="file_laporan" class="form-control" accept=".pdf,.xlsx,.xls" required>
                    </div>
                    <button type="submit" class="btn btn-primary-green w-100"><i class="fas fa-upload"></i> Unggah Laporan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white fw-bold">Riwayat Pelaporan</div>
            <div class="card-body">
                <table class="table table-bordered datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Bulan/Tahun</th>
                            <th>Tanggal Kirim</th>
                            <th>File</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $res = $conn->query("SELECT * FROM sipnap_report ORDER BY tahun DESC, bulan DESC");
                        while ($r = $res->fetch_assoc()) {
                            $monthName = date('F', mktime(0, 0, 0, $r['bulan'], 10));
                            echo "<tr>
                                    <td>{$monthName} {$r['tahun']}</td>
                                    <td>{$r['tanggal_kirim']}</td>
                                    <td><a href='../uploads/resep/{$r['file_laporan']}' target='_blank' class='btn btn-sm btn-info'><i class='fas fa-download'></i> Unduh</a></td>
                                  </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
