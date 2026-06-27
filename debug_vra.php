<?php
require_once 'config.php';
require_once 'api/vra_auth.php';

echo "<html dir='rtl'><head><meta charset='utf-8'><style>
body{font-family:Tahoma;padding:20px;background:#f5f5f5}
.box{background:white;padding:15px;margin:10px 0;border-radius:8px;border-right:4px solid #6366f1}
.ok{border-color:#10b981;background:#ecfdf5}
.err{border-color:#ef4444;background:#fef2f2}
pre{background:#1e293b;color:#fff;padding:15px;border-radius:8px;overflow:auto;max-height:400px;direction:ltr;text-align:left}
h3{margin:0 0 10px 0}
</style></head><body>";

echo "<h1>🔍 دیباگ ارتباط با vRA</h1>";

// تست 1: اتصال به vRA
echo "<div class='box'><h3>تست ۱: اتصال به vRA</h3>";
echo "آدرس: " . VRA_URL . "<br>";
echo "یوزر: " . VRA_USER . "<br>";

$ch = curl_init(VRA_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_NOBODY => true
]);
curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($code > 0) echo "<span style='color:green'>✅ سرور پاسخ داد (HTTP $code)</span>";
else echo "<span style='color:red'>❌ خطا: $err</span>";
echo "</div>";

// تست 2: لاگین و گرفتن توکن
echo "<div class='box'><h3>تست ۲: دریافت توکن (Authentication)</h3>";

$ch = curl_init(VRA_URL . "/csp/gateway/am/api/login");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['username' => VRA_USER, 'password' => VRA_PASS]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT => 30
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

echo "HTTP Code: <b>$code</b><br>";
if ($err) echo "<span style='color:red'>cURL Error: $err</span><br>";
echo "<b>پاسخ vRA:</b><pre>" . htmlspecialchars($resp) . "</pre>";

$token = null;
$data = json_decode($resp, true);
if (isset($data['access_token'])) {
    $token = $data['access_token'];
    echo "<span style='color:green'>✅ توکن دریافت شد</span>";
} else {
    echo "<span style='color:red'>❌ توکن دریافت نشد. اندپوینت یا یوزر/پسورد اشتباه است</span>";
}
echo "</div>";

if (!$token) {
    echo "<div class='box err'><h3>⛔ توقف</h3>اول مشکل توکن را حل کنید.</div>";
    exit;
}

// تست 3: گرفتن لیست پروژه‌ها
echo "<div class='box'><h3>تست ۳: لیست پروژه‌های شما در vRA</h3>";
$ch = curl_init(VRA_URL . "/iaas/api/projects");
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: <b>$code</b><br>";
$projects = json_decode($resp, true);
if (isset($projects['content'])) {
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%'>";
    echo "<tr style='background:#6366f1;color:white'><th>نام پروژه</th><th>Project ID (این را کپی کن!)</th></tr>";
    foreach ($projects['content'] as $p) {
        echo "<tr><td><b>{$p['name']}</b></td><td><code style='background:#fef3c7;padding:4px'>{$p['id']}</code></td></tr>";
    }
    echo "</table>";
    echo "<p>📌 Project ID فعلی در config.php: <code>" . VRA_PROJECT_ID . "</code></p>";
} else {
    echo "<pre>" . htmlspecialchars($resp) . "</pre>";
}
echo "</div>";

// تست 4: گرفتن Blueprints (روش 1)
echo "<div class='box'><h3>تست ۴: لیست Blueprints (روش اول)</h3>";
$ch = curl_init(VRA_URL . "/blueprint/api/blueprints");
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: <b>$code</b><br>";
$bps = json_decode($resp, true);
if (isset($bps['content']) && count($bps['content']) > 0) {
    echo "<span style='color:green'>✅ " . count($bps['content']) . " تمپلیت یافت شد</span>";
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%;margin-top:10px'>";
    echo "<tr style='background:#10b981;color:white'><th>نام</th><th>Blueprint ID</th><th>Project ID</th></tr>";
    foreach ($bps['content'] as $b) {
        echo "<tr><td><b>{$b['name']}</b></td><td><code>{$b['id']}</code></td><td><code>" . ($b['projectId'] ?? '-') . "</code></td></tr>";
    }
    echo "</table>";
} else {
    echo "<span style='color:orange'>⚠️ تمپلیتی یافت نشد یا اندپوینت متفاوت است</span>";
    echo "<pre>" . htmlspecialchars(substr($resp, 0, 2000)) . "</pre>";
}
echo "</div>";

// تست 5: گرفتن Catalog Items (روش 2 - ممکن است این درست باشد)
echo "<div class='box'><h3>تست ۵: لیست Catalog Items (روش دوم)</h3>";
$ch = curl_init(VRA_URL . "/catalog/api/items");
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: <b>$code</b><br>";
$items = json_decode($resp, true);
if (isset($items['content']) && count($items['content']) > 0) {
    echo "<span style='color:green'>✅ " . count($items['content']) . " آیتم در Catalog یافت شد</span>";
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%;margin-top:10px'>";
    echo "<tr style='background:#8b5cf6;color:white'><th>نام</th><th>Catalog Item ID</th><th>Type</th></tr>";
    foreach ($items['content'] as $i) {
        $type = $i['type']['name'] ?? '-';
        echo "<tr><td><b>{$i['name']}</b></td><td><code>{$i['id']}</code></td><td>$type</td></tr>";
    }
    echo "</table>";
} else {
    echo "<pre>" . htmlspecialchars(substr($resp, 0, 2000)) . "</pre>";
}
echo "</div>";

echo "</body></html>";
?>