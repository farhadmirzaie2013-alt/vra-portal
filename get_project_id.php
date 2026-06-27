<?php
require_once 'config.php';
require_once 'api/vra_auth.php';

echo "<!DOCTYPE html><html dir='rtl'><head><meta charset='utf-8'>";
echo "<style>body{font-family:Tahoma;padding:20px}table{width:100%;border-collapse:collapse}td,th{padding:10px;border:1px solid #ddd;text-align:right}th{background:#6366f1;color:white}code{background:#fef3c7;padding:4px 8px;border-radius:4px;font-size:13px}</style>";
echo "</head><body>";

echo "<h1>📋 لیست پروژه‌های vRA</h1>";
echo "<p>Project ID مربوط به پروژه خودت رو کپی کن و در config.php بذار:</p>";

$result = vraGet('/iaas/api/projects');

if (isset($result['data']['content'])) {
    echo "<table>";
    echo "<tr><th>نام پروژه</th><th>Project ID</th><th>توضیحات</th></tr>";
    foreach ($result['data']['content'] as $p) {
        echo "<tr>";
        echo "<td><b>" . htmlspecialchars($p['name']) . "</b></td>";
        echo "<td><code>" . htmlspecialchars($p['id']) . "</code></td>";
        echo "<td>" . htmlspecialchars($p['description'] ?? '-') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<pre>" . htmlspecialchars(print_r($result, true)) . "</pre>";
}

echo "</body></html>";
?>