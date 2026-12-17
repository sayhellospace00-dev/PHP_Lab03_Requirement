<?php
$categories = [
    'ĐỒ ĐIỆN TỬ',
    'QUẦN ÁO/BALO',
    'GIẤY TỜ/THẺ',
    'VÍ/TIỀN',
    'KHÁC',
];
?>
<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <label>Tiêu đề
    <input type="text" name="title" value="<?= e($data['title']) ?>" maxlength="120" required>
  </label>
  <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>

  <div class="row2">
    <div>
      <label>Danh mục
        <select name="category" required>
          <option value="">— Chọn —</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= e($category) ?>" <?= $data['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (isset($errors['category'])): ?><p class="err"><?= e($errors['category']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Ngày nhặt được
        <input type="date" name="found_date" value="<?= e($data['found_date']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
      </label>
      <?php if (isset($errors['found_date'])): ?><p class="err"><?= e($errors['found_date']) ?></p><?php endif; ?>
    </div>
  </div>

  <label>Nơi nhặt được
    <input type="text" name="location" value="<?= e($data['location']) ?>" maxlength="100" placeholder="VD: Thư viện tầng 2" required>
  </label>
  <?php if (isset($errors['location'])): ?><p class="err"><?= e($errors['location']) ?></p><?php endif; ?>

  <label>Mô tả (đặc điểm nhận dạng, cách liên hệ nhận lại)
    <textarea name="description" rows="5" maxlength="1000" required><?= e($data['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>

  <label>Ảnh món đồ<?= empty($currentImage) ? ' (bắt buộc)' : '' ?> — JPG/PNG/WEBP, tối đa 2 MB
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
  </label>
  <?php if (isset($errors['image'])): ?><p class="err"><?= e($errors['image']) ?></p><?php endif; ?>

  <?php if (!empty($currentImage)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('products', $currentImage)) ?>" alt="Ảnh hiện tại">
      <label class="check"><input type="checkbox" name="remove_image" value="1"> Xoá ảnh hiện tại</label>
    </div>
  <?php endif; ?>

  <div class="actions">
    <button class="btn" type="submit"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="index.php">Huỷ</a>
  </div>
</form>