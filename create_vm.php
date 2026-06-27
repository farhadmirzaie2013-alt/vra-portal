<?php
// create_vm.php
header('Content-Type: application/json');

// تنظیمات اتصال به vRA
$vra_url = "https://vra.az.com"; // آدرس دامنه شما
$username = "farhad";
$password = "Aa12345678%";

// دریافت داده‌های ارسالی از فرم
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'داده‌ای دریافت نشد']);
    exit;
}

// ۱. احراز هویت و دریافت توکن (Authentication)
$auth_url = "$vra_url/csp/gateway/am/api/login?access_token";
// نکته: در نسخه‌های جدیدتر vRA 8 معمولا از /csp/gateway/am/api/login استفاده می‌شود
// اگر ورژن قدیمی است ممکن است نیاز به تغییر اندپوینت باشد.
// اینجا فرض بر vRA 8 است.

$auth_payload = json_encode([
    "username" => $username,
    "password" => $password
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $vra_url . "/csp/gateway/am/api/login");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $auth_payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // اگر گواهی SSL سلف-ساین است این خط لازم است

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code != 200) {
    echo json_encode(['success' => false, 'message' => 'خطا در ورود به vRA: ' . $response]);
    exit;
}

$auth_data = json_decode($response, true);
$access_token = $auth_data['access_token'];

// ۲. آماده‌سازی درخواست ساخت VM (Deployment Request)
// نکته مهم: شما باید ID دقیق "Blueprint" یا "Cloud Template" خود را در vRA بدانید.
// در اینجا من یک ساختار استاندارد قرار می‌دهم. باید blueprintId را جایگزین کنید.
$blueprint_id = "70bb6049-0562-4121-9ed4-b319c6ff7c99"; // *** این قسمت را با آی‌دی تمپلیت خود پر کنید ***

$request_payload = [
    "name" => $data['vmName'],
    "description" => $data['description'] ?? "Created via Web Portal",
    "projectId" => "050d3da0-0acd-425f-a323-26d84ea2b06d", // *** پروژه مقصد در vRA ***
    "inputs" => [
        "image" => $data['osVersion'], // نگاشت ورژن OS به ایمج‌های vRA
        "flavor" => $data['cpu'] . "CPU_" . $data['ram'] . "GB", // فرض بر نام‌گذاری فلور
        "diskSize" => (int)$data['storage'],
        "network" => $data['network']
        // سایر فیلدها بسته به تمپلیت شما
    ]
];

// ۳. ارسال درخواست ساخت
$deploy_url = "$vra_url/deployment/api/v1/deployments";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $deploy_url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($request_payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json',
    'Authorization: Bearer ' . $access_token
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200 || $http_code == 201) {
    $result = json_decode($response, true);
    echo json_encode([
        'success' => true, 
        'message' => 'VM با موفقیت در صف ساخت قرار گرفت.',
        'requestId' => $result['id'] ?? 'Unknown'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'خطا در ساخت VM: ' . $response]);
}
?>