<?php
// ============================================================
// BoardNest — Field Agent Dashboard (Orchestrator)
// public/field_agent/dashboard.php
// ============================================================
require_once __DIR__ . '/../../includes/session.php';
requireRole('field_agent');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/partials/icons.php';

// Fetch agent with senior student details
$stmt = $pdo->prepare("
    SELECT f.*, u.full_name, u.email, u.status AS user_status, u.created_at AS user_created_at,
           s.student_id, s.university, s.academic_year, s.registered_date, s.is_senior_student, s.verf_tier
    FROM field_agents f
    INNER JOIN users u ON f.user_id = u.user_id 
    LEFT JOIN students s ON (s.user_id = u.user_id OR (s.nic_number = f.nic_number AND f.nic_number IS NOT NULL AND f.nic_number != ''))
    WHERE f.user_id = ?
      AND f.is_active = 1
      AND u.status = 'active'
    LIMIT 1
");
$stmt->execute(array($_SESSION['user_id']));
$agent = $stmt->fetch();
if (!$agent) {
    die("Field agent account not found.");
}

$agent_profile = $agent;
$agent_id = (int)$agent['agent_id'];
$city     = $agent['assigned_city'];
$agent_status = 'active';

// Senior Student status check
$is_senior = (!empty($agent['recruit_mode']) && $agent['recruit_mode'] === 'senior_student')
    || (!empty($agent['is_senior_student']) && (int)$agent['is_senior_student'] === 1)
    || (!empty($agent['university']) && !empty($agent['academic_year']));

$allowed_tabs = array('overview', 'pending', 'claimed', 'complaints', 'history');
$active_tab   = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
if (!in_array($active_tab, $allowed_tabs, true)) {
    $active_tab = 'pending';
}
$success_msg = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error_msg   = isset($_SESSION['error'])   ? $_SESSION['error']   : '';
unset($_SESSION['success'], $_SESSION['error']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Check if properties table has title column in current database schema
$has_title_col = true;
try {
    $testTitle = $pdo->query("SELECT title FROM properties LIMIT 0");
} catch (PDOException $e) {
    $has_title_col = false;
}
$title_field = $has_title_col ? "p.title," : "NULL AS title,";

// Pending tasks (unclaimed in city)
// Resilient check: check if 'cities' table exists in the active database.
// If it exists, match both legacy p.city and cities table; otherwise fall back cleanly to p.city.
$has_cities_tbl = false;
$city_name_col = 'name';
try {
    $testCities = $pdo->query("SHOW TABLES LIKE 'cities'")->fetch();
    if ($testCities) {
        $has_cities_tbl = true;
        // Check whether the column is 'name' (EER standard) or 'city_name'
        $colCheck = $pdo->query("SHOW COLUMNS FROM cities LIKE 'name'")->fetch();
        if (!$colCheck) {
            $colCheckAlt = $pdo->query("SHOW COLUMNS FROM cities LIKE 'city_name'")->fetch();
            if ($colCheckAlt) {
                $city_name_col = 'city_name';
            }
        }
    }
} catch (PDOException $e) {
    $has_cities_tbl = false;
}

if ($has_cities_tbl) {
    $stmtPending = $pdo->prepare("
        SELECT t.*, {$title_field} p.address, p.structural_type,
               COALESCE(NULLIF(p.city, ''), ci_city.{$city_name_col}, p.city) AS city
        FROM agent_tasks t
        INNER JOIN properties p ON t.property_id = p.property_id
        LEFT JOIN  cities ci_city ON ci_city.city_id = p.city_id
        WHERE t.agent_id IS NULL
          AND t.status = 'pending'
          AND t.task_type = 'verification'
          AND (
              p.city = ?
              OR ci_city.{$city_name_col} = ?
          )
    ");
    $stmtPending->execute(array($city, $city));
    $pending_tasks = $stmtPending->fetchAll();
} else {
    $stmtPending = $pdo->prepare("
        SELECT t.*, {$title_field} p.address, p.structural_type, p.city
        FROM agent_tasks t
        INNER JOIN properties p ON t.property_id = p.property_id
        WHERE t.agent_id IS NULL
          AND t.status = 'pending'
          AND t.task_type = 'verification'
          AND p.city = ?
    ");
    $stmtPending->execute(array($city));
    $pending_tasks = $stmtPending->fetchAll();
}

// Claimed tasks (in progress)
$stmtClaimed = $pdo->prepare("
    SELECT t.*, {$title_field} p.address, p.structural_type, p.city
    FROM agent_tasks t
    INNER JOIN properties p ON t.property_id = p.property_id
    WHERE t.agent_id = ? AND t.status = 'in_progress' AND t.task_type = 'verification'
");
$stmtClaimed->execute(array($agent_id));
$claimed_tasks = $stmtClaimed->fetchAll();

// Completed tasks
$stmtCompleted = $pdo->prepare("
    SELECT t.*, {$title_field} p.address, p.structural_type, p.city, r.submitted_at
    FROM agent_tasks t
    INNER JOIN properties p ON t.property_id = p.property_id
    LEFT JOIN  verification_reports r ON t.task_id = r.task_id
    WHERE t.agent_id = ? AND t.status = 'completed' AND t.task_type = 'verification'
");
$stmtCompleted->execute(array($agent_id));
$completed_tasks = $stmtCompleted->fetchAll();

// Assigned complaints
$stmtComplaints = $pdo->prepare("
    SELECT c.*, p.address, p.structural_type, u.full_name AS student_name
    FROM complaints c
    INNER JOIN listings l ON c.listing_id = l.listing_id
    INNER JOIN properties p ON l.property_id = p.property_id
    INNER JOIN complaint_investigations ci ON c.complaint_id = ci.complaint_id
    INNER JOIN users      u ON c.complainant_user_id = u.user_id
    WHERE ci.field_agent_user_id = ? AND c.status IN ('assigned','under_investigation')
");
$stmtComplaints->execute(array($_SESSION['user_id']));
$complaints_tasks = $stmtComplaints->fetchAll();

// Completed complaints (History)
$stmtCompletedComplaints = $pdo->prepare("
    SELECT c.*, p.address, p.structural_type, u.full_name AS student_name, ci.findings
    FROM complaints c
    INNER JOIN listings l ON c.listing_id = l.listing_id
    INNER JOIN properties p ON l.property_id = p.property_id
    INNER JOIN complaint_investigations ci ON c.complaint_id = ci.complaint_id
    INNER JOIN users      u ON c.complainant_user_id = u.user_id
    WHERE ci.field_agent_user_id = ? AND c.status IN ('resolved', 'upheld', 'dismissed', 'escalated')
    ORDER BY c.complaint_id DESC
");
$stmtCompletedComplaints->execute(array($_SESSION['user_id']));
$completed_complaints = $stmtCompletedComplaints->fetchAll();

$count_pending   = count($pending_tasks);
$count_claimed   = count($claimed_tasks);
$count_completed = count($completed_tasks);
$count_complaints = count($complaints_tasks);
$count_history = $count_completed + count($completed_complaints);

define('PARTIALS', __DIR__ . '/partials/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>BoardNest — Field Agent Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/field_agent.css?v=<?php echo time(); ?>">

</head>
<body class="fa-dashboard-body">

    <!-- Navbar -->
    <header class="navbar-custom">
        <a href="../../index.html" class="navbar-brand-custom">BoardNest</a>
        <div class="navbar-user-pill">
            <button type="button" onclick="openAgentGuide()" class="fa-nav-btn" title="Inspection Guide" aria-label="Inspection Guide">
                <?php echo fa_icon('book', '', 14); ?>
                <span class="fa-nav-btn-text">Inspection Guide</span>
            </button>
            <button type="button" class="fa-nav-profile-chip" onclick="openAgentProfile()" title="Agent Profile" aria-label="Agent Profile">
                <?php 
                $nav_avatar = function_exists('fa_avatar_url') 
                    ? fa_avatar_url(!empty($agent['avatar']) ? $agent['avatar'] : null) 
                    : '../assets/uploads/avatars/agent_1.jpg';
                ?>
                <?php if (!empty($nav_avatar)): ?>
                    <img src="<?php echo htmlspecialchars($nav_avatar); ?>?v=<?php echo time(); ?>" alt="Avatar" class="user-avatar-circle user-avatar-circle-cover">
                <?php else: ?>
                    <span class="user-avatar-circle"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></span>
                <?php endif; ?>
                <span class="fa-nav-username"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            </button>
            <span class="fa-nav-role"><?php echo htmlspecialchars($city); ?> Agent</span>
            <a href="../../logout.php" class="fa-nav-logout" title="Logout" aria-label="Logout">
                <?php echo fa_icon('logout', '', 14, '#C0392B'); ?>
                <span class="fa-nav-logout-text">Logout</span>
            </a>
        </div>
    </header>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid-layout">
        <?php require PARTIALS . '_dashboard_sidebar.php'; ?>
        <?php require PARTIALS . '_dashboard_main.php'; ?>
    </div>

    <!-- Mobile Bottom Navigation Bar -->
    <?php require PARTIALS . 'bottom_nav.php'; ?>

    <?php require __DIR__ . '/../../src/field_agent/components/agent_guide_modal.php'; ?>
    <?php require __DIR__ . '/../../src/field_agent/components/agent_profile_modal.php'; ?>

    <script src="../assets/js/field_agent.js?v=<?php echo time(); ?>"></script>
</body>
</html>
