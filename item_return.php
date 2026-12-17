<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT user_id FROM items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if (!$item) {
    flash('error', 'Không tìm thấy tin đăng.');
    redirect_to('index.php');
}
if ($me['role'] !== 'admin' && (int)$item['user_id'] !== (int)$me['id']) {
    http_response_code(403);
    exit('403 — Bạn không có quyền cập nhật tin này.');
}

$stmt = $pdo->prepare("UPDATE items SET status = 'returned' WHERE id = ?");
$stmt->execute([$id]);
flash('success', "Đã đánh dấu tin #$id là đã trả.");
redirect_to("item_detail.php?id=$id");