<?php
// ============================================================
// BoardNest — Field Agent Update Password Action
// public/field_agent/actions/update_password.php
// ============================================================
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config/db.php';
requireRole('field_agent');

$referrer = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../profile.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $referrer);
    exit();
}

$csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (empty($csrf_token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    $_SESSION['error'] = 'Security validation failed (Invalid CSRF token). Please try again.';
    header('Location: ' . $referrer);
    exit();
}

$current_password = isset($_POST['current_password']) ? trim($_POST['current_password']) : '';
$new_password     = isset($_POST['new_password'])     ? trim($_POST['new_password'])     : '';
$confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    $_SESSION['error'] = 'All password fields are strictly required.';
    header('Location: ' . $referrer);
    exit();
}

if (strlen($new_password) < 8) {
    $_SESSION['error'] = 'New password must be at least 8 characters long.';
    header('Location: ' . $referrer);
    exit();
}

if ($new_password !== $confirm_password) {
    $_SESSION['error'] = 'The new passwords do not match. Please re-enter.';
    header('Location: ' . $referrer);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $stmt->execute(array($_SESSION['user_id']));
    $user = $stmt->fetch();

    if (!$user || !password_verify($current_password, $user['password_hash'])) {
        $_SESSION['error'] = 'Your current password is incorrect.';
        header('Location: ' . $referrer);
        exit();
    }

    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $stmtUpd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    $stmtUpd->execute(array($new_hash, $_SESSION['user_id']));

    $_SESSION['success'] = 'Password updated successfully! Your account security is up-to-date.';
    header('Location: ' . $referrer);
    exit();

} catch (Exception $e) {
    $_SESSION['error'] = 'An unexpected error occurred while updating password. Please try again.';
    header('Location: ' . $referrer);
    exit();
}
