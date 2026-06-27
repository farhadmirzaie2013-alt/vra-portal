<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'vra_auth.php';
header('Content-Type: application/json');
requireAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);

if (!$id) { 
    echo json_encode(['success'=>false,'message'=>'ID نامعتبر']); 
    exit; 
}

$conn = getDB();
$req = $conn->query("SELECT * FROM vm_requests WHERE id = $id")->fetch_assoc();
if (!$req) { 
    echo json_encode(['success'=>false,'message'=>'درخواست یافت نشد']); 
    exit; 
}

// چک کردن حداقل سایز دیسک اصلی (50 GB)
$bootDiskGB = (int)$req['storage'];
if ($bootDiskGB < 50) $bootDiskGB = 50;
if ($bootDiskGB > 500) $bootDiskGB = 500;

// چک کردن دیسک دوم
$addExtraDisk = (bool)$req['add_extra_disk'];
$extraDiskGB = (int)$req['extra_disk_size'];
if ($addExtraDisk) {
    if ($extraDiskGB < 10) $extraDiskGB = 10;
    if ($extraDiskGB > 1000) $extraDiskGB = 1000;
}

// چک کردن CPU
$cpu = (int)$req['cpu'];
if ($cpu < 1) $cpu = 1;
if ($cpu > 16) $cpu = 16;

// چک کردن RAM
$ram = (int)$req['ram'];
if ($ram < 2) $ram = 2;
if ($ram > 128) $ram = 128;

// ============================================
// Inputs دقیقاً مطابق YAML
// ============================================
$inputs = [
    'vmName' => $req['vm_name'],
    'cpu' => $cpu,
    'memoryGB' => $ram,
    'bootDiskGB' => $bootDiskGB,
    'addExtraDisk' => $addExtraDisk,
    'extraDiskGB' => $extraDiskGB ?: 10
];

$payload = [
    'deploymentName' => $req['vm_name'],
    'projectId' => VRA_PROJECT_ID,
    'blueprintId' => $req['blueprint_id'],
    'reason' => $req['description'] ?: 'درخواست از طریق پورتال',
    'inputs' => $inputs
];

$result = vraPost('/blueprint/api/blueprint-requests', $payload);

if (in_array($result['code'], [200, 201, 202])) {
    $deployId = '';
    if (isset($result['data']['deploymentId'])) {
        $deployId = $result['data']['deploymentId'];
    } elseif (isset($result['data']['id'])) {
        $deployId = $result['data']['id'];
    }
    
    $stmt = $conn->prepare("UPDATE vm_requests SET status='approved', vra_deployment_id=? WHERE id=?");
    $stmt->bind_param("si", $deployId, $id);
    $stmt->execute();
    
    $extraDiskMsg = $addExtraDisk ? "Disk 2: {$extraDiskGB} GB\n" : "Disk 2: ندارد\n";
    
    echo json_encode([
        'success' => true, 
        'message' => "✅ درخواست با موفقیت به vRA ارسال شد!\n\n" .
                     "نام VM: {$req['vm_name']}\n" .
                     "CPU: {$cpu} Core\n" .
                     "RAM: {$ram} GB\n" .
                     "Disk 1: {$bootDiskGB} GB\n" .
                     $extraDiskMsg,
        'deploymentId' => $deployId
    ]);
} else {
    $err = is_array($result['data']) ? json_encode($result['data'], JSON_UNESCAPED_UNICODE) : $result['raw'];
    $errMsg = "HTTP {$result['code']}: $err";
    
    $stmt = $conn->prepare("UPDATE vm_requests SET status='failed', admin_note=? WHERE id=?");
    $stmt->bind_param("si", $errMsg, $id);
    $stmt->execute();
    
    echo json_encode(['success' => false, 'message' => 'خطا در ارسال به vRA: ' . $err]);
}
?>