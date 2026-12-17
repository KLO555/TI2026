CREATE DATABASE IF NOT EXISTS shop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shop_db;

CREATE TABLE IF NOT EXISTS sales (
    sale_id INT AUTO_INCREMENT PRIMARY KEY,
    price DECIMAL(10,2) NOT NULL,
    category ENUM('ทอด','น้ำ') NOT NULL,
    sale_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- รายการราคาที่ร้านใช้ (ประเภทจะถูกกำหนดจากราคาในหน้าเว็บ)
-- ราคา 29, 39, 49 บาท = ทอด
-- ราคา 25 บาท = น้ำ
