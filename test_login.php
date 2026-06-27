<?php
require_once 'config.php';

echo "<html dir='rtl'><head><meta charset='utf-8'><style>
body{font-family:Tahoma;padding:20px;background:#f5f5f5}
.box{background:white;padding:15px;margin:10px 0;border-radius:8px;border-right:5px solid #6366f1}
.ok{border-color:#10b981;background:#ecfdf5}
.err{border-color:#ef4444;background:#fef2f2}
pre{background:#1e293b;color:#fff;padding:10px;border-radius:6px;overflow:auto;max-height:300px;direction:ltr;text-align:left;font-size:12px}
h3{margin:0 0 10px 0}
</style></head><body>";

echo "<h1>🔐 تست اندپوینت‌های لاگین vRA</h1>";
echo "<p>یوزر: <b>" . VRA_USER . "</b> | آدرس: <b>" . VRA_URL . "</b></p>";

// لیست اندپوینت‌های مختلف vRA
$endpoints = [
    // vRA 8.x جدید (Identity Service)
    [
        'name' => 'vRA 8.x - Identity Service (روش جدید با Refresh Token)',
        'step1' => '/csp/gateway/am/api/login?access_token',
        'body1' => ['username' => VRA_USER, 'password' => VRA_PASS],
        'step2' => '/iaas/api/login',
        'type' => 'two_step'
    ],
    // vRA 8.x ساده
    [
        'name' => 'vRA 8.x - CSP Login (یک مرحله‌ای)',
        'url' => '/csp/gateway/am/api/login',
        'body' => ['username' => VRA_USER, 'password' => VRA_PASS],
        'type' => 'single'
    ],
    // vRA 8.x با domain
    [
        'name' => 'vRA 8.x - با Domain (System Domain)',
        'url' => '/csp/gateway/am/api/login',
        'body' => ['username' => VRA_USER, 'password' => VRA_PASS, 'domain' => 'System Domain'],
        'type' => 'single'
    ],
    // vRA 8.x با domain - local
    [
        'name' => 'vRA 8.x - با Domain (local)',
        'url' => '/csp/gateway/am/api/login',
        'body' => ['username' => VRA_USER, 'password' => VRA_PASS, 'domain' => 'local'],
        'type' => 'single'
    ],
    // vRA 7.x قدیمی
    [
        'name' => 'vRA 7.x - Identity API',
        'url' => '/identity/api/tokens',
        'body' => ['username' => VRA_USER, 'password' => VRA_PASS, 'tenant' => 'vsphere.local'],
        'type' => 'single'
    ],
    // IaaS Login مستقیم
    [
        'name' => 'vRA - IaaS Login مستقیم',
        'url' => '/iaas/api/login',
        'body' => ['username' => VRA_USER, 'password' => VRA_PASS],
        'type' => 'single'
    ],
];

foreach ($endpoints as $idx => $ep) {
    echo "<div class='box'>";
    echo "<h3>تست " . ($idx + 1) . ": " . $ep['name'] . "</h3>";
    
    if ($ep['type'] === 'two_step') {
        // مرحله 1: گرفتن Refresh Token
        echo "<b>گام ۱:</b> POST " . VRA_URL . $ep['step1'] . "<br>";
        $ch = curl_init(VRA_URL . $ep['step1']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($ep['body1']),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 15
        ]);
        $resp1 = curl_exec($ch);
        $code1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err1 = curl_error($ch);
        curl_close($ch);
        
        echo "HTTP: <b>$code1</b><br>";
        if ($err1) echo "<span style='color:red'>cURL: $err1</span><br>";
        echo "<pre>" . htmlspecialchars(substr($resp1, 0, 800)) . "</pre>";
        
        $data1 = json_decode($resp1, true);
        $refresh = $data1['refresh_token'] ?? null;
        
        if ($refresh) {
            echo "<b>✅ Refresh Token دریافت شد. گام ۲:</b> POST " . VRA_URL . $ep['step2'] . "<br>";
            $ch = curl_init(VRA_URL . $ep['step2']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(['refreshToken' => $refresh]),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false
            ]);
            $resp2 = curl_exec($ch);
            $code2 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            echo "HTTP: <b>$code2</b><br>";
            echo "<pre>" . htmlspecialchars(substr($resp2, 0, 800)) . "</pre>";
            
            $data2 = json_decode($resp2, true);
            if (isset($data2['token'])) {
                echo "<div class='ok' style='padding:10px;margin-top:10px;border-radius:6px'>";
                echo "<b>🎉🎉 موفقیت کامل! این روش کار می‌کند 🎉🎉</b><br>";
                echo "Token: <code>" . substr($data2['token'], 0, 60) . "...</code>";
                echo "</div>";
            }
        }
    } else {
        // یک مرحله‌ای
        echo "POST " . VRA_URL . $ep['url'] . "<br>";
        echo "Body: <code>" . json_encode($ep['body']) . "</code><br>";
        
        $ch = curl_init(VRA_URL . $ep['url']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($ep['body']),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 15
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        
        echo "HTTP: <b style='color:" . ($code == 200 ? 'green' : 'red') . "'>$code</b><br>";
        if ($err) echo "<span style='color:red'>cURL Error: $err</span><br>";
        echo "<pre>" . htmlspecialchars(substr($resp, 0, 800)) . "</pre>";
        
        $data = json_decode($resp, true);
        if (isset($data['access_token']) || isset($data['token']) || isset($data['id'])) {
            echo "<div class='ok' style='padding:10px;margin-top:10px;border-radius:6px'>";
            echo "<b>✅ این روش جواب داد!</b>";
            echo "</div>";
        }
    }
    
    echo "</div>";
}

echo "</body></html>";
?>