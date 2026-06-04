<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'config/db.php';
require_once 'includes/check_auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT balance_credits, subscription_status, subscription_expires_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$has_access = false;
if ($user['subscription_status'] == 'active') {
    if (strtotime($user['subscription_expires_at']) > time() || !$user['subscription_expires_at']) {
        $has_access = true;
    }
} elseif ($user['balance_credits'] > 0) {
    $has_access = true;
}

if (!$has_access) {
    die("❌ Нет доступа к генерации. Пополните баланс или оформите подписку.");
}

$result_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photos'])) {
    $files = $_FILES['photos'];
    $prompt = trim($_POST['prompt'] ?? '');
    $success_count = 0;
    $failed_count = 0;
    
    if (!is_dir('uploads/original')) mkdir('uploads/original', 0777, true);
    if (!is_dir('uploads/result')) mkdir('uploads/result', 0777, true);
    
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        
        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $allowed)) {
            $failed_count++;
            continue;
        }
        
        $original_name = bin2hex(random_bytes(16)) . '.' . $ext;
        $original_path = 'uploads/original/' . $original_name;
        move_uploaded_file($files['tmp_name'][$i], $original_path);
        
        $result_name = 'result_' . $original_name;
        $result_path = 'uploads/result/' . $result_name;
        copy($original_path, $result_path);
        
        $stmt = $pdo->prepare("INSERT INTO generations (user_id, original_image_path, result_image_path, prompt, credits_spent, status, created_at) VALUES (?, ?, ?, ?, 1, 'completed', NOW())");
        $stmt->execute([$_SESSION['user_id'], $original_path, $result_path, $prompt]);
        $success_count++;
    }
    
    if ($success_count > 0 && $user['subscription_status'] != 'active') {
        $pdo->prepare("UPDATE users SET balance_credits = balance_credits - ? WHERE id = ?")->execute([$success_count, $_SESSION['user_id']]);
    }
    
    $result_message = "✅ Готово! Сгенерировано: $success_count, Ошибок: $failed_count";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пакетная генерация - AI Card Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        
        .dashboard { display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 30px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h2 {
            font-size: 24px;
            background: linear-gradient(135deg, #a855f7, #667eea);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .sidebar-nav { padding: 24px; }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar-nav a i { width: 24px; font-size: 18px; }
        .sidebar-nav a:hover { background: rgba(255,255,255,0.1); color: white; }
        
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 24px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }
        
        .top-bar {
            background: white;
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .batch-card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            background: #f8fafc;
        }
        
        .upload-area:hover {
            border-color: #667eea;
            background: #f1f5f9;
        }
        
        .upload-area i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .file-list {
            margin-top: 20px;
            background: #f1f5f9;
            border-radius: 16px;
            padding: 15px;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
            margin: 15px 0;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .btn-batch {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 40px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-batch:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102,126,234,0.4);
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 16px;
            margin-bottom: 20px;
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #06d6a0;
        }
        
        .info-text {
            background: #f8fafc;
            padding: 15px;
            border-radius: 16px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
            .top-bar { flex-direction: column; text-align: center; gap: 15px; }
            .batch-card { padding: 25px; }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-magic"></i> AI Card</h2>
                <p style="font-size: 12px; margin-top: 8px; opacity: 0.7;">Генератор карточек товаров</p>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i><span>Дашборд</span></a>
                <a href="history.php"><i class="fas fa-history"></i><span>История</span></a>
                <a href="payments.php"><i class="fas fa-credit-card"></i><span>Платежи</span></a>
                <a href="shop.php"><i class="fas fa-store"></i><span>Магазин знаний</span></a>
                <a href="settings.php"><i class="fas fa-cog"></i><span>Настройки</span></a>
                <a href="support.php"><i class="fas fa-headset"></i><span>Поддержка</span></a>
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" style="color: rgba(255,255,255,0.7); text-decoration: none; display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-sign-out-alt"></i><span>Выйти</span>
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="top-bar">
                <h1 style="font-size: 28px;"><i class="fas fa-layer-group"></i> Пакетная генерация</h1>
                <div>
                    <span style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 8px 20px; border-radius: 40px;">
                        <i class="fas fa-coins"></i> Баланс: <?= $user['balance_credits'] == -1 ? '∞' : $user['balance_credits'] ?>
                    </span>
                </div>
            </div>
            
            <div class="batch-card">
                <?php if ($result_message): ?>
                    <div class="alert"><?= htmlspecialchars($result_message) ?></div>
                <?php endif; ?>
                
                <div class="info-text">
                    <i class="fas fa-info-circle" style="color: #667eea;"></i>
                    Загрузите до 10 фото одновременно. Каждая генерация стоит 1 кредит.
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="batchForm">
                    <div class="upload-area" id="uploadArea">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Нажмите или перетащите файлы сюда</p>
                        <p style="font-size: 12px; margin-top: 8px;">JPEG, PNG, WEBP до 10MB</p>
                        <input type="file" name="photos[]" id="fileInput" accept="image/*" multiple style="display: none;" required>
                    </div>
                    
                    <div id="fileList" class="file-list" style="display: none;"></div>
                    
                    <textarea name="prompt" class="form-control" rows="3" placeholder="📝 Промпт (опционально, применяется ко всем фото): улучши качество, убери фон, сделай белый фон..."></textarea>
                    
                    <button type="submit" class="btn-batch" id="submitBtn" disabled>
                        <i class="fas fa-play"></i> Запустить генерацию
                    </button>
                </form>
                
                <p style="text-align: center; margin-top: 20px;">
                    <a href="dashboard.php" style="color: #667eea;">← Вернуться в дашборд</a>
                </p>
            </div>
        </main>
    </div>
    
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileListDiv = document.getElementById('fileList');
        const submitBtn = document.getElementById('submitBtn');
        let selectedFiles = [];
        
        uploadArea.addEventListener('click', () => fileInput.click());
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#667eea';
            uploadArea.style.background = '#f1f5f9';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = '#cbd5e1';
            uploadArea.style.background = '#f8fafc';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#cbd5e1';
            uploadArea.style.background = '#f8fafc';
            fileInput.files = e.dataTransfer.files;
            updateFileList();
        });
        
        fileInput.addEventListener('change', updateFileList);
        
        function updateFileList() {
            selectedFiles = Array.from(fileInput.files);
            if (selectedFiles.length > 0) {
                fileListDiv.style.display = 'block';
                fileListDiv.innerHTML = '<strong>Выбрано файлов: ' + selectedFiles.length + '</strong><br>' +
                    selectedFiles.map(f => `<div class="file-item"><i class="fas fa-image"></i> ${f.name}</div>`).join('');
                submitBtn.disabled = false;
            } else {
                fileListDiv.style.display = 'none';
                submitBtn.disabled = true;
            }
        }
    </script>
</body>
</html>