<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);

$statuses = ['open' => 'Đang chờ chủ', 'returned' => 'Đã trả', 'all' => 'Tất cả trạng thái'];
$categories = $pdo->query('SELECT DISTINCT category FROM items ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

// 1) Đọc và kiểm tra tham số GET
$q        = trim((string)($_GET['q'] ?? ''));
$category = (string)($_GET['category'] ?? '');
$status   = (string)($_GET['status'] ?? 'open');
if (!in_array($category, $categories, true)) $category = '';
if (!isset($statuses[$status])) $status = 'open';

// 2) Điều kiện lọc (dùng tham số để chặn SQL Injection)
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(i.title LIKE ? OR i.location LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
if ($category !== '') {
    $where[] = 'i.category = ?';
    $params[] = $category;
}
if ($status !== 'all') {
    $where[] = 'i.status = ?';
    $params[] = $status;
}
$whereSQL = implode(' AND ', $where);

// 3) Phân trang
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items i WHERE $whereSQL");
$stmt->execute($params);
$total   = (int)$stmt->fetchColumn();
$perPage = max(1, (int)$config['per_page']);
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$offset  = ($page - 1) * $perPage;

// 4) Lấy tin của trang hiện tại ($perPage, $offset là số nguyên nên ghép thẳng được)
$stmt = $pdo->prepare(
    "SELECT i.*, u.username FROM items i JOIN users u ON u.id = i.user_id
     WHERE $whereSQL ORDER BY i.id ASC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$items = $stmt->fetchAll();

$link = fn($p) => 'index.php?' . http_build_query([
    'q'        => $q,
    'category' => $category,
    'status'   => $status,
    'page'     => $p,
]);

$pageTitle = 'Tin đăng';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
  <div>
    <h1>Đồ thất lạc trong campus</h1>
    <p class="muted small"><?= $total ?> tin đăng</p>
  </div>
</div>

<form method="get" class="toolbar">
  <input type="text" name="q" placeholder="Tìm theo tên món đồ hoặc nơi nhặt..." value="<?= e($q) ?>">
  <select name="category">
    <option value="">Tất cả danh mục</option>
    <?php foreach ($categories as $name): ?>
      <option value="<?= e($name) ?>" <?= $category === $name ? 'selected' : '' ?>><?= e($name) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <?php foreach ($statuses as $value => $label): ?>
      <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Lọc</button>
</form>

<?php if (!$items): ?>
  <div class="panel">
    <h3>Không tìm thấy tin đăng</h3>
    <p>Thử thay đổi từ khóa hoặc bộ lọc.</p>
    <a href="index.php" class="btn">Xem tất cả tin</a>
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
          <span class="status <?= $item['status'] === 'open' ? '' : 'status-returned' ?>">
            <?= $item['status'] === 'open' ? $statuses['open'] : $statuses['returned'] ?>
          </span>
          · Đăng bởi <?= e($item['username']) ?>
        </p>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
  <nav class="pager">
    <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>">‹ Trước</a><?php endif; ?>
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($link($i)) ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>">Sau ›</a><?php endif; ?>
  </nav>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>