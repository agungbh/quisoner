CREATE DATABASE IF NOT EXISTS quisoener;
USE quisoener;

CREATE TABLE IF NOT EXISTS tabel_quisoner (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(15) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    whatsapp VARCHAR(15) NOT NULL,
    tempat_tinggal VARCHAR(255) NOT NULL,
    sekolah VARCHAR(100) NOT NULL,
    beasiswa ENUM('Ya', 'Tidak') NOT NULL,
    jenis_beasiswa VARCHAR(50) DEFAULT NULL,
    memilih_ubsi VARCHAR(50) NOT NULL,
    mengetahui_ubsi VARCHAR(50) NOT NULL,
    minat_kompetensi VARCHAR(50) NOT NULL,
    aktivitas_organisasi VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'markom') NOT NULL
);

-- Default passwords are 'admin123' and 'markom123'
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$7rEVpPypaI.KxX/eMby9QuXn5lXFCEWw3uK7hH4H62f1pAWhM8v9.', 'admin'),
('markom', '$2y$10$R9n7vYI206mHwWhWbFm8OOMf5p1m78H7Rz/fI0BBy46A0G0mYBeXG', 'markom')
ON DUPLICATE KEY UPDATE username=username;