<?php
// ============================================================
// BoardNest — Field Agent Avatar Upload Action
// public/field_agent/actions/update_avatar.php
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

// Fetch agent
$stmt = $pdo->prepare("SELECT agent_id, avatar FROM field_agents WHERE user_id = ? LIMIT 1");
$stmt->execute(array($user_id));
$agent = $stmt->fetch();

if (!$agent) {
    $_SESSION['error'] = "Field agent record not found.";
    header("Location: $redirect_url");
    exit();
}

$agent_id = (int)$agent['agent_id'];
$old_avatar = !empty($agent['avatar']) ? trim($agent['avatar']) : '';

// Check file
if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = "Please select an image file to upload.";
    header("Location: $redirect_url");
    exit();
}

$file = $_FILES['avatar'];

// Check file size (max 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    $_SESSION['error'] = "Photo file size exceeds the 5MB limit.";
    header("Location: $redirect_url");
    exit();
}

// Validate file type
$allowed_exts = array('jpg', 'jpeg', 'png', 'webp');
$file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($file_ext, $allowed_exts)) {
    $_SESSION['error'] = "Invalid image format. Allowed formats: JPG, PNG, WEBP.";
    header("Location: $redirect_url");
    exit();
}

$image_info = @getimagesize($file['tmp_name']);
if (!$image_info) {
    $_SESSION['error'] = "Uploaded file is not a valid image.";
    header("Location: $redirect_url");
    exit();
}

$upload_dir = dirname(dirname(__DIR__)) . '/assets/uploads/avatars/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$filename = 'agent_' . $agent_id . '_' . time() . '.' . $file_ext;
$target_path = $upload_dir . $filename;
$relative_db_path = 'assets/uploads/avatars/' . $filename;

if (move_uploaded_file($file['tmp_name'], $target_path)) {
    // Auto-ensure avatar column exists in field_agents table
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM field_agents LIKE 'avatar'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE field_agents ADD COLUMN avatar VARCHAR(255) NULL AFTER assigned_city");
        }
    } catch (PDOException $eCol) {
        // Fall through if column already exists or restricted
    }

    // Update DB
    $stmtUpd = $pdo->prepare("UPDATE field_agents SET avatar = ? WHERE agent_id = ?");
    $stmtUpd->execute(array($relative_db_path, $agent_id));

    // Delete previous avatar file from disk if it was inside assets/uploads/avatars/
    if ($old_avatar !== '') {
        $old_clean = ltrim(str_replace('\\', '/', $old_avatar), '/');
        if ($old_clean !== $relative_db_path && strpos($old_clean, 'assets/uploads/avatars/') === 0) {
            $public_dir = realpath(dirname(dirname(__DIR__)));
            $avatars_dir = $public_dir !== false ? realpath($public_dir . '/assets/uploads/avatars') : false;
            $old_file = ($public_dir !== false) ? realpath($public_dir . '/' . $old_clean) : false;

            if ($avatars_dir !== false && $old_file !== false
                && strpos($old_file, $avatars_dir . DIRECTORY_SEPARATOR) === 0
                && is_file($old_file)) {
                @unlink($old_file);
            }
        }
    }

    $_SESSION['success'] = "Profile photo updated successfully!";
} else {
    $_SESSION['error'] = "Failed to save uploaded photo. Please check folder permissions.";
}

header("Location: $redirect_url");
exit();
