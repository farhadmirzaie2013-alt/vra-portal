<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/vra_auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'لطفاً ابتدا وارد شوید']);
    exit;
}

try {
    // استفاده از Blueprint API (چون Catalog کار نمی‌کند)
    $result = vraGet('/blueprint/api/blueprints?size=200');
    
    $templates = [];
    
    if (isset($result['data']['content']) && is_array($result['data']['content'])) {
        foreach ($result['data']['content'] as $bp) {
            // فقط Blueprint های released را نمایش بده (اختیاری)
            $templates[] = [
                'id' => $bp['id'],
                'name' => $bp['name'],
                'description' => isset($bp['description']) ? $bp['description'] : 'Cloud Template',
                'status' => $bp['status'] ?? 'unknown'
            ];
        }
    }
    
    if (empty($templates)) {
        echo json_encode([
            'success' => false,
            'message' => 'هیچ Blueprint ای یافت نشد'
        ]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'templates' => $templates,
        'count' => count($templates)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطا: ' . $e->getMessage()
    ]);
}
?>