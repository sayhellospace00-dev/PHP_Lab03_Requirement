<?php
declare(strict_types=1);
 
/** Escape mọi thứ trước khi in ra HTML (chống XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Chuyển hướng 303 rồi dừng hẳn (Post/Redirect/Get). */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- CSRF ---------- */
 
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
 
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
 
/** Gọi ở đầu mọi nhánh POST. Sai token -> 403 và dừng. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

/* ---------- Flash message (hiện 1 lần sau redirect) ---------- */
 
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
 
function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- Validation tin đăng (dùng chung cho create & edit) ---------- */
 
function validate_item(array $input): array
{
    $errors = [];
    $title       = trim((string)($input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $category    = trim((string)($input['category'] ?? ''));
    $location    = trim((string)($input['location'] ?? ''));
    $foundDate   = trim((string)($input['found_date'] ?? ''));
    
    $allowedCategories = [
        'ĐỒ ĐIỆN TỬ',
        'QUẦN ÁO/BALO',
        'GIẤY TỜ/THẺ',
        'VÍ/TIỀN',
        'KHÁC'
    ];
    // Tiêu đề
    if ($title === '') {
        $errors['title'] = 'Tiêu đề là bắt buộc.';
    } elseif (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
        $errors['title'] = 'Tiêu đề phải từ 2 đến 120 ký tự.';
    }

    // Mô tả
    if ($description === '') {
        $errors['description'] = 'Mô tả là bắt buộc.';
    } elseif (mb_strlen($description) > 1000) {
        $errors['description'] = 'Mô tả không được vượt quá 1000 ký tự.';
    }

    // Danh mục
    if (!in_array($category, $allowedCategories, true)) {
        $errors['category'] = 'Danh mục không hợp lệ.';
    }

    // Địa điểm
    if ($location === '') {
        $errors['location'] = 'Địa điểm tìm thấy là bắt buộc.';
    } elseif (mb_strlen($location) > 100) {
        $errors['location'] = 'Địa điểm không được vượt quá 100 ký tự.';
    }

    // Ngày tìm thấy
    $date = DateTime::createFromFormat('!Y-m-d', $foundDate);
    $validDate = $date && $date->format('Y-m-d') === $foundDate;

    if (!$validDate) {
        $errors['found_date'] = 'Ngày tìm thấy không hợp lệ.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'title'       => $title,
            'description' => $description,
            'category'    => $category,
            'location'    => $location,
            'found_date'  => $foundDate,
        ],
    ];
}
