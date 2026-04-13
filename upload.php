<?php
// Bật hiển thị lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Đảm bảo không có output trước khi gửi JSON
ob_clean();

// Set header JSON ngay từ đầu
header('Content-Type: application/json');

try {
    // Kiểm tra config file
    if (!file_exists('config.php')) {
        throw new Exception('Không tìm thấy file config.php');
    }
    require_once 'config.php';
    
    // Kiểm tra session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Kiểm tra phương thức request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Phương thức không được hỗ trợ');
    }
    
    // Kiểm tra xem có file được upload không
    if (!isset($_FILES['image'])) {
        throw new Exception('Không có file nào được chọn');
    }
    
    $file = $_FILES['image'];
    
    // Kiểm tra lỗi upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = array(
            UPLOAD_ERR_INI_SIZE   => 'File vượt quá kích thước cho phép (upload_max_filesize)',
            UPLOAD_ERR_FORM_SIZE  => 'File vượt quá kích thước cho phép (MAX_FILE_SIZE)',
            UPLOAD_ERR_PARTIAL    => 'File chỉ được upload một phần',
            UPLOAD_ERR_NO_FILE    => 'Không có file nào được upload',
            UPLOAD_ERR_NO_TMP_DIR => 'Thiếu thư mục tạm',
            UPLOAD_ERR_CANT_WRITE => 'Không thể ghi file vào đĩa',
            UPLOAD_ERR_EXTENSION  => 'Upload bị dừng bởi PHP extension'
        );
        
        $errorMsg = isset($errorMessages[$file['error']]) 
                    ? $errorMessages[$file['error']] 
                    : 'Lỗi upload không xác định (code: ' . $file['error'] . ')';
        throw new Exception($errorMsg);
    }
    
    // Kiểm tra file có tồn tại không
    if (!file_exists($file['tmp_name'])) {
        throw new Exception('File tạm không tồn tại');
    }
    
    // Kiểm tra kích thước file
    $fileSize = filesize($file['tmp_name']);
    if ($fileSize > MAX_FILE_SIZE) {
        throw new Exception('File quá lớn (tối đa ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB)');
    }
    
    // === KIỂM TRA ĐỊNH DẠNG FILE (KHÔNG DÙNG finfo_open) ===
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = array('jpg', 'jpeg', 'png', 'gif', 'webp');
    
    if (!in_array($extension, $allowedExtensions)) {
        throw new Exception('Phần mở rộng file không hợp lệ: .' . $extension);
    }
    
    // Kiểm tra MIME type bằng function thay thế
    $mimeType = getMimeType($file['tmp_name']);
    $allowedMimeTypes = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
    
    if (!in_array($mimeType, $allowedMimeTypes)) {
        // Nếu MIME type không khớp, kiểm tra thêm bằng getimagesize
        $imageInfo = @getimagesize($file['tmp_name']);
        if (!$imageInfo) {
            throw new Exception('File không phải là ảnh hợp lệ');
        }
        $mimeType = $imageInfo['mime'];
        if (!in_array($mimeType, $allowedMimeTypes)) {
            throw new Exception('Định dạng file không được hỗ trợ: ' . $mimeType);
        }
    }
    
    // Tạo tên file duy nhất
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;
    
    // Tạo thư mục uploads nếu chưa tồn tại
    if (!file_exists(UPLOAD_DIR)) {
        if (!mkdir(UPLOAD_DIR, 0777, true)) {
            throw new Exception('Không thể tạo thư mục uploads');
        }
    }
    
    // Kiểm tra quyền ghi
    if (!is_writable(UPLOAD_DIR)) {
        throw new Exception('Thư mục uploads không có quyền ghi. Vui lòng kiểm tra permission (755 hoặc 777)');
    }
    
    // Di chuyển file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Không thể lưu file. Kiểm tra quyền ghi thư mục uploads');
    }
    
    // Thay đổi permission cho file
    @chmod($filepath, 0644);
    
    // Tối ưu ảnh (nếu có GD library)
    if (function_exists('imagecreatefromjpeg')) {
        optimizeImage($filepath, $extension);
    }
    
    // Lưu metadata
    $data = readData();
    $imageId = uniqid();
    
    $imageData = array(
        'id' => $imageId,
        'filename' => $filename,
        'url' => 'uploads/' . $filename,
        'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'guest',
        'uploaded_at' => date('Y-m-d H:i:s'),
        'size' => filesize($filepath),
        'mime_type' => $mimeType
    );
    
    $data['images'][] = $imageData;
    
    if (!saveData($data)) {
        throw new Exception('Đã upload file nhưng không thể lưu thông tin');
    }
    
    // Trả về kết quả thành công
    echo json_encode(array(
        'success' => true,
        'id' => $imageId,
        'url' => 'uploads/' . $filename,
        'filename' => $filename,
        'size' => filesize($filepath),
        'message' => 'Upload thành công'
    ));
    
} catch (Exception $e) {
    // Log lỗi
    error_log('Upload error: ' . $e->getMessage());
    
    // Trả về lỗi dạng JSON
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}

// === HÀM LẤY MIME TYPE (THAY THẾ finfo_open) ===
function getMimeType($filepath) {
    // Cách 1: Dùng mime_content_type nếu có
    if (function_exists('mime_content_type')) {
        return mime_content_type($filepath);
    }
    
    // Cách 2: Dùng getimagesize
    $imageInfo = @getimagesize($filepath);
    if ($imageInfo && isset($imageInfo['mime'])) {
        return $imageInfo['mime'];
    }
    
    // Cách 3: Dựa vào extension
    $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
    $mimeMap = array(
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp'
    );
    
    return isset($mimeMap[$extension]) ? $mimeMap[$extension] : 'application/octet-stream';
}

// === HÀM TỐI ƯU ẢNH ===
function optimizeImage($filepath, $extension) {
    // Lấy kích thước ảnh
    $size = @getimagesize($filepath);
    if (!$size) return;
    
    $width = $size[0];
    $height = $size[1];
    $maxDimension = 2048; // Giới hạn 2048px
    
    // Nếu ảnh đã nhỏ hơn giới hạn thì không cần resize
    if ($width <= $maxDimension && $height <= $maxDimension) {
        return;
    }
    
    // Tính kích thước mới
    if ($width > $height) {
        $newWidth = $maxDimension;
        $newHeight = intval($height * ($maxDimension / $width));
    } else {
        $newHeight = $maxDimension;
        $newWidth = intval($width * ($maxDimension / $height));
    }
    
    // Tạo ảnh từ file
    $src = null;
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $src = @imagecreatefromjpeg($filepath);
            break;
        case 'png':
            $src = @imagecreatefrompng($filepath);
            break;
        case 'gif':
            $src = @imagecreatefromgif($filepath);
            break;
        case 'webp':
            if (function_exists('imagecreatefromwebp')) {
                $src = @imagecreatefromwebp($filepath);
            }
            break;
    }
    
    if (!$src) return;
    
    // Tạo ảnh mới
    $dst = imagecreatetruecolor($newWidth, $newHeight);
    
    // Giữ transparency cho PNG
    if ($extension == 'png') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }
    
    // Resize
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Lưu lại
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($dst, $filepath, 85);
            break;
        case 'png':
            imagepng($dst, $filepath, 8);
            break;
        case 'gif':
            imagegif($dst, $filepath);
            break;
        case 'webp':
            if (function_exists('imagewebp')) {
                imagewebp($dst, $filepath, 85);
            }
            break;
    }
    
    imagedestroy($src);
    imagedestroy($dst);
}
?>