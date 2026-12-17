<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);


// Từ dòng 7 đến 111 là Tìm kiếm, sắp xếp, phân trang và chặn SQL Injection
// 1) Đọc tham số GET
$q    = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$status = (string)($_GET['status'] ?? 'open');
$page = max(1, (int)($_GET['page'] ?? 1));

if (!in_array($status, ['open', 'returned', 'all'], true)) {
    $status = 'open';
}

$categories = $pdo->query("
    SELECT DISTINCT category
    FROM items
    ORDER BY category ASC
")->fetchAll(PDO::FETCH_COLUMN);

if ($category !== '' && !in_array($category, $categories, true)) {
    $category = '';
}

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(i.title LIKE :q1 OR i.location LIKE :q2)';
    $params['q1'] = "%{$q}%";
    $params['q2'] = "%{$q}%";
}

if ($category !== '') {
    $where[] = 'i.category = :category';
    $params['category'] = $category;
}

if ($status !== 'all') {
    $where[] = 'i.status = :status';
    $params['status'] = $status;
}

$whereSQL = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// 2. Đếm tổng số tin sau khi áp dụng bộ lọc
$countSQL = "
    SELECT COUNT(*)
    FROM items i
    JOIN users u ON i.user_id = u.id
    $whereSQL
";

$stmt = $pdo->prepare($countSQL);
$stmt->execute($params);

$totalItems = (int)$stmt->fetchColumn();

// 3. Tính số trang
$perPage = (int)$config['per_page'];
$perPage = max(1, $perPage);

$pages = max(1, (int)ceil($totalItems / $perPage));

$page = min($page, $pages);

$offset = ($page - 1) * $perPage;

// 4. Lấy tin đăng của trang hiện tại
$sql = "
    SELECT
        i.id,
        i.title,
        i.description,
        i.category,
        i.location,
        i.found_date,
        i.status,
        i.photo,
        i.created_at,
        u.username,
        u.full_name
    FROM items i
    JOIN users u ON i.user_id = u.id
    $whereSQL
    ORDER BY i.id ASC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

// Gắn tham số tìm kiếm
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v);
}

// LIMIT và OFFSET phải là số nguyên
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$items = $stmt->fetchAll();

$pageTitle = 'Tin đăng';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <h1>Đồ thất lạc trong campus</h1>
        <p class="muted small"><?= $totalItems ?> tin đăng</p>
    </div>
</div>
<form method="get" class="toolbar">
    <input
        type="text"
        name="q"
        placeholder="Tìm theo tên món đồ hoặc nơi nhặt..."
        value="<?= e($q) ?>"
    >
    <select name="category">
        <option value="">Tất cả danh mục</option>
        <?php foreach ($categories as $name): ?>
            <option
                value="<?= e($name) ?>"
                <?= $category === $name ? 'selected' : '' ?>
            >
                <?= e($name) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status">
        <option value="open"
            <?= $status === 'open' ? 'selected' : '' ?>>
            Đang chờ chủ
        </option>
        <option value="returned"
            <?= $status === 'returned' ? 'selected' : '' ?>>
            Đã trả
        </option>
        <option value="all"
            <?= $status === 'all' ? 'selected' : '' ?>>
            Tất cả trạng thái
        </option>
    </select>
    <button type="submit" class="btn">
        Lọc
    </button>
</form>
<?php if (!$items): ?>
    <div class="panel empty">
        <h3>Không tìm thấy tin đăng</h3>
        <p>Thử thay đổi từ khóa hoặc bộ lọc.</p>
        <a href="index.php" class="btn">Xem tất cả tin</a>
    </div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($items as $item): ?>
            <article class="card">
                <!-- Ảnh -->
                <a
                    href="item_detail.php?id=<?= (int)$item['id'] ?>"
                    class="thumb"
                >
                

                </a>
                <!-- Nội dung -->
                <div class="card-body">
                    <div class="category">
                        <?= e($item['category']) ?>
                    </div>
                    <h3>
                        <a href="item_detail.php?id=<?= (int)$item['id'] ?>">
                            <?= e($item['title']) ?>
                        </a>
                    </h3>
                    <p class="muted">
                        📍 <?= e($item['location']) ?>
                        ·
                        <?= date('d/m/Y', strtotime($item['found_date'])) ?>
                    </p>
                    <p class="muted">
                        <?php if ($item['status'] === 'open'): ?>
                            <span class="status">
                                Đang chờ chủ
                            </span>
                        <?php else: ?>
                            <span class="status status-returned">
                                Đã trả
                            </span>
                        <?php endif; ?>
                        · Đăng bởi <?= e($item['username']) ?>
                    </p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
    <?php $link = fn($p) => 'index.php?' . http_build_query(
        ['q' => $q, 'category' => $category, 'status' => $status, 'page' => $p]); ?>
        <nav class="pager">
            <?php if ($page > 1): ?>
                <a href="<?= e($link($page - 1)) ?>">‹ Trước</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($link($i)) ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?>
                <a href="<?= e($link($page + 1)) ?>">Sau ›</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>