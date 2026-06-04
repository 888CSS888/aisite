<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

if (!$admin || $admin['is_admin'] != 1) {
    die('Доступ запрещён');
}

// Обработка AJAX-запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $request_id = $_POST['request_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    $admin_comment = $_POST['admin_comment'] ?? '';
    
    if ($action === 'update_status' && $request_id && $status) {
        $stmt = $pdo->prepare("UPDATE refund_requests SET status = ?, admin_comment = ? WHERE id = ?");
        $stmt->execute([$status, $admin_comment, $request_id]);
        
        if ($status == 'completed') {
            $stmt = $pdo->prepare("SELECT user_id FROM refund_requests WHERE id = ?");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();
            if ($request) {
                $pdo->prepare("UPDATE users SET balance_credits = 0 WHERE id = ?")->execute([$request['user_id']]);
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Статус обновлён']);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
    exit;
}

// Получение информации о пользователе (AJAX)
if (isset($_GET['get_user_info'])) {
    $user_id = $_GET['get_user_info'];
    $stmt = $pdo->prepare("SELECT id, name, email, balance_credits FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    header('Content-Type: application/json');
    echo json_encode($user_info);
    exit;
}

// Массовое обновление (обычный POST)
if (isset($_POST['bulk_update'])) {
    $status = $_POST['bulk_status'];
    $ids = $_POST['selected_ids'] ?? [];
    if (!empty($ids)) {
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("UPDATE refund_requests SET status = ? WHERE id IN ($placeholders)");
        $stmt->execute(array_merge([$status], $ids));
        $message = "Обновлено " . count($ids) . " заявок";
    }
}

// Получение статистики
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
    FROM refund_requests
")->fetch();

$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$query = "SELECT * FROM refund_requests WHERE 1=1";
$params = [];

if ($status_filter && $status_filter != 'all') {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}
if ($date_from) {
    $query .= " AND DATE(created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $query .= " AND DATE(created_at) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY 
    CASE status WHEN 'new' THEN 1 WHEN 'processing' THEN 2 ELSE 3 END,
    created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заявки на возврат - Админ-панель</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { margin-bottom: 20px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .stat-number { font-size: 28px; font-weight: 800; }
        .stat-label { font-size: 12px; color: #64748b; margin-top: 5px; }
        .stat-card.new .stat-number { color: #f8961e; }
        .stat-card.processing .stat-number { color: #667eea; }
        .stat-card.completed .stat-number { color: #06d6a0; }
        .stat-card.rejected .stat-number { color: #ef476f; }
        
        .filters {
            background: white;
            padding: 15px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 12px; color: #64748b; }
        .filter-group input, .filter-group select { padding: 8px 12px; border: 2px solid #e2e8f0; border-radius: 12px; font-family: inherit; }
        button { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 8px 16px; border: none; border-radius: 12px; cursor: pointer; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        
        table { width: 100%; background: white; border-radius: 20px; overflow: hidden; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        th { background: #f8fafc; font-weight: 600; }
        tr:hover { background: #f8fafc; }
        .status-new { color: #f8961e; font-weight: 600; }
        .status-processing { color: #667eea; font-weight: 600; }
        .status-completed { color: #06d6a0; font-weight: 600; }
        .status-rejected { color: #ef476f; font-weight: 600; }
        
        /* Модальное окно - правильные стили */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            z-index: 10000;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-container {
            background: white;
            border-radius: 24px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            position: relative;
            z-index: 10001;
        }
        .modal-container h3 { margin-bottom: 20px; }
        .modal-container textarea, .modal-container select {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .table-wrapper { overflow-x: auto; }
        .checkbox-col { width: 30px; }
        .bulk-bar {
            background: white;
            padding: 15px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .filters { flex-direction: column; align-items: stretch; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-undo-alt"></i> Заявки на возврат
            <a href="index.php" style="font-size: 14px; color: #667eea;">← Назад в админ-панель</a>
        </h1>
        
        <?php if (isset($message)): ?>
            <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 12px; margin-bottom: 20px;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card new"><div class="stat-number"><?= $stats['new_count'] ?? 0 ?></div><div class="stat-label">🟠 Новые</div></div>
            <div class="stat-card processing"><div class="stat-number"><?= $stats['processing_count'] ?? 0 ?></div><div class="stat-label">🟣 В обработке</div></div>
            <div class="stat-card completed"><div class="stat-number"><?= $stats['completed_count'] ?? 0 ?></div><div class="stat-label">🟢 Завершены</div></div>
            <div class="stat-card rejected"><div class="stat-number"><?= $stats['rejected_count'] ?? 0 ?></div><div class="stat-label">🔴 Отклонены</div></div>
        </div>
        
        <form method="GET" class="filters">
            <div class="filter-group"><label>Статус</label><select name="status"><option value="all">Все</option><option value="new">Новые</option><option value="processing">В обработке</option><option value="completed">Завершены</option><option value="rejected">Отклонены</option></select></div>
            <div class="filter-group"><label>Дата от</label><input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>"></div>
            <div class="filter-group"><label>Дата до</label><input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>"></div>
            <div class="filter-group"><button type="submit"><i class="fas fa-search"></i> Применить</button></div>
            <div class="filter-group"><a href="refunds.php" style="padding: 8px 16px; background: #e2e8f0; border-radius: 12px; text-decoration: none; color: #333;">Сбросить</a></div>
        </form>
        
        <form method="POST" id="bulkForm">
            <div class="bulk-bar">
                <span><i class="fas fa-check-square"></i> <span id="selectedCount">0</span> заявок выбрано</span>
                <select name="bulk_status"><option value="processing">В обработку</option><option value="completed">Завершить</option><option value="rejected">Отклонить</option></select>
                <button type="submit" name="bulk_update">Применить к выбранным</button>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead><tr><th class="checkbox-col"><input type="checkbox" id="selectAll"></th><th>ID</th><th>Дата</th><th>Пользователь</th><th>Причина</th><th>Баланс</th><th>Статус</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr><td colspan="8" style="text-align: center;">Нет заявок на возврат</td></tr>
                        <?php else: ?>
                            <?php foreach ($requests as $r): ?>
                            <tr id="row-<?= $r['id'] ?>">
                                <td class="checkbox-col"><input type="checkbox" name="selected_ids[]" value="<?= $r['id'] ?>" class="rowCheckbox"></td>
                                <td><?= $r['id'] ?></td>
                                <td><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></td>
                                <td><strong><?= htmlspecialchars($r['user_name'] ?? '—') ?></strong><br><small><?= htmlspecialchars($r['user_email']) ?></small></td>
                                <td><strong><?= htmlspecialchars($r['reason']) ?></strong><?php if ($r['comment']): ?><div style="font-size:12px;color:#64748b;"><?= htmlspecialchars(mb_strimwidth($r['comment'],0,80,'...')) ?></div><?php endif; ?></td>
                                <td><?= $r['balance_credits'] ?> кредитов</td>
                                <td class="status-<?= $r['status'] ?>"><?= $r['status'] == 'new' ? '🟠 Новый' : ($r['status'] == 'processing' ? '🟣 В обработке' : ($r['status'] == 'completed' ? '🟢 Завершён' : '🔴 Отклонён')) ?></td>
                                <td><button type="button" class="btn-sm editBtn" data-id="<?= $r['id'] ?>" data-status="<?= $r['status'] ?>" data-comment="<?= htmlspecialchars($r['admin_comment'] ?? '') ?>"><i class="fas fa-edit"></i> Изменить</button></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>
    
    <!-- Модальное окно -->
    <div id="modalOverlay" class="modal-overlay">
        <div class="modal-container">
            <h3><i class="fas fa-edit"></i> Изменить статус заявки</h3>
            <input type="hidden" id="editRequestId">
            <div class="form-group">
                <label>Статус</label>
                <select id="editStatus" style="width:100%;padding:12px;border-radius:12px;border:2px solid #e2e8f0;">
                    <option value="new">🟠 Новый</option>
                    <option value="processing">🟣 В обработке</option>
                    <option value="completed">🟢 Завершён</option>
                    <option value="rejected">🔴 Отклонён</option>
                </select>
            </div>
            <div class="form-group">
                <label>Комментарий</label>
                <textarea id="editComment" rows="3" placeholder="Например: Возврат выполнен, баланс обнулён"></textarea>
            </div>
            <div class="modal-buttons">
                <button type="button" id="saveStatusBtn" style="background: #667eea;">Сохранить</button>
                <button type="button" id="closeModalBtn" style="background: #e2e8f0; color: #333;">Отмена</button>
            </div>
        </div>
    </div>
    
    <script>
    // Модальное окно
    const modalOverlay = document.getElementById('modalOverlay');
    const editRequestId = document.getElementById('editRequestId');
    const editStatus = document.getElementById('editStatus');
    const editComment = document.getElementById('editComment');
    
    // Открытие модального окна
    document.querySelectorAll('.editBtn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const status = this.dataset.status;
            const comment = this.dataset.comment;
            
            editRequestId.value = id;
            editStatus.value = status;
            editComment.value = comment || '';
            modalOverlay.classList.add('active');
        });
    });
    
    // Закрытие модального окна
    function closeModal() {
        modalOverlay.classList.remove('active');
    }
    
    document.getElementById('closeModalBtn').addEventListener('click', closeModal);
    
    // Закрытие по клику вне
    modalOverlay.addEventListener('click', function(e) {
        if (e.target === modalOverlay) closeModal();
    });
    
    // Сохранение статуса
    document.getElementById('saveStatusBtn').addEventListener('click', async function() {
        const id = editRequestId.value;
        const status = editStatus.value;
        const comment = editComment.value;
        
        const btn = this;
        btn.textContent = 'Сохранение...';
        btn.disabled = true;
        
        try {
            const formData = new URLSearchParams();
            formData.append('action', 'update_status');
            formData.append('request_id', id);
            formData.append('status', status);
            formData.append('admin_comment', comment);
            
            const response = await fetch('refunds.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Обновляем строку в таблице
                const row = document.getElementById('row-' + id);
                if (row) {
                    const statusCell = row.querySelector('td:nth-child(7)');
                    const statusText = status === 'new' ? '🟠 Новый' : (status === 'processing' ? '🟣 В обработке' : (status === 'completed' ? '🟢 Завершён' : '🔴 Отклонён'));
                    statusCell.innerHTML = statusText;
                    statusCell.className = 'status-' + status;
                }
                closeModal();
                // Обновляем статистику
                location.reload();
            } else {
                alert('Ошибка: ' + data.message);
            }
        } catch (error) {
            alert('Ошибка при сохранении');
        } finally {
            btn.textContent = 'Сохранить';
            btn.disabled = false;
        }
    });
    
    // Выделение всех чекбоксов
    document.getElementById('selectAll')?.addEventListener('change', function(e) {
        document.querySelectorAll('.rowCheckbox').forEach(cb => cb.checked = e.target.checked);
        updateSelectedCount();
    });
    
    document.querySelectorAll('.rowCheckbox').forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });
    
    function updateSelectedCount() {
        const count = document.querySelectorAll('.rowCheckbox:checked').length;
        document.getElementById('selectedCount').textContent = count;
    }
    </script>
</body>
</html>
