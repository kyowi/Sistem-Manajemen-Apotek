-- Fix racikan table ENUM
ALTER TABLE racikan MODIFY COLUMN status ENUM('queue','compounding','ready','completed') DEFAULT 'queue';

-- Fix resep table ENUM to include redeemed and completed
ALTER TABLE resep MODIFY COLUMN status ENUM('pending', 'validated', 'rejected', 'redeemed', 'completed') DEFAULT 'pending';

-- Fix transaksi table ENUM to include waiting_cashier
ALTER TABLE transaksi MODIFY COLUMN status ENUM('pending', 'waiting_cashier', 'paid', 'cancelled') DEFAULT 'pending';
