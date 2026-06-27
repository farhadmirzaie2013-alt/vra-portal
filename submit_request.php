<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['vmName']) || empty($data['blueprintId'])) {
    echo json_encode(['success' => false, 'message' => 'اطلاعات ناقص']);
    exit;
}

$conn = getDB();
$stmt = $conn->prepare("INSERT INTO vm_requests 
    (user_id, vm_name, description, cpu, ram, storage, os_template, blueprint_id, network, ip_address, add_extra_disk, extra_disk_size) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$addExtraDisk = (int)($data['addExtraDisk'] ?? 0);
$extraDiskSize = (int)($data['extraDiskSize'] ?? 0);

$stmt->bind_param("issiiisssssi",
    $_SESSION['user_id'],
    $data['vmName'],
    $data['description'],
    $data['cpu'],
    $data['ram'],
    $data['storage'],
    $data['osTemplate'],
    $data['blueprintId'],
    $data['network'],
    $data['ipAddress'],
    $addExtraDisk,
    $extraDiskSize
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'requestId' => 'REQ-' . $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'خطا در ذخیره: ' . $conn->error]);
}
?>