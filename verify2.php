<?php
require_once 'config.php';

echo "<html dir='rtl'><head><meta charset='utf-8'><style>
body{font-family:Tahoma;padding:20px;background:#f5f5f5}
.box{background:white;padding:15px;margin:10px 0;border-radius:8px;border-right:5px solid #6366f1}
.ok{border-color:#10b981;background:#ecfdf5}
.err{border-color:#ef4444;background:#fef2f2}
pre{background:#1e293b;color:#fff;padding:10px;border-radius:6px;overflow:auto;max-height:400px;direction:ltr;text-align:left;font-size:12px;white-space:pre-wrap;word-break:break-all}
code{background:#fef3c7;padding:3px 6px;border-radius:4px;font-size:12px;word-break:break-all}
h3{margin:0 0 10px 0}
</style></head><body>";

echo "<h1>🔬 دیباگ کامل توکن</h1>";
echo "<p>URL: <code>" . VRA_URL . "</code> | User: <code>" . VRA_USER . "</code></p>";

// ============================================
// مرحله ۱
// ============================================
echo "<div class='box'><h3>مرحله ۱: گرفتن Refresh Token</h3>";
echo "<b>URL:</b> <code>" . VRA_URL . "/csp/gateway/am/api/login?access_token</code><br>";
echo "<b>Body:</b> <code>" . json_encode(['username' => VRA_USER, 'password' => '***']) . "</code><br><br>";

$ch = curl_init(VRA_URL . "/csp/gateway/am/api/login?access_token");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode([
        'username' => VRA_USER,
        'password' => VRA_PASS
    ]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_VERBOSE => true
]);

$resp1 = curl_exec($ch);
$code1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err1 = curl_error($ch);
curl_close($ch);

echo "<b>HTTP Code:</b> <span style='color:" . ($code1==200?'green':'red') . "'>$code1</span><br>";
if ($err1) echo "<b style='color:red'>cURL Error:</b> $err1<br>";
echo "<b>پاسخ خام:</b><pre>" . htmlspecialchars($resp1) . "</pre>";

$data1 = json_decode($resp1, true);
$refreshToken = $data1['refresh_token'] ?? null;

if (!$refreshToken) {
    echo "<div class='err' style='padding:10px;border-radius:6px'>❌ refresh_token دریافت نشد!</div></div></body></html>";
    exit;
}

echo "<div class='ok' style='padding:10px;border-radius:6px'>";
echo "✅ Refresh Token دریافت شد:<br><code>" . substr($refreshToken, 0, 80) . "...</code>";
echo "</div></div>";

// ============================================
// مرحله ۲ - دقیقاً همون اندپوینتی که در test_token_full کار کرد
// ============================================
echo "<div class='box'><h3>مرحله ۲: تبدیل به Access Token</h3>";
echo "<b>URL:</b> <code>" . VRA_URL . "/csp/gateway/am/api/auth/api-tokens/authorize</code><br>";
echo "<b>Body:</b> <code>{\"refreshToken\": \"...\"}</code><br><br>";

$ch = curl_init(VRA_URL . "/csp/gateway/am/api/auth/api-tokens/authorize");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['refreshToken' => $refreshToken]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_TIMEOUT => 30
]);
$resp2 = curl_exec($ch);
$code2 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err2 = curl_error($ch);
curl_close($ch);

echo "<b>HTTP Code:</b> <span style='color:" . ($code2==200?'green':'red') . "'>$code2</span><br>";
if ($err2) echo "<b style='color:red'>cURL Error:</b> $err2<br>";
echo "<b>پاسخ خام:</b><pre>" . htmlspecialchars($resp2) . "</pre>";

$data2 = json_decode($resp2, true);

if ($code2 == 200) {
    echo "<b>کلیدهای پاسخ:</b> <code>" . implode(', ', array_keys($data2 ?: [])) . "</code><br><br>";
    
    // امتحان همه نام‌های ممکن
    $possibleKeys = ['token', 'accessToken', 'access_token', 'id_token'];
    foreach ($possibleKeys as $key) {
        if (isset($data2[$key])) {
            echo "<div class='ok' style='padding:10px;border-radius:6px;margin-top:10px'>";
            echo "🎉 توکن در کلید <code>$key</code> پیدا شد!<br>";
            echo "<code>" . substr($data2[$key], 0, 80) . "...</code>";
            echo "</div>";
            
            // تست استفاده
            echo "<br><b>تست با /iaas/api/projects:</b><br>";
            $ch = curl_init(VRA_URL . "/iaas/api/projects");
            curl_setopt_array($ch, [
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $data2[$key], 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false
            ]);
            $r = curl_exec($ch);
            $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            echo "HTTP: <b style='color:" . ($c==200?'green':'red') . "'>$c</b>";
            
            if ($c == 200) {
                echo "<div class='ok' style='padding:10px;border-radius:6px;margin-top:5px'>";
                echo "✅✅✅ <b>همه چیز عالی کار می‌کند!</b><br>";
                echo "کلید توکن: <code>$key</code> ← این را در vra_auth.php استفاده می‌کنیم";
                echo "</div>";
                
                $projects = json_decode($r, true);
                if (isset($projects['content'])) {
                    echo "<br><b>پروژه‌های موجود:</b><br>";
                    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%;margin-top:10px'>";
                    echo "<tr style='background:#6366f1;color:white'><th>نام پروژه</th><th>Project ID</th></tr>";
                    foreach ($projects['content'] as $p) {
                        echo "<tr><td><b>{$p['name']}</b></td><td><code>{$p['id']}</code></td></tr>";
                    }
                    echo "</table>";
                }
            } else {
                echo "<pre>" . htmlspecialchars(substr($r, 0, 500)) . "</pre>";
            }
            break;
        }
    }
}

echo "</div>";

// ============================================
// نمایش اطلاعات سرور
// ============================================
echo "<div class='box'><h3>اطلاعات تکمیلی</h3>";
echo "PHP Version: <code>" . phpversion() . "</code><br>";
echo "cURL Enabled: <code>" . (function_exists('curl_init') ? 'بله' : 'خیر') . "</code><br>";
echo "OpenSSL: <code>" . (extension_loaded('openssl') ? 'بله' : 'خیر') . "</code><br>";
echo "</div>";

echo "</body></html>";
?>