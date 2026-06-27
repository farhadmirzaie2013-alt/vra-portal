<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<!DOCTYPE html><html dir='rtl'><head><meta charset='utf-8'>";
echo "<style>body{font-family:Tahoma;padding:20px;background:#f5f5f5}";
echo "pre{background:#1e293b;color:#fff;padding:15px;border-radius:8px;direction:ltr;text-align:left;white-space:pre-wrap;word-break:break-all;max-height:500px;overflow:auto}";
echo ".box{background:white;padding:15px;margin:10px 0;border-radius:8px;border-right:5px solid #6366f1}";
echo ".ok{border-color:#10b981}.err{border-color:#ef4444}</style></head><body>";

echo "<h1>🔬 تست کامل سیستم</h1>";

// ============================================
// تست 1: لود فایل config
// ============================================
echo "<div class='box'><h3>تست ۱: لود config.php</h3>";
try {
    require_once 'config.php';
    echo "✅ config.php با موفقیت لود شد<br>";
    echo "VRA_URL: <code>" . VRA_URL . "</code><br>";
    echo "VRA_USER: <code>" . VRA_USER . "</code><br>";
    echo "VRA_PROJECT_ID: <code>" . VRA_PROJECT_ID . "</code><br>";
} catch (Exception $e) {
    echo "❌ خطا: " . $e->getMessage();
    exit;
}
echo "</div>";

// ============================================
// تست 2: لود vra_auth
// ============================================
echo "<div class='box'><h3>تست ۲: لود api/vra_auth.php</h3>";
try {
    require_once 'api/vra_auth.php';
    echo "✅ vra_auth.php با موفقیت لود شد<br>";
    echo "تابع getVraToken وجود دارد: " . (function_exists('getVraToken') ? '✅' : '❌') . "<br>";
    echo "تابع vraGet وجود دارد: " . (function_exists('vraGet') ? '✅' : '❌') . "<br>";
    echo "تابع vraPost وجود دارد: " . (function_exists('vraPost') ? '✅' : '❌') . "<br>";
} catch (Exception $e) {
    echo "❌ خطا: " . $e->getMessage();
    exit;
}
echo "</div>";

// ============================================
// تست 3: گرفتن توکن
// ============================================
echo "<div class='box'><h3>تست ۳: دریافت Token از vRA</h3>";
$token = getVraToken();
if ($token) {
    echo "✅ توکن دریافت شد<br>";
    echo "Token: <code>" . substr($token, 0, 60) . "...</code>";
} else {
    echo "❌ توکن دریافت نشد - متوقف می‌شوم";
    echo "</div></body></html>";
    exit;
}
echo "</div>";

// ============================================
// تست 4: گرفتن Catalog Items
// ============================================
echo "<div class='box'><h3>تست ۴: درخواست Catalog Items</h3>";
$result = vraGet('/catalog/api/items?size=200');
echo "HTTP Code: <b>" . ($result['code'] ?? 'N/A') . "</b><br>";

if (isset($result['data']['content']) && count($result['data']['content']) > 0) {
    echo "✅ تعداد آیتم‌ها: " . count($result['data']['content']) . "<br><br>";
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%'>";
    echo "<tr style='background:#6366f1;color:white'><th>نام</th><th>Catalog Item ID (این درست است)</th></tr>";
    foreach ($result['data']['content'] as $item) {
        echo "<tr><td><b>" . htmlspecialchars($item['name']) . "</b></td>";
        echo "<td><code>" . htmlspecialchars($item['id']) . "</code></td></tr>";
    }
    echo "</table>";
} else {
    echo "⚠️ هیچ آیتمی در Catalog یافت نشد<br>";
    echo "<b>پاسخ خام:</b>";
    echo "<pre>" . htmlspecialchars(substr($result['raw'] ?? '', 0, 2000)) . "</pre>";
}
echo "</div>";

// ============================================
// تست 5: گرفتن Blueprints (برای مقایسه)
// ============================================
echo "<div class='box'><h3>تست ۵: درخواست Blueprints (برای مقایسه)</h3>";
$result2 = vraGet('/blueprint/api/blueprints?size=200');
echo "HTTP Code: <b>" . ($result2['code'] ?? 'N/A') . "</b><br>";

if (isset($result2['data']['content']) && count($result2['data']['content']) > 0) {
    echo "تعداد Blueprint: " . count($result2['data']['content']) . "<br><br>";
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%'>";
    echo "<tr style='background:#10b981;color:white'><th>نام</th><th>Blueprint ID (در API های قدیمی)</th></tr>";
    foreach ($result2['data']['content'] as $bp) {
        echo "<tr><td><b>" . htmlspecialchars($bp['name']) . "</b></td>";
        echo "<td><code>" . htmlspecialchars($bp['id']) . "</code></td></tr>";
    }
    echo "</table>";
}
echo "</div>";

echo "</body></html>";
?>