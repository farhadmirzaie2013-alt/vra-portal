<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
requireAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);
$note = $data['note'] ?? '';

$conn = getDB();
$stmt = $conn->prepare("UPDATE vm_requests SET status='rejected', admin_note=? WHERE id=?");
$stmt->bind_param("si", $note, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}
?>