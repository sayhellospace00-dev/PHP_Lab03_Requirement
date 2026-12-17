<?php
declare(strict_types=1);

// login_user và logout_user nằm ở lần commit cho login, session, logout
function login_user(array $user): void
{
    session_regenerate_id(true);              // mã session mới: chống session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];        // đồng bộ khi admin vừa đổi quyền
    return $cache = $user;
}
/** Canh cửa 1: chưa đăng nhập -> về login.php (302/303). */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}
 
/** Canh cửa 2: đã đăng nhập nhưng sai vai trò -> 403 Forbidden. */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        http_response_code(403);
        $pageTitle = '403 Forbidden';
        require __DIR__ . '/../partials/header.php';
        echo '<section class="panel center"><h1>403 — Forbidden</h1>'
           . '<p>Bạn đã đăng nhập nhưng không có quyền truy cập trang này.</p>'
           . '<p><a class="btn" href="index.php">Về trang sản phẩm</a></p></section>';
        require __DIR__ . '/../partials/footer.php';
        exit;
    }
    return $user;
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}
