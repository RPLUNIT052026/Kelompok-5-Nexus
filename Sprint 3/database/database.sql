CREATE DATABASE IF NOT EXISTS nexus_time
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE nexus_time;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    gender VARCHAR(20) DEFAULT 'Unisex',
    category VARCHAR(50) DEFAULT 'Klasik',
    price DECIMAL(15,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    description TEXT,
    image VARCHAR(500) DEFAULT '',
    case_color VARCHAR(20) DEFAULT '#c9a063',
    dial_color VARCHAR(20) DEFAULT '#f4ecd8',
    strap_color VARCHAR(20) DEFAULT '#6b4423'
);

CREATE TABLE IF NOT EXISTS orders (
    id VARCHAR(30) PRIMARY KEY,
    date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    items LONGTEXT NOT NULL,
    total DECIMAL(15,2) NOT NULL,
    payment_method ENUM('transfer','qris','ewallet','cod') NOT NULL DEFAULT 'transfer',
    status ENUM(
        'Baru',
        'Diproses',
        'Dikirim',
        'Selesai',
        'Dibatalkan'
    ) DEFAULT 'Baru'
);

INSERT INTO products
(name, gender, category, price, stock, description)
VALUES
('Aurora', 'Unisex', 'Klasik', 2850000, 12,
 'Case emas mawar, dial krem, strap kulit cokelat.'),
('Chrono GT', 'Pria', 'Sport', 3450000, 8,
 'Chronograph tangguh dengan desain sporty.'),
('Lumen', 'Unisex', 'Minimalis', 1650000, 20,
 'Desain ramping dan elegan untuk sehari-hari.'),
('Obsidian', 'Pria', 'Klasik', 4200000, 5,
 'Jam tangan hitam dengan aksen emas.'),
('Rosé Petite', 'Wanita', 'Klasik', 1950000, 14,
 'Jam tangan wanita dengan warna rose gold.');