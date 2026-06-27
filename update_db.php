<?php
require_once 'config.php';
$conn = getDB();

$conn->query("ALTER TABLE vm_requests 
    ADD COLUMN IF NOT EXISTS add_extra_disk TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS extra_disk_size INT DEFAULT 0");

echo "✅ دیتابیس بروزرسانی شد!<br>";
echo "<br><a href='dashboard.php'>بازگشت به داشبورد</a>";
?>