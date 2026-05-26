-- Database: bengkel_intibaline
-- Dibuat berdasarkan dokumen RKPL Sistem Informasi Bengkel Mobil Intibaline

CREATE DATABASE IF NOT EXISTS bengkel_intibaline;
USE bengkel_intibaline;

-- 1. Tabel User (Admin, Mekanik, Owner)
CREATE TABLE User (
    id_user VARCHAR(50) PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Mekanik', 'Owner') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Sparepart
CREATE TABLE Sparepart (
    id_sparepart VARCHAR(50) PRIMARY KEY,
    nama_sparepart VARCHAR(150) NOT NULL,
    stok INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
    satuan VARCHAR(20) NOT NULL,
    harga DECIMAL(15,2) NOT NULL DEFAULT 0 CHECK (harga >= 0)
);

-- 3. Tabel Transaksi
CREATE TABLE Transaksi (
    id_transaksi VARCHAR(50) PRIMARY KEY,
    jenis_transaksi ENUM('Penjualan', 'Servis') NOT NULL,
    tanggal_transaksi DATE NOT NULL,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    id_admin VARCHAR(50) NOT NULL,
    FOREIGN KEY (id_admin) REFERENCES User(id_user) ON UPDATE CASCADE
);

-- 4. Tabel Detail Transaksi (Relasi M:N Transaksi & Sparepart)
CREATE TABLE detail_transaksi (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi VARCHAR(50) NOT NULL,
    id_sparepart VARCHAR(50) NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    harga_satuan DECIMAL(15,2) NOT NULL,
    subtotal DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (id_transaksi) REFERENCES Transaksi(id_transaksi) ON DELETE CASCADE,
    FOREIGN KEY (id_sparepart) REFERENCES Sparepart(id_sparepart) ON UPDATE CASCADE
);

-- 5. Tabel Barang_masuk (Perbaikan: tanggal_masuk)
CREATE TABLE Barang_masuk (
    id_barang_masuk VARCHAR(50) PRIMARY KEY,
    tanggal_masuk DATE NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    keterangan TEXT,
    id_admin VARCHAR(50) NOT NULL,
    id_sparepart VARCHAR(50) NOT NULL,
    FOREIGN KEY (id_admin) REFERENCES User(id_user),
    FOREIGN KEY (id_sparepart) REFERENCES Sparepart(id_sparepart)
);

-- 6. Tabel Barang_keluar (Perbaikan: tanggal_keluar)
CREATE TABLE Barang_keluar (
    id_barang_keluar VARCHAR(50) PRIMARY KEY,
    tanggal_keluar DATE NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    keterangan TEXT,
    id_admin VARCHAR(50) NOT NULL,
    id_sparepart VARCHAR(50) NOT NULL,
    FOREIGN KEY (id_admin) REFERENCES User(id_user),
    FOREIGN KEY (id_sparepart) REFERENCES Sparepart(id_sparepart)
);

-- 7. Tabel penggunaan_sparepart (Oleh Mekanik)
CREATE TABLE penggunaan_sparepart (
    id_penggunaan VARCHAR(50) PRIMARY KEY,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    tanggal DATE NOT NULL,
    keterangan TEXT,
    id_sparepart VARCHAR(50) NOT NULL,
    id_mekanik VARCHAR(50) NOT NULL,
    FOREIGN KEY (id_sparepart) REFERENCES Sparepart(id_sparepart),
    FOREIGN KEY (id_mekanik) REFERENCES User(id_user)
);