<?php
require_once '../auth/middleware.php';
checkRole(['buyer']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST' || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$pembeli_id = $conn->query("SELECT id_pembeli FROM pembeli WHERE user_id = $user_id")->fetch_assoc()['id_pembeli'];
$metode_bayar = $conn->real_escape_string($_POST['metode_bayar']);

$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['harga'] * $item['qty'];
}

// In a real application, you would integrate Midtrans or another payment gateway here.
// For this project, we will simulate a successful payment and create the transaction.

$conn->begin_transaction();
try {
    // 1. Create Transaction (Assuming it's an online order, kasir_id can be NULL or we assign an admin later. The schema allows kasir_id to be NULL).
    // The schema says: FOREIGN KEY (kasir_id) REFERENCES users(id). If kasir_id is INT and allows NULL, we can set it NULL.
    // If it throws an error because kasir_id is not nullable in your DB (wait, I created `kasir_id INT`), it's nullable by default unless `NOT NULL` is specified.
    
    $stmt = $conn->prepare("INSERT INTO transaksi (pembeli_id, kasir_id, total, metode_bayar, status) VALUES (?, NULL, ?, ?, 'paid')");
    $stmt->bind_param("ids", $pembeli_id, $total, $metode_bayar);
    $stmt->execute();
    $trans_id = $conn->insert_id;

    // 2. Insert Details & Reduce Stock
    $stmt_det = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, obat_id, qty, harga, subtotal) VALUES (?, ?, ?, ?, ?)");
    $stmt_upd = $conn->prepare("UPDATE obat SET stok = stok - ? WHERE id_obat = ? AND stok >= ?");

    foreach ($_SESSION['cart'] as $item) {
        $subtotal = $item['qty'] * $item['harga'];
        $stmt_det->bind_param("iiidd", $trans_id, $item['id'], $item['qty'], $item['harga'], $subtotal);
        $stmt_det->execute();

        // Reduce stock securely
        $stmt_upd->bind_param("iii", $item['qty'], $item['id'], $item['qty']);
        $stmt_upd->execute();
        
        if($stmt_upd->affected_rows == 0) {
            throw new Exception("Stok obat '{$item['nama']}' habis saat pesanan diproses.");
        }
    }

    $conn->commit();
    
    // Clear cart
    unset($_SESSION['cart']);
    
    // Redirect to success page
    header("Location: order_success.php?id=$trans_id");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    echo "<script>alert('Terjadi kesalahan: " . $e->getMessage() . "'); window.location='cart.php';</script>";
}
?>
