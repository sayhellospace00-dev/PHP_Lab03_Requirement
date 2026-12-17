<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

if (!is_post()) {                            // không đổi dữ liệu bằng link GET
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT user_id, status FROM items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if (!$item) {
    flash('error', 'Không tìm thấy tin đăng.');
    redirect_to('index.php');
}

// Chỉ người đăng tin hoặc admin được đổi trạng thái
if ($me['role'] !== 'admin' && (int)$item['user_id'] !== (int)$me['id']) {
    http_response_code(403);
    $pageTitle = 'Không có quyền';
    require __DIR__ . '/partials/header.php';
    echo '<section class="panel center"><h1>403</h1>'
       . '<p>Bạn chỉ được cập nhật tin đăng của chính mình.</p>'
       . '<a class="btn" href="index.php">Về danh sách</a></section>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

$newStatus = $item['status'] === 'open' ? 'returned' : 'open';
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$newStatus, $id]);

flash('success', $newStatus === 'returned'
    ? "Đã đánh dấu tin #$id là đã trả."
    : "Đã mở lại tin #$id (đang chờ chủ).");
redirect_to("item_detail.php?id=$id");