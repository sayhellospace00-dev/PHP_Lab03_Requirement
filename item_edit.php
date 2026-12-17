<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// 1) Tìm tin theo id (GET khi mở form, POST khi lưu đều mang id trên URL)
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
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

// 2) Chỉ người đăng tin hoặc admin được sửa
if ($me['role'] !== 'admin' && (int)$item['user_id'] !== (int)$me['id']) {
    http_response_code(403);
    $pageTitle = 'Không có quyền';
    require __DIR__ . '/partials/header.php';
    echo '<section class="panel center"><h1>403</h1>'
       . '<p>Bạn chỉ được sửa hoặc xoá tin đăng của chính mình.</p>'
       . '<a class="btn" href="index.php">Về danh sách</a></section>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

$data = [
    'title'       => $item['title'],
    'description' => $item['description'],
    'category'    => $item['category'],
    'location'    => $item['location'],
    'found_date'  => $item['found_date'],
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    $image = $item['photo'];
    $newImage = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['image'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['image'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $newImage = $up['name'];         // có ảnh mới -> thay ảnh cũ
            $image = $newImage;
        }
        if (empty($errors['image']) && empty($image)) {
            $errors['image'] = 'Vui lòng chọn ảnh món đồ.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE items SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ? WHERE id = ?'
            );
            $stmt->execute([
                $data['title'],
                $data['description'],
                $data['category'],
                $data['location'],
                $data['found_date'],
                $image,
                $item['id'],
            ]);
            if ($image !== $item['photo'] && !empty($item['photo'])) {
                delete_upload('items', $item['photo']);   // dọn ảnh cũ sau khi DB đã cập nhật
            }
            flash('success', "Đã cập nhật tin #{$item['id']}.");
            redirect_to('index.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($newImage !== null) {
                delete_upload('items', $newImage);
            }
            $errors['form'] = 'Không cập nhật được tin. Vui lòng thử lại.';
        }
    }
}

$pageTitle = 'Sửa tin đăng';
$submitLabel = 'Cập nhật';
$currentImage = $item['photo'];
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Sửa tin #<?= (int)$item['id'] ?></h1></section>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error"><?= e($errors['form']) ?></div>
<?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>