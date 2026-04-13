<?php
require_once 'config.php';

// Chỉ start session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tạo ID phiên cho người dùng
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = generateId(8);
}
$userId = $_SESSION['user_id'];

// Lấy danh sách ảnh của user hiện tại
$data = readData();
$userImages = array();
foreach ($data['images'] as $img) {
    if ($img['user_id'] === $userId) {
        $userImages[] = $img;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>🎀  Tạo Kỷ Niệm Của Bạn 🎀</title>
    <meta property="og:title" content="Studio 3D Tình Yêu">
    <meta property="og:description" content="Tạo và chia sẻ những kỷ niệm 3D tuyệt đẹp">
    <meta property="og:image" content="<?php echo getUrl('assets/preview.jpg'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            margin: 0;
            overflow: hidden;
            font-family: 'Segoe UI', 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        #canvas-container {
            width: 100vw;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
        }
        
        /* UI Overlay */
        .ui-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 100;
        }
        
        .ui-overlay * {
            pointer-events: auto;
        }
        
        /* Header */
        .header {
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 15px 25px;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .nav-buttons {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 25px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            box-shadow: 0 4px 15px rgba(238, 90, 36, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(238, 90, 36, 0.6);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        /* Upload Panel */
        .upload-panel {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 20px 30px;
            border-radius: 60px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            display: flex;
            gap: 20px;
            align-items: center;
            z-index: 1000;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            background: linear-gradient(45deg, #f093fb, #f5576c);
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4);
        }
        
        .file-input-label:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(245, 87, 108, 0.6);
        }
        
        .file-name {
            color: white;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        /* Share Panel */
        .share-panel {
            position: absolute;
            bottom: 30px;
            right: 30px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .share-btn {
            width: 50px;
            height: 50px;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .share-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }
        
        /* Gallery Sidebar */
        .gallery-sidebar {
            position: absolute;
            right: 30px;
            top: 120px;
            width: 280px;
            max-height: calc(100vh - 200px);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow-y: auto;
            transition: transform 0.3s ease;
        }
        
        .gallery-sidebar.hidden {
            transform: translateX(350px);
        }
        
        .gallery-header {
            color: white;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        
        .gallery-item {
            aspect-ratio: 1;
            border-radius: 10px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .gallery-item:hover {
            transform: scale(1.05);
            border-color: #ff6b6b;
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .gallery-item .delete-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(255, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .gallery-item:hover .delete-btn {
            opacity: 1;
        }
        
        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 100px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 12px 24px;
            border-radius: 30px;
            z-index: 10000;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                transform: translate(-50%, 100px);
                opacity: 0;
            }
            to {
                transform: translate(-50%, 0);
                opacity: 1;
            }
        }
        
        /* Loading Spinner */
        .loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 10000;
            display: none;
        }
        
        .loading.active {
            display: block;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                padding: 10px 15px;
            }
            
            .logo span {
                display: none;
            }
            
            .upload-panel {
                flex-direction: column;
                width: 90%;
                padding: 15px;
            }
            
            .gallery-sidebar {
                width: calc(100% - 40px);
                right: 20px;
            }
        }
        
        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 5px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div id="canvas-container"></div>
    
    <!-- Loading -->
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>
    
    <!-- UI Overlay -->
    <div class="ui-overlay">
        <!-- Header -->
        <div class="header">
            <div class="logo">
                <i class="fas fa-heart" style="color: #ff6b6b;"></i>
                <span>Tạo ảnh 3D</span>
            </div>
            <div class="nav-buttons">
                <button class="btn btn-secondary" onclick="toggleGallery()">
                    <i class="fas fa-images"></i>
                    <span>Gallery</span>
                </button>
                <a href="gallery.php" class="btn btn-secondary">
                    <i class="fas fa-globe"></i>
                    <span>Khám phá</span>
                </a>
            </div>
        </div>
        
        <!-- Gallery Sidebar -->
        <div class="gallery-sidebar" id="gallerySidebar">
            <div class="gallery-header">
                <h3><i class="fas fa-history"></i> Ảnh của bạn</h3>
                <button class="btn btn-secondary" onclick="toggleGallery()" style="padding: 5px 10px;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="gallery-grid" id="userGallery">
                <?php foreach ($userImages as $image): ?>
                <div class="gallery-item" onclick="loadImage('<?php echo $image['url']; ?>', '<?php echo $image['id']; ?>')">
                    <img src="<?php echo $image['url']; ?>" alt="Memory">
                    <button class="delete-btn" onclick="event.stopPropagation(); deleteImage('<?php echo $image['id']; ?>')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Upload Panel -->
        <div class="upload-panel">
            <div class="file-input-wrapper">
                <input type="file" id="fileInput" accept="image/*" name="image" />
                <label for="fileInput" class="file-input-label">
                    <i class="fas fa-cloud-upload-alt"></i>
                    Chọn ảnh
                </label>
            </div>
            <div class="file-name" id="fileName">Chưa chọn file</div>
            <button class="btn btn-primary" onclick="uploadImage()">
                <i class="fas fa-magic"></i>
                Tạo 3D
            </button>
        </div>
        
        <!-- Share Panel -->
        <div class="share-panel">
            <button class="share-btn" onclick="shareImage()" id="shareBtn" style="display: none;">
                <i class="fas fa-share-alt"></i>
            </button>
            <button class="share-btn" onclick="downloadImage()" id="downloadBtn" style="display: none;">
                <i class="fas fa-download"></i>
            </button>
            <button class="share-btn" onclick="toggleFullscreen()">
                <i class="fas fa-expand"></i>
            </button>
        </div>
    </div>

    <!-- Three.js Libraries -->
    <script type="importmap">
        {
            "imports": {
                "three": "https://unpkg.com/three@0.128.0/build/three.module.js",
                "three/addons/": "https://unpkg.com/three@0.128.0/examples/jsm/"
            }
        }
    </script>

    <script type="module">
        import * as THREE from 'three';
        import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
        
        // Khởi tạo scene
        const scene = new THREE.Scene();
        scene.background = new THREE.Color('#667eea');
        scene.fog = new THREE.FogExp2('#667eea', 0.002);
        
        const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.set(5, 3, 8);
        
        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(window.devicePixelRatio);
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        document.getElementById('canvas-container').appendChild(renderer.domElement);
        
        // Controls
        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.05;
        controls.autoRotate = true;
        controls.autoRotateSpeed = 1.0;
        controls.enableZoom = true;
        controls.enablePan = false;
        controls.maxPolarAngle = Math.PI / 2;
        
        /// === ÁNH SÁNG TỐI ƯU CHO ẢNH 3D ===



// 3. Fill Light bên trái - Bổ sung ánh sáng, giảm bóng đổ
const leftFill = new THREE.PointLight(0xffeedd, 0.8);
leftFill.position.set(-3, 2, 3);
scene.add(leftFill);

// 4. Fill Light bên phải - Cân bằng ánh sáng
const rightFill = new THREE.PointLight(0xffeedd, 0.6);
rightFill.position.set(3, 2, 3);
scene.add(rightFill);

// 5. Rim Light - Tạo viền sáng nổi bật
const rimLight = new THREE.PointLight(0xffffff, 0.7);
rimLight.position.set(0, 3, -5);
scene.add(rimLight);

// 6. Bottom Light - Giảm bóng tối dưới cằm
const bottomLight = new THREE.PointLight(0xffeedd, 0.3);
bottomLight.position.set(0, -2, 2);
scene.add(bottomLight);
        
        // Thêm particles background
        const starsGeometry = new THREE.BufferGeometry();
        const starsCount = 2000;
        const starsPositions = new Float32Array(starsCount * 3);
        for (let i = 0; i < starsCount * 3; i += 3) {
            starsPositions[i] = (Math.random() - 0.5) * 200;
            starsPositions[i+1] = (Math.random() - 0.5) * 200;
            starsPositions[i+2] = (Math.random() - 0.5) * 200;
        }
        starsGeometry.setAttribute('position', new THREE.BufferAttribute(starsPositions, 3));
        const starsMaterial = new THREE.PointsMaterial({color: 0xffffff, size: 0.1});
        const stars = new THREE.Points(starsGeometry, starsMaterial);
        scene.add(stars);
        
        // Khung ảnh chính
        let mainPhotoGroup = new THREE.Group();
        scene.add(mainPhotoGroup);
        
        function createPhotoFrame(texture) {
            // Xóa frame cũ
            while(mainPhotoGroup.children.length) {
                mainPhotoGroup.remove(mainPhotoGroup.children[0]);
            }
            
            const width = 3.2;
            const height = 4.0;
            
            // Ảnh chính
            const photoMat = new THREE.MeshStandardMaterial({
                map: texture,
                roughness: 0.3,
                metalness: 0.1,
                emissive: new THREE.Color(0x333333),
                emissiveIntensity: 0.2
            });
            const photo = new THREE.Mesh(new THREE.PlaneGeometry(width, height), photoMat);
            photo.castShadow = true;
            photo.receiveShadow = true;
            photo.position.z = 0.01;
            
            // Khung viền
            const frameMat = new THREE.MeshStandardMaterial({
                color: 0xffaacc,
                roughness: 0.2,
                metalness: 0.3,
                emissive: new THREE.Color(0x552233),
                emissiveIntensity: 0.3
            });
            
            const frame = new THREE.Mesh(new THREE.BoxGeometry(width + 0.2, height + 0.2, 0.1), frameMat);
            frame.position.z = -0.05;
            frame.castShadow = true;
            frame.receiveShadow = true;
            
            // Thêm hiệu ứng glow
            const glowMat = new THREE.MeshBasicMaterial({
                color: 0xff69b4,
                transparent: true,
                opacity: 0.3,
                side: THREE.BackSide
            });
            const glow = new THREE.Mesh(new THREE.PlaneGeometry(width + 0.3, height + 0.3), glowMat);
            glow.position.z = -0.1;
            
            mainPhotoGroup.add(frame);
            mainPhotoGroup.add(photo);
            mainPhotoGroup.add(glow);
            
            // Thêm trái tim bay xung quanh
            for (let i = 0; i < 8; i++) {
                const heart = createHeart();
                const angle = (i / 8) * Math.PI * 2;
                heart.position.set(Math.cos(angle) * 2.5, Math.sin(angle) * 1.5, 0.5);
                mainPhotoGroup.add(heart);
            }
        }
        
        function createHeart() {
            const canvas = document.createElement('canvas');
            canvas.width = 64;
            canvas.height = 64;
            const ctx = canvas.getContext('2d');
            
            ctx.fillStyle = '#ff3366';
            ctx.shadowColor = '#ff69b4';
            ctx.shadowBlur = 15;
            
            ctx.beginPath();
            ctx.moveTo(32, 50);
            ctx.bezierCurveTo(10, 30, 10, 10, 32, 20);
            ctx.bezierCurveTo(54, 10, 54, 30, 32, 50);
            ctx.fill();
            
            const texture = new THREE.CanvasTexture(canvas);
            const material = new THREE.SpriteMaterial({ 
                map: texture,
                blending: THREE.AdditiveBlending
            });
            const sprite = new THREE.Sprite(material);
            sprite.scale.set(0.3, 0.3, 0.3);
            
            return sprite;
        }
        
        // Tạo texture mặc định
        function createDefaultTexture() {
            const canvas = document.createElement('canvas');
            canvas.width = 800;
            canvas.height = 1000;
            const ctx = canvas.getContext('2d');
            
            const gradient = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
            gradient.addColorStop(0, '#ff9a9e');
            gradient.addColorStop(1, '#fecfef');
            
            ctx.fillStyle = gradient;
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            
            ctx.fillStyle = 'white';
            ctx.font = 'bold 50px "Segoe UI"';
            ctx.textAlign = 'center';
            ctx.shadowColor = '#ff69b4';
            ctx.shadowBlur = 20;
            ctx.fillText('✨ Tải ảnh của bạn lên ✨', canvas.width/2, canvas.height/2);
            
            return new THREE.CanvasTexture(canvas);
        }
        
        createPhotoFrame(createDefaultTexture());
        
        // Animation
        let clock = new THREE.Clock();
        
        function animate() {
            const delta = clock.getDelta();
            const time = performance.now() * 0.001;
            
            controls.update();
            
            // Hiệu ứng bay
            if (mainPhotoGroup) {
                mainPhotoGroup.position.y = Math.sin(time * 1.5) * 0.2;
                mainPhotoGroup.rotation.z = Math.sin(time * 0.5) * 0.05;
            }
            
            stars.rotation.y += 0.0002;
            
            renderer.render(scene, camera);
            
            requestAnimationFrame(animate);
        }
        
        animate();
        
        // Resize handler
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });
        
        // Export functions for global use
        window.loadImage = function(url, id) {
            const texture = new THREE.TextureLoader().load(url);
            createPhotoFrame(texture);
            currentImageId = id;
            document.getElementById('shareBtn').style.display = 'block';
            document.getElementById('downloadBtn').style.display = 'block';
        };
        
        let currentImageId = null;
        
        window.uploadImage = async function() {
            const fileInput = document.getElementById('fileInput');
            const file = fileInput.files[0];
            
            if (!file) {
                showToast('Vui lòng chọn một ảnh!', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('image', file);
            
            document.getElementById('loading').classList.add('active');
            
            try {
                const response = await fetch('upload.php', {
                    method: 'POST',
                    body: formData
                });
                console.log(response);
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Upload thành công!', 'success');
                    loadImage(result.url, result.id);
                    
                    // Thêm vào gallery
                    addToGallery(result.url, result.id);
                    
                    // Cập nhật file name
                    document.getElementById('fileName').textContent = file.name;
                } else {
                    showToast(result.error || 'Upload thất bại!', 'error');
                }
            } catch (error) {
                console.error('Upload error:', error);
                showToast('Lỗi kết nối!', 'error');
            } finally {
                document.getElementById('loading').classList.remove('active');
            }
        };
        
        window.deleteImage = async function(id) {
            if (!confirm('Bạn có chắc muốn xóa ảnh này?')) return;
            
            try {
                const response = await fetch('delete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: id })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Đã xóa ảnh!', 'success');
                    location.reload();
                } else {
                    showToast(result.error || 'Xóa thất bại!', 'error');
                }
            } catch (error) {
                showToast('Lỗi kết nối!', 'error');
            }
        };
        
        window.shareImage = function() {
            if (!currentImageId) return;
            
            const shareUrl = window.location.origin + window.location.pathname.replace('index.php', '') + 'view.php?id=' + currentImageId;
            
            if (navigator.share) {
                navigator.share({
                    title: 'Xem ảnh 3D của tôi',
                    text: 'Hãy xem bức ảnh 3D tuyệt đẹp này!',
                    url: shareUrl
                });
            } else {
                navigator.clipboard.writeText(shareUrl);
                showToast('Link đã được copy!', 'success');
            }
        };
        
        window.downloadImage = function() {
            if (!currentImageId) return;
            
            const canvas = renderer.domElement;
            const dataURL = canvas.toDataURL('image/png');
            
            const link = document.createElement('a');
            link.download = '3d-photo-' + currentImageId + '.png';
            link.href = dataURL;
            link.click();
        };
        
        window.toggleGallery = function() {
            const sidebar = document.getElementById('gallerySidebar');
            sidebar.classList.toggle('hidden');
        };
        
        window.toggleFullscreen = function() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        };
        
        function addToGallery(url, id) {
            const gallery = document.getElementById('userGallery');
            const item = document.createElement('div');
            item.className = 'gallery-item';
            item.setAttribute('onclick', 'loadImage(\'' + url + '\', \'' + id + '\')');
            item.innerHTML = `
                <img src="${url}" alt="Memory">
                <button class="delete-btn" onclick="event.stopPropagation(); deleteImage('${id}')">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            gallery.insertBefore(item, gallery.firstChild);
        }
        
        function showToast(message, type) {
            type = type || 'info';
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.style.background = type === 'error' ? 'rgba(255, 0, 0, 0.8)' : 
                                     type === 'success' ? 'rgba(0, 255, 0, 0.8)' : 
                                     'rgba(0, 0, 0, 0.8)';
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
        
        // File input change
        document.getElementById('fileInput').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Chưa chọn file';
            document.getElementById('fileName').textContent = fileName;
        });
    </script>
</body>
</html>