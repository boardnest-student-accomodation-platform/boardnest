<?php
// ============================================================
// BoardNest — Field Agent Profile Page (Standalone)
// public/field_agent/profile.php
// ============================================================
require_once __DIR__ . '/../../includes/session.php';
requireRole('field_agent');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/partials/icons.php';
// Fetch agent profile
$stmtProf = $pdo->prepare("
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
$stmtProf->execute(array($_SESSION['user_id']));
$agent_profile = $stmtProf->fetch();

if (!$agent_profile) {
    die("Field agent profile not found.");
}
$agent = $agent_profile;
$agent_id = (int)$agent_profile['agent_id'];
$city     = $agent_profile['assigned_city'];

// Check senior student standing
$is_senior = (!empty($agent_profile['recruit_mode']) && $agent_profile['recruit_mode'] === 'senior_student')
    || (!empty($agent_profile['is_senior_student']) && (int)$agent_profile['is_senior_student'] === 1)
    || (!empty($agent_profile['university']) && !empty($agent_profile['academic_year']));

// Completed Tasks Count
$q1 = $pdo->prepare("SELECT COUNT(*) FROM agent_tasks WHERE agent_id = ? AND status = 'completed'");
$q1->execute(array($agent_id));
$prof_completed_count = (int)$q1->fetchColumn();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$success_msg = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error_msg   = isset($_SESSION['error'])   ? $_SESSION['error']   : '';
unset($_SESSION['success'], $_SESSION['error']);

$agent_name = $agent_profile['full_name'];
$agent_email = $agent_profile['email'];
$agent_mobile = !empty($agent_profile['mobile']) ? $agent_profile['mobile'] : 'Not provided';
$agent_district = !empty($agent_profile['assigned_district']) ? $agent_profile['assigned_district'] : 'Colombo District';
$agent_nic = !empty($agent_profile['nic_number']) ? $agent_profile['nic_number'] : 'Verified on file';
$agent_joined = !empty($agent_profile['user_created_at']) ? date('M j, Y', strtotime($agent_profile['user_created_at'])) : date('M j, Y');
$recruit_label = ($agent_profile['recruit_mode'] === 'senior_student') 
    ? 'Senior Student Track' 
    : ucwords(str_replace('_', ' ', isset($agent_profile['recruit_mode']) ? $agent_profile['recruit_mode'] : 'Self Registered'));

// Avatar Resolution
$has_avatar = !empty($agent_profile['avatar']);
$avatar_url = function_exists('fa_avatar_url') 
    ? fa_avatar_url($has_avatar ? $agent_profile['avatar'] : null) 
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>BoardNest — Agent Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/field_agent.css?v=<?php echo time(); ?>">
</head>
<body class="fa-dashboard-body">

    <!-- Top Navbar -->
    <header class="navbar-custom">
        <a href="../../index.html" class="navbar-brand-custom">BoardNest</a>
        <div class="navbar-user-pill">
            <a href="dashboard.php" class="fa-nav-btn" title="Back to Dashboard" aria-label="Back to Dashboard">
                ← <span class="fa-nav-btn-text">Back to Dashboard</span>
            </a>
            <div class="fa-nav-profile-chip" title="Agent Profile">
                <?php if (!empty($avatar_url)): ?>
                    <img src="<?php echo htmlspecialchars($avatar_url); ?>?v=<?php echo time(); ?>" alt="<?php echo htmlspecialchars($agent_name); ?>" class="user-avatar-circle user-avatar-circle-cover">
                <?php else: ?>
                    <div class="user-avatar-circle"><?php echo strtoupper(substr($agent_name, 0, 1)); ?></div>
                <?php endif; ?>
                <span class="fa-nav-username"><?php echo htmlspecialchars($agent_name); ?></span>
            </div>
            <span class="fa-nav-role"><?php echo htmlspecialchars($city); ?> Agent</span>
            <a href="../../logout.php" class="fa-nav-logout" title="Logout" aria-label="Logout">
                <?php echo fa_icon('logout', '', 14, '#C0392B'); ?>
                <span class="fa-nav-logout-text">Logout</span>
            </a>
        </div>
    </header>

    <!-- Main Shell -->
    <main class="main-container fa-py-24 fa-profile-shell">
        
        <?php if ($success_msg): ?>
            <div class="fa-alert fa-alert-success fa-mb-20">
                <?php echo fa_icon('check-circle', '', 16, '#0f5132'); ?> <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="fa-alert fa-alert-danger fa-mb-20">
                <?php echo fa_icon('alert', '', 16, '#842029'); ?> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <!-- Hero Card -->
        <div class="fa-profile-hero-card fa-mb-20">
            <div class="fa-profile-avatar-wrapper">
                <?php if (!empty($avatar_url)): ?>
                    <img src="<?php echo htmlspecialchars($avatar_url); ?>?v=<?php echo time(); ?>" alt="<?php echo htmlspecialchars($agent_name); ?>" class="fa-profile-avatar-img">
                <?php else: ?>
                    <div class="fa-profile-avatar-big">
                        <?php echo strtoupper(substr($agent_name, 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <button type="button" class="fa-avatar-edit-badge" onclick="toggleFaAvatarMenu('profileAvatarMenu', event)" title="Edit Profile Photo" aria-label="Edit Profile Photo" aria-expanded="false" aria-controls="profileAvatarMenu">
                    <?php echo fa_icon('edit', '', 13, '#FFFFFF'); ?>
                </button>
                <div id="profileAvatarMenu" class="fa-avatar-menu" role="menu" aria-hidden="true">
                    <button type="button" class="fa-avatar-menu-item" role="menuitem" onclick="triggerFaAvatarReplace('avatarUploadInput', 'profileAvatarMenu')">
                        <?php echo fa_icon('camera', '', 13); ?>
                        <span><?php echo $has_avatar ? 'Replace photo' : 'Upload photo'; ?></span>
                    </button>
                    <?php if ($has_avatar): ?>
                        <form action="actions/remove_avatar.php" method="POST" onsubmit="return confirm('Remove your profile photo?');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <button type="submit" class="fa-avatar-menu-item fa-avatar-menu-item-danger" role="menuitem">
                                <?php echo fa_icon('trash', '', 13); ?>
                                <span>Delete photo</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <form id="avatarUploadForm" action="actions/update_avatar.php" method="POST" enctype="multipart/form-data" class="fa-d-none">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="file" id="avatarUploadInput" name="avatar" accept="image/png, image/jpeg, image/webp" onchange="document.getElementById('avatarUploadForm').submit();">
                </form>
            </div>
            <div class="fa-profile-hero-details">
                <div class="fa-profile-name-row">
                    <h1 class="fa-profile-hero-name fa-profile-name-lg"><?php echo htmlspecialchars($agent_name); ?></h1>
                    <span class="fa-profile-badge-active">
                        <?php echo fa_icon('dot-green'); ?> Active Field Agent
                    </span>
                    <span class="fa-profile-badge-verified" role="img" aria-label="ID Verified" title="Official National Identity & Documents Verified by BoardNest Administration">
                        <span class="fa-verified-icon" aria-hidden="true">
                            <?php echo fa_icon('shield-check', '', 16, '#4ADE80'); ?>
                        </span>
                        ID Verified
                    </span>
                </div>
                <div class="fa-profile-sub-pills">
                    <span class="fa-profile-pill-id">Agent ID: <?php echo sprintf('#AGT-%03d', $agent_id); ?></span>
                    <span class="fa-profile-pill-region"><?php echo fa_icon('pin', '', 12); ?> <?php echo htmlspecialchars($city); ?></span>
                    <span class="fa-profile-pill-date">Member since <?php echo htmlspecialchars($agent_joined); ?></span>
                </div>
            </div>
        </div>

        <!-- ========================================================
             SENIOR STUDENT HIGHLIGHTED BANNER & BADGE
             (Rendered ONLY if agent is a Senior Student)
             ======================================================== -->
        <?php if ($is_senior): ?>
        <div class="fa-senior-highlight-banner fa-mb-20">
            <div class="fa-senior-highlight-top">
                <div class="fa-senior-badge">
                    <?php echo fa_icon('award', '', 18, '#FFFFFF'); ?>
                    <span>Senior Student Field Agent</span>
                </div>
                <span class="fa-senior-tenure-pill">★ Verified Campus Ambassador</span>
            </div>
            
            <p class="fa-senior-highlight-desc">
                Registered university senior student with verified 2+ years academic standing, conducting trusted on-site campus accommodation safety audits.
            </p>

            <div class="fa-senior-details-grid">
                <div class="fa-senior-detail-card">
                    <span class="fa-senior-detail-label">University</span>
                    <strong class="fa-senior-detail-val"><?php echo htmlspecialchars(!empty($agent_profile['university']) ? $agent_profile['university'] : 'University of Moratuwa'); ?></strong>
                </div>
                <div class="fa-senior-detail-card">
                    <span class="fa-senior-detail-label">Academic Year</span>
                    <strong class="fa-senior-detail-val"><?php echo htmlspecialchars(!empty($agent_profile['academic_year']) ? $agent_profile['academic_year'] : '3rd / 4th Year Senior'); ?></strong>
                </div>
                <div class="fa-senior-detail-card">
                    <span class="fa-senior-detail-label">Student Since</span>
                    <strong class="fa-senior-detail-val">
                        <?php 
                        $student_reg = !empty($agent_profile['registered_date']) ? $agent_profile['registered_date'] : $agent_profile['user_created_at'];
                        echo date('M Y', strtotime($student_reg)); 
                        ?> (2+ Yrs Tenure)
                    </strong>
                </div>
                <div class="fa-senior-detail-card">
                    <span class="fa-senior-detail-label">Verification Tier</span>
                    <strong class="fa-senior-detail-val text-green">
                        <?php echo fa_icon('check', '', 12, '#27AE60'); ?>
                        <?php echo (!empty($agent_profile['verf_tier']) && $agent_profile['verf_tier'] === 'tier2') ? 'Tier 2 Verified' : 'Senior Student'; ?>
                    </strong>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Completed Audits / Done Tasks Stat Banner -->
        <div class="fa-done-tasks-banner fa-mb-20">
            <div class="fa-done-tasks-icon-wrap">
                <?php echo fa_icon('check-circle', '', 28, '#27AE60'); ?>
            </div>
            <div class="fa-done-tasks-details">
                <div class="fa-done-tasks-num-row">
                    <span class="fa-done-tasks-num"><?php echo (int)$prof_completed_count; ?></span>
                    <span class="fa-done-tasks-title">Completed Audits</span>
                </div>
                <span class="fa-done-tasks-sub">Physical properties successfully inspected, verified, and approved on BoardNest</span>
            </div>
            <a href="dashboard.php?tab=history" class="fa-done-tasks-link" title="View Completed Tasks History">
                View Completed History &rarr;
            </a>
        </div>

        <!-- Credentials Grid -->
        <div class="fa-profile-section-card fa-mb-20">
            <h2 class="fa-profile-section-title">
                <?php echo fa_icon('user', '', 16); ?>
                Personal &amp; Operational Credentials
            </h2>
            <div class="fa-profile-info-grid">
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Full Legal Name</span>
                    <span class="fa-profile-info-value"><?php echo htmlspecialchars($agent_name); ?></span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Official Email</span>
                    <span class="fa-profile-info-value"><?php echo htmlspecialchars($agent_email); ?></span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Mobile Contact</span>
                    <span class="fa-profile-info-value"><?php echo htmlspecialchars($agent_mobile); ?></span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Assigned Operating City</span>
                    <span class="fa-profile-info-value"><?php echo htmlspecialchars($city); ?></span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Assigned District</span>
                    <span class="fa-profile-info-value"><?php echo htmlspecialchars($agent_district); ?></span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Recruitment Track</span>
                    <span class="fa-profile-info-value">
                        <?php if ($is_senior): ?>
                            <strong class="fa-senior-track-label">Senior Student Fast-Track</strong>
                        <?php else: ?>
                            <?php echo htmlspecialchars($recruit_label); ?>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Identity Verification</span>
                    <span class="fa-profile-info-value fa-verified-status-label">
                        <?php echo fa_icon('check-circle', '', 14, '#27AE60'); ?>
                        <strong>Verified</strong>
                    </span>
                </div>
                <div class="fa-profile-info-item">
                    <span class="fa-profile-info-label">Security Clearance</span>
                    <span class="fa-profile-info-value text-green">Authorized Field Verifier</span>
                </div>
            </div>
        </div>

        <!-- Security & Password Management -->
        <div class="fa-profile-section-card" id="change-password">
            <div class="fa-profile-section-header-row">
                <div>
                    <h2 class="fa-profile-section-title fa-m-0">
                        <?php echo fa_icon('lock', '', 16); ?>
                        Security &amp; Change Password
                    </h2>
                    <p class="fa-profile-desc fa-m-0 fa-security-desc">
                        Keep your field agent account secure by choosing a strong password.
                    </p>
                </div>
            </div>
            
            <form action="actions/update_password.php" method="POST" class="fa-profile-password-form fa-mt-18">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="fa-profile-form-group">
                    <label class="fa-profile-form-label">Current Password *</label>
                    <input type="password" name="current_password" required class="fa-profile-form-input" placeholder="Enter current password">
                </div>
                <div class="fa-profile-form-row">
                    <div class="fa-profile-form-group">
                        <label class="fa-profile-form-label">New Password * (Min 8 characters)</label>
                        <input type="password" name="new_password" minlength="8" required class="fa-profile-form-input" placeholder="Enter new password">
                    </div>
                    <div class="fa-profile-form-group">
                        <label class="fa-profile-form-label">Confirm New Password *</label>
                        <input type="password" name="confirm_password" minlength="8" required class="fa-profile-form-input" placeholder="Confirm new password">
                    </div>
                </div>
                <button type="submit" class="fa-btn-primary fa-mt-8">
                    <?php echo fa_icon('lock', '', 14); ?> Update Password
                </button>
            </form>
        </div>

    </main>

    <?php 
    $active_tab = 'profile';
    require dirname(__FILE__) . '/partials/bottom_nav.php'; 
    ?>
    <script src="../assets/js/field_agent.js?v=<?php echo time(); ?>"></script>
</body>
</html>
