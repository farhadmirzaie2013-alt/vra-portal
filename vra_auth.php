<?php
require_once __DIR__ . '/../config.php';

function getVraToken() {
    // مرحله 1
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
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($code !== 200) return null;
    
    $data = json_decode($response, true);
    $refreshToken = $data['refresh_token'] ?? null;
    if (!$refreshToken) return null;
    
    // مرحله 2 - refresh_token در URL باشه
    $url = VRA_URL . "/csp/gateway/am/api/auth/api-tokens/authorize?refresh_token=" . urlencode($refreshToken);
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 30
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($code !== 200) return null;
    
    $data = json_decode($response, true);
    return $data['token'] ?? $data['accessToken'] ?? $data['access_token'] ?? null;
}

function vraGet($endpoint) {
    $token = getVraToken();
    if (!$token) return ['error' => 'دریافت توکن از vRA ناموفق بود', 'code' => 0, 'data' => null, 'raw' => ''];
    
    $ch = curl_init(VRA_URL . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 30
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $code,
        'data' => json_decode($response, true),
        'raw' => $response
    ];
}

function vraPost($endpoint, $data) {
    $token = getVraToken();
    if (!$token) return ['error' => 'دریافت توکن از vRA ناموفق بود', 'code' => 0, 'data' => null, 'raw' => ''];
    
    $ch = curl_init(VRA_URL . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 60
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $code,
        'data' => json_decode($response, true),
        'raw' => $response
    ];
}
?>