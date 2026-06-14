<?php
/**
 * payment_prescription.php
 * Creates a transaction record for a redeemed prescription.
 *
 * - Sets total = 0 (cashier will settle the actual amount at pickup)
 * - Links transaksi.resep_id to the prescription
 * - Updates resep.status to 'redeemed' so it can't be redeemed twice
 *
 * Note: The `transaksi` table already has a `resep_id` column (see apotek_db.sql line 113).
 * We need to ensure the column allows NULL for non-prescription transactions (it does,
 * since it has no NOT NULL constraint).
 */
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: prescription.php");
    exit();
}

$user_id    = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];

$id_racikan  = (int)($_POST['id_racikan'] ?? 0);
$id_resep    = (int)($_POST['id_resep']   ?? 0);
$metode_bayar = $conn->real_escape_string($_POST['metode_bayar'] ?? 'Cash');

if (!$id_racikan || !$id_resep) {
    header("Location: prescription.php");
    exit();
}

// Final security check: verify ownership & status
$stmt = $conn->prepare("
    SELECT rck.id_racikan, rsp.id_resep
    FROM racikan rck
    JOIN resep rsp ON rck.resep_id = rsp.id_resep
    WHERE rck.id_racikan = ?
      AND rsp.id_resep   = ?
      AND rsp.pembeli_id = ?
      AND rsp.status     = 'validated'
      AND rck.status     = 'ready'
");
$stmt->bind_param("iii", $id_racikan, $id_resep, $pembeli_id);
$stmt->execute();
$check = $stmt->get_result()->fetch_assoc();

if (!$check) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Error', 'Resep tidak valid, sudah ditebus, atau tidak ditemukan.', 'error')
                .then(() => window.location = 'prescription.php');
        });
    </script>";
    include '../includes/header.php';
    include '../includes/footer.php';
    exit();
}

$conn->begin_transaction();
try {
    // 1. Create transaction (total = 0 placeholder; cashier finalizes amount at counter)
    $total = 0;
    $stmt_trx = $conn->prepare("
        INSERT INTO transaksi (pembeli_id, kasir_id, resep_id, total, metode_bayar, status)
        VALUES (?, NULL, ?, ?, ?, 'waiting_cashier')
    ");
    $stmt_trx->bind_param("iids", $pembeli_id, $id_resep, $total, $metode_bayar);
    $stmt_trx->execute();
    $trans_id = $conn->insert_id;

    // 2. Mark prescription as redeemed so it can't be redeemed again
    $stmt_rck = $conn->prepare("UPDATE racikan SET status = 'completed' WHERE id_racikan = ?");
    $stmt_rck->bind_param("i", $id_racikan);
    $stmt_rck->execute();

    $stmt_rsp = $conn->prepare("UPDATE resep SET status = 'redeemed' WHERE id_resep = ?");
    $stmt_rsp->bind_param("i", $id_resep);
    $stmt_rsp->execute();

    $conn->commit();

    // Redirect to success page
    header("Location: order_success.php?id=$trans_id&type=prescription");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire('Terjadi Kesalahan', '" . addslashes($e->getMessage()) . "', 'error')
                .then(() => window.location = 'prescription.php');
        });
    </script>";
    include '../includes/header.php';
    include '../includes/footer.php';
}
?>
