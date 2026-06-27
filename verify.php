<?php
require_once 'config.php';
require_once 'api/vra_auth.php';

echo "<html dir='rtl'><head><meta charset='utf-8'><style>
body{font-family:Tahoma;padding:20px;background:#f5f5f5}
.box{background:white;padding:15px;margin:10px 0;border-radius:8px;border-right:5px solid #6366f1}
.ok{border-color:#10b981;background:#ecfdf5}
.err{border-color:#ef4444;background:#fef2f2}
pre{background:#1e293b;color:#fff;padding:10px;border-radius:6px;overflow:auto;max-height:400px;direction:ltr;text-align:left;font-size:12px;white-space:pre-wrap}
table{width:100%;border-collapse:collapse;margin-top:10px}
td,th{padding:10px;border:1px solid #ddd;text-align:right}
th{background:#6366f1;color:white}
code{background:#fef3c7;padding:3px 6px;border-radius:4px;font-size:12px}
</style></head><body>";

echo "<h1>✅ تست نهایی - vRA Integration</h1>";

// تست 1: گرفتن توکن
echo "<div class='box'><h3>۱. گرفتن Access Token</h3>";
$token = getVraToken();
if ($token) {
    echo "<div class='ok' style='padding:10px;border-radius:6px'>✅ موفق! توکن: <code>" . substr($token, 0, 60) . "...</code></div>";
} else {
    echo "<div class='err' style='padding:10px;border-radius:6px'>❌ شکست</div>";
    exit;
}
echo "</div>";

// تست 2: لیست پروژه‌ها
echo "<div class='box'><h3>۲. لیست پروژه‌ها</h3>";
$res = vraGet('/iaas/api/projects');
echo "HTTP: <b>{$res['code']}</b>";
if (isset($res['data']['content'])) {
    echo "<table><tr><th>نام پروژه</th><th>Project ID (این را در config.php بذار)</th></tr>";
    foreach ($res['data']['content'] as $p) {
        echo "<tr><td><b>{$p['name']}</b></td><td><code>{$p['id']}</code></td></tr>";
    }
    echo "</table>";
    echo "<p>📌 Project ID فعلی در config.php: <code>" . VRA_PROJECT_ID . "</code></p>";
} else {
    echo "<pre>" . htmlspecialchars(substr($res['raw'], 0, 1000)) . "</pre>";
}
echo "</div>";

// تست 3: Catalog Items
echo "<div class='box'><h3>۳. Catalog Items (Service Broker)</h3>";
$res = vraGet('/catalog/api/items?size=100');
echo "HTTP: <b>{$res['code']}</b>";
if (isset($res['data']['content']) && count($res['data']['content']) > 0) {
    echo "<div class='ok' style='padding:10px;border-radius:6px;margin-top:10px'>✅ " . count($res['data']['content']) . " آیتم یافت شد!</div>";
    echo "<table><tr><th>نام</th><th>Catalog Item ID</th><th>نوع</th></tr>";
    foreach ($res['data']['content'] as $item) {
        $type = $item['type']['name'] ?? '-';
        echo "<tr><td><b>{$item['name']}</b></td><td><code>{$item['id']}</code></td><td>$type</td></tr>";
    }
    echo "</table>";
} else {
    echo "<br>⚠️ هیچ آیتمی در Catalog یافت نشد.<pre>" . htmlspecialchars(substr($res['raw'], 0, 1000)) . "</pre>";
}
echo "</div>";

// تست 4: Blueprints
echo "<div class='box'><h3>۴. Cloud Templates (Blueprints)</h3>";
$res = vraGet('/blueprint/api/blueprints?size=100');
echo "HTTP: <b>{$res['code']}</b>";
if (isset($res['data']['content']) && count($res['data']['content']) > 0) {
    echo "<div class='ok' style='padding:10px;border-radius:6px;margin-top:10px'>✅ " . count($res['data']['content']) . " تمپلیت یافت شد!</div>";
    echo "<table><tr><th>نام</th><th>Blueprint ID</th><th>Status</th></tr>";
    foreach ($res['data']['content'] as $bp) {
        $status = $bp['status'] ?? '-';
        echo "<tr><td><b>{$bp['name']}</b></td><td><code>{$bp['id']}</code></td><td>$status</td></tr>";
    }
    echo "</table>";
} else {
    echo "<br>⚠️ هیچ تمپلیتی یافت نشد.<pre>" . htmlspecialchars(substr($res['raw'], 0, 1000)) . "</pre>";
}
echo "</div>";

echo "</body></html>";
?>