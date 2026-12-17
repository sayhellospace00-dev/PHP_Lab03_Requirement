<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// Chỉ lấy tin của người đang đăng nhập, tin mới nhất lên đầu
$stmt = $pdo->prepare('SELECT * FROM items WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$me['id']]);
$items = $stmt->fetchAll();

$total = count($items);
$open = count(array_filter($items, fn($i) => $i['status'] === 'open'));

$pageTitle = 'Tin của tôi';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
  <div>
    <h1>Tin của tôi</h1>
    <p class="muted small"><?= $total ?> tin · <?= $open ?> đang chờ chủ · <?= $total - $open ?> đã trả lại</p>
  </div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</div>

<?php if (!$items): ?>
  <div class="panel center">
    <p>Bạn chưa đăng tin nào.</p>
  </div>
<?php endif; ?>

<div class="grid">
  <?php foreach ($items as $item): ?>
    <?php $url = 'item_detail.php?id=' . (int)$item['id']; ?>
    <article class="card">
      <a href="<?= $url ?>" class="thumb">
        <?php if ($item['photo']): ?>
          <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
        <?php else: ?>
          <span class="noimg">Chưa có ảnh</span>
        <?php endif; ?>
      </a>
      <div class="card-body">
        <div class="category"><?= e($item['category']) ?></div>
        <h3><a href="<?= $url ?>"><?= e($item['title']) ?></a></h3>
        <p class="muted">📍 <?= e($item['location']) ?> · <?= date('d/m/Y', strtotime($item['found_date'])) ?></p>
        <p class="muted">
          <?php if ($item['status'] === 'open'): ?>
            <span class="status">Đang chờ chủ</span>
          <?php else: ?>
            <span class="status status-returned">Đã trả</span>
          <?php endif; ?>
          · đăng bởi <?= e($me['username']) ?>
        </p>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>