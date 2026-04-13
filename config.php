<?php
// Cấu hình chung
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('DATA_FILE', __DIR__ . '/data/images.json');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Tạo thư mục nếu chưa tồn tại
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}
if (!file_exists(dirname(DATA_FILE))) {
    mkdir(dirname(DATA_FILE), 0777, true);
}

// Khởi tạo data file nếu chưa có
if (!file_exists(DATA_FILE)) {
    file_put_contents(DATA_FILE, json_encode(array('images' => array())));
}

// Hàm đọc dữ liệu
function readData() {
    if (!file_exists(DATA_FILE)) {
        return array('images' => array());
    }
    $content = file_get_contents(DATA_FILE);
    $data = json_decode($content, true);
    if (!is_array($data)) {
        return array('images' => array());
    }
    if (!isset($data['images'])) {
        $data['images'] = array();
    }
    return $data;
}

// Hàm lưu dữ liệu
function saveData($data) {
    if (!is_array($data)) {
        $data = array('images' => array());
    }
    if (!isset($data['images'])) {
        $data['images'] = array();
    }
    return file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

// Hàm tạo ID duy nhất
function generateId($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString . '_' . time();
}

// Hàm lấy URL đầy đủ
function getUrl($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/');
    return $protocol . $host . $basePath . '/' . ltrim($path, '/');
}

// Hàm kiểm tra allowed types
function isAllowedType($mimeType) {
    $allowed = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
    return in_array($mimeType, $allowed);
}

// Debug function
function debug_log($message) {
    $logFile = __DIR__ . '/debug.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}
?>