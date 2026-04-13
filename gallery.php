<?php
require_once 'config.php';

$data = readData();
$images = array_reverse($data['images']); // Mới nhất lên đầu
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:image" content="<?php echo getUrl('assets/preview.jpg'); ?>">
    <title>🎨 Gallery 3D - Khám phá kỷ niệm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .header h1 {
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .gallery-item {
            position: relative;
            aspect-ratio: 3/4;
            border-radius: 15px;
            overflow: hidden;
            cursor: pointer;
            border: 3px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            background: rgba(0, 0, 0, 0.2);
        }
        
        .gallery-item:hover {
            transform: translateY(-5px);
            border-color: #ff69b4;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .gallery-item-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
            padding: 15px;
            color: white;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .gallery-item:hover .gallery-item-overlay {
            opacity: 1;
        }
        
        .view-count {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
            font-size: 14px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }
        
        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-images"></i>
                Gallery Cộng Đồng
            </h1>
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Về Studio
            </a>
        </div>
        
        <?php if (empty($images)): ?>
        <div class="empty-state">
            <i class="fas fa-camera"></i>
            <h2>Chưa có ảnh nào</h2>
            <p>Hãy là người đầu tiên upload ảnh!</p>
            <a href="index.php" style="display: inline-block; margin-top: 20px; padding: 10px 30px; background: #ff69b4; color: white; text-decoration: none; border-radius: 25px;">
                Upload ngay
            </a>
        </div>
        <?php else: ?>
        <div class="gallery">
            <?php foreach ($images as $image): ?>
            <div class="gallery-item" onclick="window.location.href='view.php?id=<?= $image['id'] ?>'">
                <img src="<?= $image['url'] ?>" alt="Memory" loading="lazy">
                <div class="gallery-item-overlay">
                    <div>
                        <i class="far fa-calendar-alt"></i>
                        <?= date('d/m/Y', strtotime($image['uploaded_at'])) ?>
                    </div>
                    <div class="view-count">
                        <i class="far fa-eye"></i>
                        <?= rand(10, 999) ?> lượt xem
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>