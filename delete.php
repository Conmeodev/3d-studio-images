<?php
require_once 'config.php';

// Chỉ start session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Phần còn lại giữ nguyên...

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id'])) {
        throw new Exception('Thiếu ID ảnh');
    }
    
    $data = readData();
    $imageFound = false;
    
    foreach ($data['images'] as $key => $image) {
        if ($image['id'] === $input['id'] && $image['user_id'] === $_SESSION['user_id']) {
            // Xóa file
            $filepath = UPLOAD_DIR . $image['filename'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            // Xóa khỏi data
            unset($data['images'][$key]);
            $imageFound = true;
            break;
        }
    }
    
    if (!$imageFound) {
        throw new Exception('Không tìm thấy ảnh hoặc không có quyền xóa');
    }
    
    $data['images'] = array_values($data['images']);
    saveData($data);
    
    echo json_encode([
        'success' => true,
        'message' => 'Đã xóa ảnh'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>