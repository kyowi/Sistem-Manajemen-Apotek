<?php
require_once 'config/database.php';

$queries = [
    "ALTER TABLE racikan MODIFY COLUMN status ENUM('queue','compounding','ready','completed') DEFAULT 'queue'",
    "ALTER TABLE resep MODIFY COLUMN status ENUM('pending', 'validated', 'rejected', 'redeemed', 'completed') DEFAULT 'pending'",
    "ALTER TABLE transaksi MODIFY COLUMN status ENUM('pending', 'waiting_cashier', 'paid', 'cancelled') DEFAULT 'pending'"
];

foreach ($queries as $q) {
    if ($conn->query($q)) {
        echo "Success: $q\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
?>
