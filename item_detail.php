<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);                    // khách cũng xem được

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare(
        'SELECT i.*, u.username, u.full_name, u.email
         FROM items i JOIN users u ON u.id = i.user_id WHERE i.id = ?'
    );
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if (!$item) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy';
    require __DIR__ . '/partials/header.php';
    echo '<section class="panel center"><h1>404</h1><p>Tin đăng không tồn tại.</p>'
       . '<a class="btn" href="index.php">Về danh sách</a></section>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

// Chủ tin hoặc admin mới được quản lý
$canManage = $me && ($me['role'] === 'admin' || (int)$me['id'] === (int)$item['user_id']);
$isOpen = $item['status'] === 'open';

$pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<p><a href="index.php">← Danh sách tin</a></p>

<div class="detail-layout">
  <div class="detail-image">
    <?php if ($item['photo']): ?>
      <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
    <?php else: ?>
      <div class="noimg">Chưa có ảnh</div>
    <?php endif; ?>
  </div>

  <section class="detail-info">
    <div class="category"><?= e($item['category']) ?></div>
    <h1><?= e($item['title']) ?></h1>
    <span class="status <?= $isOpen ? '' : 'status-returned' ?>"><?= $isOpen ? 'Đang chờ chủ' : 'Đã trả' ?></span>

    <div class="detail-meta">
      <span class="muted">Nơi nhặt được</span><span><?= e($item['location']) ?></span>
      <span class="muted">Ngày nhặt được</span><span><?= date('d/m/Y', strtotime($item['found_date'])) ?></span>
      <span class="muted">Người đăng</span><span><?= e($item['full_name']) ?> (@<?= e($item['username']) ?>)</span>
      <?php if ($me): ?>
        <span class="muted">Liên hệ</span><span><?= e($item['email']) ?></span>
      <?php endif; ?>
    </div>

    <div class="detail-description"><?= nl2br(e($item['description'])) ?></div>

    <?php if (!$me): ?>
      <div class="login-notice">Đăng nhập để xem thông tin liên hệ.</div>
    <?php endif; ?>

    <?php if ($canManage): ?>
      <div style="display:flex; gap:8px; margin-top:14px">
        <a class="btn ghost sm" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>
        <?php if ($isOpen): ?>
          <form class="inline" method="post" action="item_return.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
            <button class="btn sm">✓ Đánh dấu đã trả</button>
          </form>
        <?php endif; ?>
        <form class="inline" method="post" action="item_delete.php" onsubmit="return confirm('Xoá tin này?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn danger sm">Xoá</button>
        </form>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>