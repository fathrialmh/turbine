CREATE DATABASE IF NOT EXISTS turbine_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE turbine_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS invoices;
DROP TABLE IF EXISTS surat_jalan_detail;
DROP TABLE IF EXISTS surat_jalan;
DROP TABLE IF EXISTS barang_masuk_detail;
DROP TABLE IF EXISTS barang_masuk;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    alamat TEXT NULL,
    telepon VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    npwp VARCHAR(50) NULL,
    tipe ENUM('lokal', 'impor') NOT NULL DEFAULT 'lokal',
    negara_asal VARCHAR(80) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    alamat TEXT NULL,
    telepon VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    npwp VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE barang (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(180) NOT NULL,
    satuan VARCHAR(20) NOT NULL DEFAULT 'PCS',
    harga_beli DECIMAL(15,2) NOT NULL DEFAULT 0,
    harga_jual DECIMAL(15,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    tipe ENUM('lokal', 'impor') NOT NULL DEFAULT 'lokal',
    supplier_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_barang_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE barang_masuk (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nomor VARCHAR(30) NOT NULL UNIQUE,
    tanggal DATE NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    tipe ENUM('lokal', 'impor') NOT NULL DEFAULT 'lokal',
    nomor_bc VARCHAR(50) NULL,
    tanggal_bc DATE NULL,
    pelabuhan VARCHAR(100) NULL,
    negara_asal VARCHAR(80) NULL,
    total_nilai DECIMAL(15,2) NOT NULL DEFAULT 0,
    keterangan TEXT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bm_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bm_user FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE barang_masuk_detail (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    barang_masuk_id INT UNSIGNED NOT NULL,
    barang_id INT UNSIGNED NOT NULL,
    qty INT NOT NULL,
    harga_beli DECIMAL(15,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bmd_bm FOREIGN KEY (barang_masuk_id) REFERENCES barang_masuk(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_bmd_barang FOREIGN KEY (barang_id) REFERENCES barang(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE surat_jalan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nomor VARCHAR(30) NOT NULL UNIQUE,
    tanggal DATE NOT NULL,
    customer_id INT UNSIGNED NOT NULL,
    alamat_kirim TEXT NULL,
    no_po VARCHAR(60) NULL,
    no_polisi VARCHAR(30) NULL,
    sopir VARCHAR(80) NULL,
    tipe_pajak ENUM('kena_pajak', 'tidak_kena_pajak') NOT NULL DEFAULT 'tidak_kena_pajak',
    ppn_persen DECIMAL(5,2) NOT NULL DEFAULT 11.00,
    status ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
    pembayaran VARCHAR(50) NULL DEFAULT 'C.O.D',
    keterangan TEXT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sj_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sj_user FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE surat_jalan_detail (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    surat_jalan_id INT UNSIGNED NOT NULL,
    barang_id INT UNSIGNED NOT NULL,
    qty INT NOT NULL,
    harga DECIMAL(15,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sjd_sj FOREIGN KEY (surat_jalan_id) REFERENCES surat_jalan(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sjd_barang FOREIGN KEY (barang_id) REFERENCES barang(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nomor VARCHAR(30) NOT NULL UNIQUE,
    tanggal DATE NOT NULL,
    surat_jalan_id INT UNSIGNED NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    diskon_persen DECIMAL(5,2) NOT NULL DEFAULT 0,
    diskon_nilai DECIMAL(15,2) NOT NULL DEFAULT 0,
    ppn DECIMAL(15,2) NOT NULL DEFAULT 0,
    ongkos_kirim DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    dp DECIMAL(15,2) NOT NULL DEFAULT 0,
    sisa DECIMAL(15,2) NOT NULL DEFAULT 0,
    pembayaran VARCHAR(50) NULL DEFAULT 'Transfer',
    keterangan TEXT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inv_sj FOREIGN KEY (surat_jalan_id) REFERENCES surat_jalan(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_inv_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_inv_user FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

INSERT INTO users (username, password, nama, role) VALUES
('admin', '$2y$12$chs3hMFocVbT863VjSKyQ.eLWJ5eKLjNSZVXCJR.O21VbS5mVb2Ba', 'Administrator', 'admin');

INSERT INTO suppliers (kode, nama, alamat, telepon, email, npwp, tipe, negara_asal) VALUES
('SUP-0001', 'PT Lokal Jaya', 'Bandung', '081200000001', 'lokaljaya@example.com', NULL, 'lokal', NULL),
('SUP-0002', 'Global Vent Import', 'Jakarta', '081200000002', 'globalvent@example.com', NULL, 'impor', 'China');

INSERT INTO customers (kode, nama, alamat, telepon, email, npwp) VALUES
('CUS-0001', 'PT Tani Jaya Santosa', 'Bandung', '081300000001', 'tani@example.com', NULL),
('CUS-0002', 'Bpk. Anwar', 'Bandung', '081300000002', NULL, NULL),
('CUS-0003', 'PT Sukses Investa Anugrah Propertindo', 'Jakarta', '081300000003', NULL, NULL);

INSERT INTO barang (kode, nama, satuan, harga_beli, harga_jual, stok, tipe, supplier_id) VALUES
('BRG-0001', 'TURBINE VENTILATOR AJT24 + ADAPTOR 32', 'PCS', 900000, 1410000, 50, 'lokal', 1),
('BRG-0002', 'TURBINE VENTILATOR AJT30 + ADAPTOR 35', 'PCS', 1450000, 2100000, 30, 'lokal', 1),
('BRG-0003', 'ADAPTOR AJT 24', 'PCS', 230000, 370000, 100, 'impor', 2);
