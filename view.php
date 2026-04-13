<?php
require_once 'config.php';

$imageId = isset($_GET['id']) ? $_GET['id'] : '';
$imageData = null;

if ($imageId) {
    $data = readData();
    foreach ($data['images'] as $img) {
        if ($img['id'] === $imageId) {
            $imageData = $img;
            break;
        }
    }
}

if (!$imageData) {
    header('Location: gallery.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎀 Xem Ảnh 3D</title>
    <meta property="og:title" content="Xem ảnh 3D tuyệt đẹp">
    <meta property="og:image" content="<?php echo getUrl($imageData['url']); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            overflow: hidden;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        
        #info {
            position: fixed;
            top: 20px;
            left: 20px;
            color: white;
            background: rgba(0, 0, 0, 0.5);
            padding: 10px 20px;
            border-radius: 30px;
            backdrop-filter: blur(10px);
            z-index: 100;
        }
        
        .controls {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 15px;
            z-index: 100;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 30px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body>
    <div id="info">
        <i class="far fa-calendar"></i>
        <?= date('d/m/Y H:i', strtotime($imageData['uploaded_at'])) ?>
    </div>
    
    <div class="controls">
        <a href="gallery.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Gallery
        </a>
        <a href="index.php" class="btn btn-primary">
            <i class="fas fa-camera"></i>
            Tạo ảnh của bạn
        </a>
        <button class="btn btn-secondary" onclick="shareImage()">
            <i class="fas fa-share-alt"></i>
            Chia sẻ
        </button>
    </div>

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
        
        const scene = new THREE.Scene();
        scene.background = new THREE.Color('#764ba2');
        
        const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.set(4, 2, 6);
        
        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.shadowMap.enabled = true;
        document.body.appendChild(renderer.domElement);
        
        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.autoRotate = true;
        controls.autoRotateSpeed = 1.0;
        controls.enableZoom = true;
        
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
        // Load ảnh
        const textureLoader = new THREE.TextureLoader();
        textureLoader.load('<?= $imageData['url'] ?>', (texture) => {
            texture.minFilter = THREE.LinearFilter;  // Không làm mờ khi thu nhỏ
        texture.magFilter = THREE.LinearFilter;  // Không làm mờ khi phóng to
        texture.generateMipmaps = false;         // Tắt mipmap (giữ nguyên độ sắc nét)
            const geometry = new THREE.PlaneGeometry(3.2, 4.0);
            const material = new THREE.MeshStandardMaterial({
                map: texture,
                roughness: 0.3,
                metalness: 0.1
            });
            
            const photo = new THREE.Mesh(geometry, material);
            photo.castShadow = true;
            photo.receiveShadow = true;
            
            // Thêm khung
            const frameMat = new THREE.MeshStandardMaterial({
                color: 0xffaacc,
                roughness: 0.2,
                metalness: 0.3
            });
            
            const frame = new THREE.Mesh(new THREE.BoxGeometry(3.4, 4.2, 0.1), frameMat);
            frame.position.z = -0.06;
            
            const group = new THREE.Group();
            group.add(frame);
            group.add(photo);
            
            scene.add(group);
        });
        
        // Particles
        const starsGeo = new THREE.BufferGeometry();
        const starsPos = new Float32Array(3000);
        for (let i = 0; i < 3000; i += 3) {
            starsPos[i] = (Math.random() - 0.5) * 200;
            starsPos[i+1] = (Math.random() - 0.5) * 200;
            starsPos[i+2] = (Math.random() - 0.5) * 200;
        }
        starsGeo.setAttribute('position', new THREE.BufferAttribute(starsPos, 3));
        const starsMat = new THREE.PointsMaterial({color: 0xffffff, size: 0.1});
        const stars = new THREE.Points(starsGeo, starsMat);
        scene.add(stars);
        
        function animate() {
            requestAnimationFrame(animate);
            controls.update();
            stars.rotation.y += 0.0002;
            renderer.render(scene, camera);
        }
        
        animate();
        
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });
        
        window.shareImage = function() {
            if (navigator.share) {
                navigator.share({
                    title: 'Xem ảnh 3D của tôi',
                    url: window.location.href
                });
            } else {
                navigator.clipboard.writeText(window.location.href);
                alert('Link đã được copy!');
            }
        };
    </script>
</body>
</html>