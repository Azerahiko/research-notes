CREATE DATABASE IF NOT EXISTS db_research_notes CHARACTER
SET
    utf8mb4 COLLATE utf8mb4_unicode_ci;

USE db_research_notes;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    foto_profil VARCHAR(255) NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    nama_fitur VARCHAR(100) NOT NULL,
    isi_catatan TEXT NOT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE findings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    note_id INT NULL,
    nama_fitur VARCHAR(100) NOT NULL,
    lokasi_halaman VARCHAR(150) NOT NULL,
    kategori ENUM ('UI/UX', 'Sistem', 'Keamanan') NOT NULL,
    keparahan ENUM ('Rendah', 'Sedang', 'Tinggi') NOT NULL DEFAULT 'Sedang',
    masalah TEXT NOT NULL,
    dampak TEXT NULL,
    solusi TEXT NULL,
    bukti_gambar VARCHAR(255) NULL,
    status ENUM ('Baru', 'Dianalisis', 'Selesai') NOT NULL DEFAULT "Baru",
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (note_id) REFERENCES notes (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

INSERT INTO
    users (nama, username, password)
VALUES
    (
        'Haikal Faturrahaman Faizera',
        'admin',
        '$2y$12$9azd8CUv7LEIZziVhm4vsOq8EOzvK3/nEE7W5c6UHvaq4qOriC3qG'
    );