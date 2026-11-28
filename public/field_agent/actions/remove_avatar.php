<?php
// ============================================================
// BoardNest — Field Agent Avatar Remove Action
// public/field_agent/actions/remove_avatar.php
// ============================================================
require_once '../../../includes/session.php';
requireRole('field_agent');
require_once '../../../config/db.php';

$redirect_url = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../profile.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $redirect_url");
    exit();
}

// CSRF Validation
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Security token mismatch. Please try again.";
    header("Location: $redirect_url");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Fetch agent and current avatar
$stmt = $pdo->prepare("SELECT agent_id, avatar FROM field_agents WHERE user_id = ? LIMIT 1");
$stmt->execute(array($user_id));
$agent = $stmt->fetch();

if (!$agent) {
    $_SESSION['error'] = "Field agent record not found.";
    header("Location: $redirect_url");
    exit();
}

$agent_id = (int)$agent['agent_id'];
$current_avatar = !empty($agent['avatar']) ? trim($agent['avatar']) : '';

if ($current_avatar === '') {
    $_SESSION['error'] = "No profile photo to remove.";
    header("Location: $redirect_url");
    exit();
}

// Clear avatar in DB
$stmtUpd = $pdo->prepare("UPDATE field_agents SET avatar = NULL WHERE agent_id = ?");
$stmtUpd->execute(array($agent_id));

if ($stmtUpd->rowCount() > 0) {
    // Safely delete file from disk only if inside public/assets/uploads/avatars/
    $clean_rel = ltrim(str_replace('\\', '/', $current_avatar), '/');
    if (strpos($clean_rel, 'assets/uploads/avatars/') === 0) {
        $public_dir = realpath(dirname(dirname(__DIR__)));
        $avatars_dir = $public_dir !== false ? realpath($public_dir . '/assets/uploads/avatars') : false;
        $target_file = ($public_dir !== false) ? realpath($public_dir . '/' . $clean_rel) : false;

        if ($avatars_dir !== false && $target_file !== false
            && strpos($target_file, $avatars_dir . DIRECTORY_SEPARATOR) === 0
            && is_file($target_file)) {
            @unlink($target_file);
        }
    }

    $_SESSION['success'] = "Profile photo removed.";
} else {
    $_SESSION['error'] = "Could not remove profile photo. Please try again.";
}

header("Location: $redirect_url");
exit();
