<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);               // ẩn nút Xoá chưa đủ: file này vẫn phải tự kiểm tra
 
if (!is_post()) {                            // không xoá bằng link GET
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();
 
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('error', 'Mã tin không hợp lệ.');
    redirect_to('index.php');
}

// Lấy chủ tin và tên ảnh trước khi xoá dòng
$stmt = $pdo->prepare('SELECT user_id, photo FROM items WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash('error', "Không tìm thấy tin #$id.");
    redirect_to('index.php');
}

// Chỉ người đăng tin hoặc admin được xoá
if ($me['role'] !== 'admin' && (int)$item['user_id'] !== (int)$me['id']) {
    http_response_code(403);
    exit('403 — Bạn không có quyền xoá tin này.');
}

$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([$id]);

if ($stmt->rowCount() === 1) {
    if (!empty($item['photo'])) {
        delete_upload('products', $item['photo']);
    }
    flash('success', "Đã xoá tin #$id.");
} else {
    flash('error', "Không tìm thấy tin #$id.");
}
redirect_to('index.php');