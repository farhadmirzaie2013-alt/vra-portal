<?php
$conn = new mysqli("localhost", "root", "");
if ($conn->connect_error) die("خطا: " . $conn->connect_error);

$conn->query("CREATE DATABASE IF NOT EXISTS vra_portal CHARACTER SET utf8mb4");
$conn->select_db("vra_portal");

// جدول کاربران
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100),
    email VARCHAR(100),
    role ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// جدول درخواست‌ها
$conn->query("CREATE TABLE IF NOT EXISTS vm_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vm_name VARCHAR(100) NOT NULL,
    description TEXT,
    cpu INT NOT NULL,
    ram INT NOT NULL,
    storage INT NOT NULL,
    os_template VARCHAR(255) NOT NULL,
    blueprint_id VARCHAR(255),
    network VARCHAR(100),
    ip_address VARCHAR(50),
    status ENUM('pending','approved','rejected','deployed','failed') DEFAULT 'pending',
    vra_deployment_id VARCHAR(255),
    admin_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// کاربر ادمین پیش‌فرض (یوزر: admin / پسورد: admin123)
$adminPass = password_hash("admin123", PASSWORD_DEFAULT);
$conn->query("INSERT IGNORE INTO users (username, password, fullname, email, role) 
              VALUES ('admin', '$adminPass', 'مدیر سیستم', 'admin@az.com', 'admin')");

// کاربر تست (یوزر: user1 / پسورد: user123)
$userPass = password_hash("user123", PASSWORD_DEFAULT);
$conn->query("INSERT IGNORE INTO users (username, password, fullname, email, role) 
              VALUES ('user1', '$userPass', 'کاربر تست', 'user1@az.com', 'user')");

echo "✅ دیتابیس و جداول با موفقیت ساخته شدند!<br>";
echo "👤 ادمین: admin / admin123<br>";
echo "👤 یوزر: user1 / user123<br>";
echo "<br>⚠️ پس از اطمینان از کارکرد، این فایل را حذف کنید.";
$conn->close();
?>