<?php
require_once '../auth/middleware.php';
checkRole(['pharmacist']);
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    die("ID Racikan tidak valid.");
}

$stmt = $conn->prepare("
    SELECT 
        rck.*, 
        rsp.nama_klinik, 
        rsp.tanggal_upload, 
        u.nama AS pasien, 
        apt.nama AS apoteker
    FROM racikan rck
    JOIN resep rsp ON rck.resep_id = rsp.id_resep
    JOIN pembeli p ON rsp.pembeli_id = p.id_pembeli
    JOIN users u ON p.user_id = u.id
    LEFT JOIN users apt ON rck.apoteker_id = apt.id
    WHERE rck.id_racikan = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Data racikan tidak ditemukan.");
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Etiket Obat - #RCK-<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?></title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .label-container {
            background-color: white;
            width: 300px;
            padding: 15px;
            border: 2px solid #000;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #2ecc71;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        .header h3 {
            margin: 0;
            color: #27ae60;
            font-size: 18px;
            font-weight: bold;
        }

        .header p {
            margin: 2px 0 0;
            font-size: 12px;
            color: #555;
        }

        .patient-info {
            font-size: 14px;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .patient-info strong {
            display: inline-block;
            width: 70px;
        }

        .instruction-box {
            border: 1px solid #ccc;
            padding: 10px;
            background-color: #f9f9f9;
            text-align: center;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .instruction-title {
            font-size: 12px;
            color: #777;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .dosis {
            font-size: 18px;
            font-weight: bold;
            color: #000;
            margin: 0;
        }

        .catatan {
            font-size: 13px;
            color: #d35400;
            margin-top: 5px;
            font-weight: 500;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #888;
            border-top: 1px dashed #ccc;
            padding-top: 5px;
        }

        /* Print Specific Styles */
        @media print {
            body {
                background-color: white;
                height: auto;
                display: block;
            }
            .label-container {
                box-shadow: none;
                margin: 0;
                padding: 15px;
                width: 100%;
                max-width: 300px;
                border: 2px solid #000;
            }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="label-container">
        
        <div class="header">
            <h3>APOTEK SEHAT</h3>
            <p>SIA: 123/SIA/DPMPTSP/2026</p>
            <p>Apoteker: <?php echo !empty($data['apoteker']) ? htmlspecialchars($data['apoteker']) : 'Farmasis'; ?></p>
        </div>

        <div class="patient-info">
            <div><strong>No.</strong> : #RCK-<?php echo str_pad($data['id_racikan'], 5, '0', STR_PAD_LEFT); ?></div>
            <div><strong>Tgl</strong> : <?php echo date('d-m-Y', strtotime($data['tanggal_upload'])); ?></div>
            <div><strong>Pasien</strong> : <?php echo htmlspecialchars($data['pasien']); ?></div>
            <div><strong>Klinik</strong> : <?php echo htmlspecialchars($data['nama_klinik']); ?></div>
        </div>

        <div class="instruction-box">
            <div class="instruction-title">Aturan Pakai</div>
            <p class="dosis"><?php echo htmlspecialchars($data['dosis']); ?></p>
            
            <?php if (!empty(trim($data['catatan'])) && $data['catatan'] != '-'): ?>
                <div class="catatan">* <?php echo htmlspecialchars($data['catatan']); ?></div>
            <?php endif; ?>
        </div>

        <div class="footer">
            <span>Paraf: _______</span>
            <span>Semoga Lekas Sembuh</span>
        </div>

    </div>

</body>
</html>
