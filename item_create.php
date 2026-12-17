<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);  // admin và user đều được đăng tin
 
$data = [
    'title'       => '',
    'description' => '',
    'category'    => '',
    'location'    => '',
    'found_date'  => date('Y-m-d'),
];
$errors = [];
 
if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];
 

 
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO items (user_id, title, description, category, location, found_date, photo) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $me['id'],
                $data['title'],
                $data['description'],
                $data['category'],
                $data['location'],
                $data['found_date'],
                $image,
            ]);
            $newId = (int)$pdo->lastInsertId();
            flash('success', "Đã đăng tin #$newId: {$data['title']}.");
            redirect_to('index.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($image !== null) {
                delete_upload('items', $image);
            }
            $errors['form'] = 'Không đăng được tin. Vui lòng thử lại.';
        }
    }
}
 
$pageTitle = 'Đăng tin tìm đồ';
$submitLabel = 'Đăng tin';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Đăng tin nhặt được đồ</h1></section>
<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error">
        <?= e($errors['form']) ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
