CREATE DATABASE IF NOT EXISTS aidat_yonetim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aidat_yonetim;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    apartment_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_apartment (apartment_id)
) ENGINE=InnoDB;

CREATE TABLE apartments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    block_name VARCHAR(50) NOT NULL,
    apartment_no VARCHAR(20) NOT NULL,
    floor_number TINYINT UNSIGNED NOT NULL,
    monthly_dues DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0,
    owner_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_block_apartment (block_name, apartment_no)
) ENGINE=InnoDB;

ALTER TABLE users
    ADD CONSTRAINT fk_users_apartment
    FOREIGN KEY (apartment_id) REFERENCES apartments(id)
    ON DELETE SET NULL ON UPDATE CASCADE;

CREATE TABLE dues_transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    apartment_id INT UNSIGNED NOT NULL,
    transaction_type ENUM('borc','odeme') NOT NULL,
    amount DECIMAL(10,2) UNSIGNED NOT NULL,
    transaction_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dues_apartment_date (apartment_id, transaction_date),
    CONSTRAINT fk_dues_apartment FOREIGN KEY (apartment_id) REFERENCES apartments(id) ON DELETE CASCADE,
    CONSTRAINT fk_dues_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    amount DECIMAL(10,2) UNSIGNED NOT NULL,
    expense_date DATE NOT NULL,
    description TEXT NULL,
    receipt_path VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_expenses_date (expense_date),
    CONSTRAINT fk_expenses_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE announcements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_announcements_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO apartments (block_name, apartment_no, floor_number, monthly_dues, owner_name) VALUES
('A Blok', '1', 1, 1500.00, 'Ahmet Yilmaz'),
('A Blok', '2', 1, 1500.00, 'Ayse Kaya'),
('B Blok', '5', 2, 1750.00, 'Mehmet Demir');

INSERT INTO users (name, email, password_hash, role, apartment_id) VALUES
('Site Yoneticisi', 'admin@aidat.local', '$2b$12$i0/6xjfKkeui29VoZMdKTe4vIrl6QDGoW.kM5z.gz68Z5dOymIxSu', 'admin', NULL),
('Ahmet Yilmaz', 'ahmet@aidat.local', '$2b$12$vrLXrV0NFROmac3yk4W3N.rMqTErrP/MA12fElWCb0cO7eZGD6Kly', 'user', 1);

INSERT INTO dues_transactions (apartment_id, transaction_type, amount, transaction_date, description, created_by) VALUES
(1, 'borc', 1500.00, '2026-12-01', 'Aralik 2026 aidati', 1),
(1, 'odeme', 1000.00, '2026-12-10', 'Kismi aidat odemesi', 1),
(2, 'borc', 1500.00, '2026-12-01', 'Aralik 2026 aidati', 1);

INSERT INTO expenses (title, category, amount, expense_date, description, created_by) VALUES
('Asansor Bakimi', 'Bakim', 3200.00, '2026-12-08', 'Yillik periyodik bakim ve sigorta kontrolu', 1),
('Temizlik Malzemeleri', 'Temizlik', 850.00, '2026-12-15', 'Aylik temizlik malzemeleri', 1);

INSERT INTO announcements (title, content, is_published, created_by) VALUES
('Su Kesintisi Bildirimi', '28 Aralik Pazartesi 10.00-14.00 saatleri arasinda su kesintisi yapilacaktir.', 1, 1),
('Aidat Odeme Hatirlatmasi', 'Aralik ayi aidatlarinin ay sonuna kadar odemesi gerekmektedir.', 1, 1);
