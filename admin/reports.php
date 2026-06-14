<?php
namespace Safe {
    if (!function_exists('Safe\class_alias')) {
        function class_alias($class, $alias, $autoload = true) {
            return \class_alias($class, $alias, $autoload);
        }
    }
}

namespace {
    require 'C:\xampp\htdocs\sistem-apotek\autoload.php';
    require_once '../auth/middleware.php';
    checkRole(['admin']);
    require_once '../config/database.php';

    // Include Composer Autoload for Dompdf and PhpSpreadsheet
    if (file_exists('../vendor/autoload.php')) {
        require '../vendor/autoload.php';
    }

    use Dompdf\Dompdf;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    if (isset($_GET['action'])) {
        $type = $_GET['action'];
        $format = $_GET['format'] ?? 'pdf';
        
        // Determine Query Based on Type
        if ($type == 'sales') {
            $title = "Laporan Penjualan (Semua)";
            $sql = "SELECT t.id_transaksi as id, t.tanggal, t.total, t.metode_bayar as info1, u.nama as info2 FROM transaksi t JOIN users u ON t.kasir_id = u.id WHERE t.status = 'paid'";
            $headers = ['ID', 'Tanggal', 'Kasir', 'Metode Bayar', 'Total'];
        } elseif ($type == 'inventory') {
            $title = "Laporan Inventaris & Stok";
            $sql = "SELECT kode_obat as id, nama_obat as tanggal, stok as total, satuan as info1, harga_jual as info2 FROM obat";
            $headers = ['Kode', 'Nama Obat', 'Stok', 'Satuan', 'Harga Jual'];
        } elseif ($type == 'purchases') {
            $title = "Laporan Pembelian ke Supplier";
            $sql = "SELECT p.id_pembelian as id, p.tanggal as tanggal, s.nama_supplier as info1, p.status as info2, p.total as total FROM pembelian_obat p JOIN supplier s ON p.supplier_id = s.id_supplier";
            $headers = ['ID Pembelian', 'Tanggal', 'Supplier', 'Status', 'Total'];
        } else {
            die("Invalid report type.");
        }
        
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            if ($type == 'sales') {
                $data[] = [$row['id'], $row['tanggal'], $row['info2'], $row['info1'], "Rp ".number_format($row['total'], 0, ',', '.')];
            } elseif ($type == 'inventory') {
                $data[] = [$row['id'], $row['tanggal'], $row['total'], $row['info1'], "Rp ".number_format($row['info2'], 0, ',', '.')];
            } elseif ($type == 'purchases') {
                $data[] = [$row['id'], $row['tanggal'], $row['info1'], $row['info2'], "Rp ".number_format($row['total'], 0, ',', '.')];
            }
        }

        if ($format == 'pdf') {
            if (!class_exists('Dompdf\Dompdf')) {
                die("Dompdf library not found. Please wait for Composer to finish or run composer install.");
            }
            $html = "<h2 style='text-align:center;'>$title</h2><hr>";
            $html .= "<table border='1' width='100%' cellpadding='5' cellspacing='0'><thead><tr>";
            foreach ($headers as $h) $html .= "<th>$h</th>";
            $html .= "</tr></thead><tbody>";
            foreach ($data as $row) {
                $html .= "<tr>";
                foreach ($row as $val) $html .= "<td>$val</td>";
                $html .= "</tr>";
            }
            $html .= "</tbody></table>";

            $dompdf = new Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            while (ob_get_level()) { ob_end_clean(); }
            $dompdf->stream("Laporan_" . time() . ".pdf", array("Attachment" => true));
            exit();
        } elseif ($format == 'excel') {
            if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
                die("PhpSpreadsheet library not found. Please wait for Composer to finish or run composer install.");
            }
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Headers
            $col = 'A';
            foreach ($headers as $h) {
                $sheet->setCellValue($col . '1', $h);
                $col++;
            }
            
            // Data
            $rowNum = 2;
            foreach ($data as $row) {
                $col = 'A';
                foreach ($row as $val) {
                    $sheet->setCellValue($col . $rowNum, $val);
                    $col++;
                }
                $rowNum++;
            }
            
            $writer = new Xlsx($spreadsheet);
            while (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="Laporan_'.time().'.xlsx"');
            $writer->save('php://output');
            exit();
        }
    }
    include '../includes/header.php';
    ?>

    <div class="row mb-3">
        <div class="col-12">
            <h3 class="fw-bold"><i class="fas fa-chart-bar"></i> Laporan Sistem</h3>
            <p class="text-muted">Generate laporan dalam format PDF atau Excel.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-cash-register fa-3x text-primary-green mb-3"></i>
                    <h5 class="fw-bold">Laporan Penjualan</h5>
                    <p class="text-muted small">Riwayat transaksi kasir yang sudah lunas.</p>
                    <div class="mt-3">
                        <a href="reports.php?action=sales&format=pdf" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
                        <a href="reports.php?action=sales&format=excel" class="btn btn-outline-success btn-sm"><i class="fas fa-file-excel"></i> Excel</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-boxes fa-3x text-info mb-3"></i>
                    <h5 class="fw-bold">Laporan Inventaris</h5>
                    <p class="text-muted small">Data stok obat, harga jual, dan persediaan.</p>
                    <div class="mt-3">
                        <a href="reports.php?action=inventory&format=pdf" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
                        <a href="reports.php?action=inventory&format=excel" class="btn btn-outline-success btn-sm"><i class="fas fa-file-excel"></i> Excel</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-truck fa-3x text-warning mb-3"></i>
                    <h5 class="fw-bold">Laporan Pembelian</h5>
                    <p class="text-muted small">Riwayat pembelian barang dari supplier.</p>
                    <div class="mt-3">
                        <a href="reports.php?action=purchases&format=pdf" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
                        <a href="reports.php?action=purchases&format=excel" class="btn btn-outline-success btn-sm"><i class="fas fa-file-excel"></i> Excel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php 
    include '../includes/footer.php'; 
} // <-- This brace right here closes the global namespace block at the end of the script.
?>