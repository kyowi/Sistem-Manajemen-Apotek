CREATE DATABASE IF NOT EXISTS apotek_db;
USE apotek_db;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'buyer', 'staff', 'cashier', 'pharmacist') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: pembeli
CREATE TABLE IF NOT EXISTS pembeli (
    id_pembeli INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    no_hp VARCHAR(20),
    alamat TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table: kategori_obat
CREATE TABLE IF NOT EXISTS kategori_obat (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
);

-- Table: obat
CREATE TABLE IF NOT EXISTS obat (
    id_obat INT AUTO_INCREMENT PRIMARY KEY,
    kode_obat VARCHAR(20) NOT NULL UNIQUE,
    nama_obat VARCHAR(100) NOT NULL,
    kategori_id INT NOT NULL,
    kandungan TEXT,
    harga_beli DECIMAL(10,2) NOT NULL,
    harga_jual DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    satuan VARCHAR(20) NOT NULL,
    tanggal_expired DATE NOT NULL,
    is_racikan BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (kategori_id) REFERENCES kategori_obat(id_kategori)
);

-- Table: substitusi_obat
CREATE TABLE IF NOT EXISTS substitusi_obat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    obat_asal INT NOT NULL,
    obat_pengganti INT NOT NULL,
    FOREIGN KEY (obat_asal) REFERENCES obat(id_obat) ON DELETE CASCADE,
    FOREIGN KEY (obat_pengganti) REFERENCES obat(id_obat) ON DELETE CASCADE
);

-- Table: supplier
CREATE TABLE IF NOT EXISTS supplier (
    id_supplier INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat TEXT,
    telepon VARCHAR(20),
    jadwal_kirim VARCHAR(50)
);

-- Table: pembelian_obat (Supplier Orders)
CREATE TABLE IF NOT EXISTS pembelian_obat (
    id_pembelian INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    tanggal DATE NOT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    FOREIGN KEY (supplier_id) REFERENCES supplier(id_supplier)
);

-- Table: detail_pembelian
CREATE TABLE IF NOT EXISTS detail_pembelian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pembelian_id INT NOT NULL,
    obat_id INT NOT NULL,
    qty INT NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pembelian_id) REFERENCES pembelian_obat(id_pembelian) ON DELETE CASCADE,
    FOREIGN KEY (obat_id) REFERENCES obat(id_obat)
);

-- Table: resep
CREATE TABLE IF NOT EXISTS resep (
    id_resep INT AUTO_INCREMENT PRIMARY KEY,
    pembeli_id INT NOT NULL,
    file_resep VARCHAR(255) NOT NULL,
    nama_klinik VARCHAR(100),
    nomor_resep VARCHAR(50),
    status ENUM('pending', 'validated', 'rejected') DEFAULT 'pending',
    tanggal_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pembeli_id) REFERENCES pembeli(id_pembeli) ON DELETE CASCADE
);

-- Table: racikan
CREATE TABLE IF NOT EXISTS racikan (
    id_racikan INT AUTO_INCREMENT PRIMARY KEY,
    resep_id INT NOT NULL,
    apoteker_id INT,
    dosis TEXT NOT NULL,
    catatan TEXT,
    status ENUM('queue', 'compounding', 'ready', 'completed') DEFAULT 'queue',
    FOREIGN KEY (resep_id) REFERENCES resep(id_resep) ON DELETE CASCADE,
    FOREIGN KEY (apoteker_id) REFERENCES users(id)
);

-- Table: transaksi
CREATE TABLE IF NOT EXISTS transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    pembeli_id INT,
    kasir_id INT,
    resep_id INT,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    metode_bayar ENUM('Cash', 'QRIS', 'Transfer') NOT NULL,
    status ENUM('pending', 'paid', 'cancelled') DEFAULT 'pending',
    FOREIGN KEY (pembeli_id) REFERENCES pembeli(id_pembeli),
    FOREIGN KEY (kasir_id) REFERENCES users(id),
    FOREIGN KEY (resep_id) REFERENCES resep(id_resep)
);

-- Table: detail_transaksi
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    obat_id INT NOT NULL,
    qty INT NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
    FOREIGN KEY (obat_id) REFERENCES obat(id_obat)
);

-- Table: etiket
CREATE TABLE IF NOT EXISTS etiket (
    id_etiket INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    aturan_pakai TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE
);

-- Table: sipnap_report
CREATE TABLE IF NOT EXISTS sipnap_report (
    id_report INT AUTO_INCREMENT PRIMARY KEY,
    bulan INT NOT NULL,
    tahun INT NOT NULL,
    file_laporan VARCHAR(255) NOT NULL,
    tanggal_kirim TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed Data
-- Password is 'password123'
INSERT INTO users (nama, username, password, role) VALUES 
('Super Admin', 'admin', '$2y$10$HQPOhfiuwX1.Jhi3/XfbQ.hVKUtCfBEhLt63nKQSEuOyT3511Zli.', 'admin'),
('John Buyer', 'buyer1', '$2y$10$HQPOhfiuwX1.Jhi3/XfbQ.hVKUtCfBEhLt63nKQSEuOyT3511Zli.', 'buyer'),
('Sarah Staff', 'staff1', '$2y$10$HQPOhfiuwX1.Jhi3/XfbQ.hVKUtCfBEhLt63nKQSEuOyT3511Zli.', 'staff'),
('Mike Cashier', 'cashier1', '$2y$10$HQPOhfiuwX1.Jhi3/XfbQ.hVKUtCfBEhLt63nKQSEuOyT3511Zli.', 'cashier'),
('Dr. Emma Pharmacist', 'pharmacist1', '$2y$10$HQPOhfiuwX1.Jhi3/XfbQ.hVKUtCfBEhLt63nKQSEuOyT3511Zli.', 'pharmacist');

INSERT INTO pembeli (user_id, no_hp, alamat) VALUES 
(2, '081234567890', 'Jl. Merdeka No. 1, Jakarta');

INSERT INTO kategori_obat (nama_kategori) VALUES 
('Antibiotik'), ('Analgesik'), ('Vitamin'), ('Obat Bebas'), ('Obat Keras');

INSERT INTO obat (kode_obat, nama_obat, kategori_id, kandungan, harga_beli, harga_jual, stok, satuan, tanggal_expired, is_racikan) VALUES 
('OBT-001', 'Amoxicillin 500mg', 1, 'Amoxicillin', 5000, 7500, 100, 'Strip', '2027-12-31', FALSE),
('OBT-002', 'Paracetamol 500mg', 2, 'Paracetamol', 2000, 3000, 200, 'Strip', '2028-05-15', FALSE),
('OBT-003', 'Vitamin C 1000mg', 3, 'Ascorbic Acid', 15000, 20000, 50, 'Botol', '2026-10-10', FALSE),
('OBT-004', 'Bahan Racik A', 5, 'Active A', 1000, 2000, 500, 'Gram', '2027-01-01', TRUE);

INSERT INTO substitusi_obat (obat_asal, obat_pengganti) VALUES 
(1, 2); -- Dummy substitution for demo

INSERT INTO supplier (nama_supplier, alamat, telepon, jadwal_kirim) VALUES 
('PT. Pharma Sejahtera', 'Jl. Industri No. 10', '021-9876543', 'Wednesday, Saturday'),
('CV. Medika Global', 'Jl. Sehat No. 5', '021-1234567', 'Monday, Thursday');
