<?php
require_once 'config.php';

echo "<html dir='rtl'><head><meta charset='utf-8'><style>
body{font-family:Tahoma;padding:20px;background:#f5f5f5}
.box{background:white;padding:15px;margin:10px 0;border-radius:8px;border-right:5px solid #6366f1}
.ok{border-color:#10b981;background:#ecfdf5}
.err{border-color:#ef4444;background:#fef2f2}
pre{background:#1e293b;color:#fff;padding:10px;border-radius:6px;overflow:auto;max-height:300px;direction:ltr;text-align:left;font-size:12px;white-space:pre-wrap;word-break:break-all}
h3{margin:0 0 10px 0}
table{width:100%;border-collapse:collapse}
td,th{padding:8px;border:1px solid #ddd;text-align:right}
</style></head><body>";

echo "<h1>🔐 تست کامل توکن vRA 8.11</h1>";

// ============================================
// مرحله ۱: گرفتن Refresh Token
// ============================================
echo "<div class='box'><h3>مرحله ۱: گرفتن Refresh Token</h3>";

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
    CURLOPT_TIMEOUT => 30
]);
$resp1 = curl_exec($ch);
$code1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err1 = curl_error($ch);
curl_close($ch);

echo "HTTP Code: <b>$code1</b><br>";
if ($err1) echo "<span style='color:red'>cURL Error: $err1</span><br>";
echo "<b>پاسخ کامل:</b><pre>" . htmlspecialchars($resp1) . "</pre>";

$data1 = json_decode($resp1, true);
$refreshToken = $data1['refresh_token'] ?? null;

if (!$refreshToken) {
    echo "<div class='err' style='padding:10px;margin-top:10px;border-radius:6px'>❌ refresh_token دریافت نشد. متوقف می‌شویم.</div>";
    echo "</div></body></html>";
    exit;
}

echo "<div class='ok' style='padding:10px;margin-top:10px;border-radius:6px'>";
echo "✅ Refresh Token دریافت شد:<br><code style='word-break:break-all'>" . substr($refreshToken, 0, 100) . "...</code>";
echo "</div></div>";

// ============================================
// تست همه اندپوینت‌های ممکن برای Access Token
// ============================================
$endpoints = [
    '/iaas/api/login' => ['refreshToken' => $refreshToken],
    '/iaas/login' => ['refreshToken' => $refreshToken],
    '/csp/gateway/am/api/auth/api-tokens/authorize' => ['refresh_token' => $refreshToken],
    '/identity/api/tokens/access' => ['refresh_token' => $refreshToken],
];

foreach ($endpoints as $url => $body) {
    echo "<div class='box'><h3>تست: POST $url</h3>";
    echo "Body: <code>" . htmlspecialchars(json_encode($body)) . "</code><br>";
    
    $ch = curl_init(VRA_URL . $url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 30
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    $color = ($code == 200) ? 'green' : 'red';
    echo "HTTP: <b style='color:$color'>$code</b><br>";
    if ($err) echo "<span style='color:red'>cURL: $err</span><br>";
    echo "<pre>" . htmlspecialchars(substr($resp, 0, 1000)) . "</pre>";
    
    $data = json_decode($resp, true);
    $token = $data['token'] ?? $data['access_token'] ?? null;
    if ($token) {
        echo "<div class='ok' style='padding:10px;border-radius:6px'>";
        echo "🎉 <b>این اندپوینت کار می‌کند!</b><br>";
        echo "Access Token: <code style='word-break:break-all'>" . substr($token, 0, 80) . "...</code>";
        echo "</div>";
        
        // الان تست کنیم آیا این توکن برای API کار می‌کند
        echo "<br><b>تست استفاده از این توکن:</b><br>";
        $ch = curl_init(VRA_URL . "/iaas/api/projects");
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $r = curl_exec($ch);
        $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        echo "GET /iaas/api/projects → HTTP <b>$c</b>";
        if ($c == 200) {
            echo "<div class='ok' style='padding:10px;margin-top:5px;border-radius:6px'>✅✅✅ همه چیز کار می‌کند! این اندپوینت را در vra_auth.php استفاده کن: <b>$url</b></div>";
        }
        echo "<pre>" . htmlspecialchars(substr($r, 0, 800)) . "</pre>";
    }
    echo "</div>";
}

// ============================================
// همچنین تست کنیم آیا خود Refresh Token مستقیماً به عنوان Bearer کار می‌کنه
// ============================================
echo "<div class='box'><h3>تست بدون مرحله ۲: استفاده مستقیم از Refresh Token</h3>";
echo "بعضی وقت‌ها خود refresh_token مستقیماً قابل استفاده است.<br>";

$ch = curl_init(VRA_URL . "/iaas/api/projects");
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $refreshToken,
        'Accept: application/json'
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);
$r = curl_exec($ch);
$c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP: <b>$c</b><pre>" . htmlspecialchars(substr($r, 0, 500)) . "</pre>";

echo "</div>";

echo "</body></html>";
?>