<?php
require_once 'config.php';
requireAdmin();
$conn = getDB();
$conn->query("DELETE FROM vm_requests WHERE status IN ('pending', 'failed')");
echo "✅ درخواست‌های pending و failed حذف شدند. <a href='admin.php'>بازگشت</a>";
?>