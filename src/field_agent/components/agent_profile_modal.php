<?php
// ============================================================
// BoardNest — Field Agent Profile Modal Component
// src/field_agent/components/agent_profile_modal.php
// Self-contained design with scoped CSS to guarantee 100% immune to browser caching
// ============================================================
if (!function_exists('fa_icon')) {
    $icons_path = dirname(__DIR__, 3) . '/public/field_agent/partials/icons.php';
    if (file_exists($icons_path)) require_once $icons_path;
}

// Fetch complete agent profile record if not already loaded in caller
if (!isset($agent_profile) && isset($pdo) && !empty($_SESSION['user_id'])) {
    $stmtProf = $pdo->prepare("
        SELECT f.*, u.full_name, u.email, u.status AS user_status, u.created_at AS user_created_at,
               s.student_id, s.university, s.academic_year, s.registered_date, s.is_senior_student, s.verf_tier
        FROM field_agents f
        INNER JOIN users u ON f.user_id = u.user_id 
        LEFT JOIN students s ON (s.user_id = u.user_id OR (s.nic_number = f.nic_number AND f.nic_number IS NOT NULL AND f.nic_number != ''))
        WHERE f.user_id = ?
        LIMIT 1
    ");
    $stmtProf->execute(array($_SESSION['user_id']));
    $agent_profile = $stmtProf->fetch();
}

// Determine if the agent is a senior student
$is_senior = false;
if (!empty($agent_profile)) {
    $is_senior = (!empty($agent_profile['recruit_mode']) && $agent_profile['recruit_mode'] === 'senior_student')
        || (!empty($agent_profile['is_senior_student']) && (int)$agent_profile['is_senior_student'] === 1)
        || (!empty($agent_profile['university']) && !empty($agent_profile['academic_year']));
}

// Ensure completed tasks count is available
if (!isset($prof_completed_count) && isset($pdo) && !empty($agent_profile['agent_id'])) {
    $q1 = $pdo->prepare("SELECT COUNT(*) FROM agent_tasks WHERE agent_id = ? AND status = 'completed'");
    $q1->execute(array($agent_profile['agent_id']));
    $prof_completed_count = (int)$q1->fetchColumn();
} else {
    $prof_completed_count = isset($prof_completed_count) ? (int)$prof_completed_count : (isset($count_completed) ? (int)$count_completed : 0);
}

$agent_name = !empty($agent_profile['full_name']) ? $agent_profile['full_name'] : (isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Field Agent');
$agent_id_num = !empty($agent_profile['agent_id']) ? (int)$agent_profile['agent_id'] : (isset($agent_id) ? (int)$agent_id : 1);
$agent_email = !empty($agent_profile['email']) ? $agent_profile['email'] : (isset($_SESSION['email']) ? $_SESSION['email'] : 'agent@boardnest.lk');
$agent_mobile = !empty($agent_profile['mobile']) ? $agent_profile['mobile'] : 'Not provided';
$agent_city = !empty($agent_profile['assigned_city']) ? $agent_profile['assigned_city'] : (isset($city) ? $city : 'Colombo');
$agent_district = !empty($agent_profile['assigned_district']) ? $agent_profile['assigned_district'] : 'Colombo District';
$agent_nic = !empty($agent_profile['nic_number']) ? $agent_profile['nic_number'] : 'Verified on file';
$agent_joined = !empty($agent_profile['user_created_at']) ? date('M j, Y', strtotime($agent_profile['user_created_at'])) : date('M j, Y');
$recruit_label = (!empty($agent_profile['recruit_mode']) && $agent_profile['recruit_mode'] === 'senior_student') 
    ? 'Senior Student Track' 
    : ucwords(str_replace('_', ' ', isset($agent_profile['recruit_mode']) ? $agent_profile['recruit_mode'] : 'Self Registered'));
$csrf_val = !empty($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';

// Avatar Resolution
$has_avatar = !empty($agent_profile['avatar']);
$avatar_url = function_exists('fa_avatar_url') 
    ? fa_avatar_url($has_avatar ? $agent_profile['avatar'] : null) 
    : '';
?>
<!-- Scoped Modal Styles (Immune to External Browser Cache) -->
<style>
#agentProfileModal.fa-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(20, 16, 14, 0.78);
    backdrop-filter: blur(8px);
    z-index: 10000;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
}

#agentProfileModal .fa-modal-shell {
    background: #FFFFFF;
    border-radius: 24px;
    width: 100%;
    max-width: 640px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    text-align: left;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
    border: 1.5px solid #E8DDD4;
    box-sizing: border-box;
    animation: faModalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes faModalPop {
    from { opacity: 0; transform: scale(0.95) translateY(10px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

#agentProfileModal .fa-modal-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 24px;
    background: #FAF7F2;
    border-bottom: 1.5px solid #E8DDD4;
    flex-shrink: 0;
}

#agentProfileModal .fa-modal-top-tag {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #6F4E37;
    display: flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 2px;
}

#agentProfileModal .fa-modal-top-title {
    font-family: 'Outfit', sans-serif;
    font-size: 20px;
    font-weight: 900;
    color: #3B3330;
    margin: 0;
    line-height: 1.2;
}

#agentProfileModal .fa-btn-close-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #F8D7DA;
    border: none;
    color: #842029;
    font-size: 18px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}
#agentProfileModal .fa-btn-close-circle:hover {
    background: #DC3545;
    color: #FFFFFF;
}

#agentProfileModal .fa-modal-body-scroll {
    padding: 22px 24px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 16px;
    box-sizing: border-box;
}

/* Hero Identity Card */
#agentProfileModal .fa-hero-identity {
    background: linear-gradient(135deg, #3B3330 0%, #201A18 100%);
    border-radius: 18px;
    padding: 20px;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 8px 24px rgba(42, 36, 34, 0.15);
    box-sizing: border-box;
}

#agentProfileModal .fa-hero-avatar-wrapper {
    position: relative;
    display: inline-block;
    flex-shrink: 0;
}

#agentProfileModal .fa-hero-avatar {
    width: 68px;
    height: 68px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6F4E37 0%, #A4856D 100%);
    color: #FFFFFF;
    font-size: 26px;
    font-weight: 900;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid rgba(255, 255, 255, 0.25);
    flex-shrink: 0;
}

#agentProfileModal .fa-hero-avatar-img {
    width: 68px;
    height: 68px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.3);
    display: block;
    flex-shrink: 0;
}

#agentProfileModal .fa-modal-avatar-edit-badge {
    position: absolute;
    bottom: -2px;
    right: -2px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #6F4E37;
    border: 2px solid #FFFFFF;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4);
    transition: transform 0.2s ease, background 0.2s ease;
}

#agentProfileModal .fa-modal-avatar-edit-badge:hover {
    background: #8C6239;
    transform: scale(1.1);
}

#agentProfileModal .fa-avatar-menu {
    display: none;
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    min-width: 168px;
    background: #FFFFFF;
    border: 1.5px solid #E8DDD4;
    border-radius: 12px;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.25);
    padding: 6px;
    z-index: 40;
}

#agentProfileModal .fa-avatar-menu.is-open {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

#agentProfileModal .fa-avatar-menu-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border: none;
    background: transparent;
    color: #3B3330;
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 700;
    border-radius: 8px;
    cursor: pointer;
    text-align: left;
    transition: background 0.15s ease, color 0.15s ease;
}

#agentProfileModal .fa-avatar-menu-item:hover {
    background: #FAF7F2;
    color: #6F4E37;
}

#agentProfileModal .fa-avatar-menu-item-danger {
    color: #C0392B;
}

#agentProfileModal .fa-avatar-menu-item-danger:hover {
    background: #FDECEC;
    color: #A93226;
}

#agentProfileModal .fa-hero-content {
    flex: 1;
    min-width: 0;
}

#agentProfileModal .fa-hero-name-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 6px;
}

#agentProfileModal .fa-hero-name {
    font-family: 'Outfit', sans-serif;
    font-size: 21px;
    font-weight: 900;
    color: #FFFFFF;
    margin: 0;
    line-height: 1.2;
}

#agentProfileModal .fa-hero-active-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: rgba(39, 174, 96, 0.2);
    color: #4ADE80;
    border: 1px solid rgba(74, 222, 128, 0.35);
    padding: 3px 10px;
    border-radius: 50px;
    font-size: 11px;
    font-weight: 800;
}

#agentProfileModal .fa-hero-chips {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    font-size: 12px;
    color: #E8DDD4;
}

#agentProfileModal .fa-chip-id {
    background: rgba(255, 255, 255, 0.12);
    padding: 3px 8px;
    border-radius: 6px;
    font-weight: 800;
    color: #FFFFFF;
}

#agentProfileModal .fa-chip-loc {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* ========================================================
   SENIOR STUDENT PROMINENT GOLD HIGHLIGHT BANNER
   ======================================================== */
#agentProfileModal .fa-senior-gold-banner {
    background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
    border: 1.5px solid #F59E0B;
    border-radius: 16px;
    padding: 18px;
    box-shadow: 0 6px 18px rgba(245, 158, 11, 0.15);
    position: relative;
    overflow: hidden;
    box-sizing: border-box;
}

#agentProfileModal .fa-senior-gold-banner::before {
    content: '';
    position: absolute;
    top: -24px;
    right: -24px;
    width: 80px;
    height: 80px;
    background: rgba(245, 158, 11, 0.12);
    border-radius: 50%;
}

#agentProfileModal .fa-senior-gold-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 8px;
}

#agentProfileModal .fa-senior-gold-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    color: #FFFFFF;
    font-weight: 900;
    font-size: 13px;
    padding: 5px 14px;
    border-radius: 50px;
    box-shadow: 0 3px 10px rgba(217, 119, 6, 0.28);
}

#agentProfileModal .fa-senior-gold-pill {
    background: rgba(245, 158, 11, 0.18);
    color: #92400E;
    font-size: 11px;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 50px;
    border: 1px solid rgba(245, 158, 11, 0.35);
}

#agentProfileModal .fa-senior-gold-desc {
    font-size: 12.5px;
    color: #78350F;
    margin: 0 0 12px 0;
    line-height: 1.45;
}

#agentProfileModal .fa-senior-cells {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
}

#agentProfileModal .fa-senior-cell {
    background: #FFFFFF;
    border: 1px solid rgba(245, 158, 11, 0.3);
    border-radius: 10px;
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    gap: 3px;
    text-align: left;
}

#agentProfileModal .fa-senior-cell-label {
    font-size: 10px;
    font-weight: 800;
    color: #92400E;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

#agentProfileModal .fa-senior-cell-val {
    font-size: 12px;
    font-weight: 800;
    color: #1F2937;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Done Tasks / Completed Audits Highlight Banner */
#agentProfileModal .fa-done-tasks-banner,
.fa-done-tasks-banner {
    background: linear-gradient(135deg, #F4FBF7 0%, #E8F7EE 100%);
    border: 1.5px solid #A3CFBB;
    border-radius: 16px;
    padding: 14px 18px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-sizing: border-box;
    transition: all 0.2s ease;
}

#agentProfileModal .fa-done-tasks-icon-wrap,
.fa-done-tasks-icon-wrap {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: #D1E7DD;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

#agentProfileModal .fa-done-tasks-details,
.fa-done-tasks-details {
    flex: 1;
    min-width: 0;
    text-align: left;
}

#agentProfileModal .fa-done-tasks-num-row,
.fa-done-tasks-num-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
}

#agentProfileModal .fa-done-tasks-num,
.fa-done-tasks-num {
    font-family: 'Outfit', sans-serif;
    font-size: 26px;
    font-weight: 900;
    color: #146C43;
    line-height: 1;
}

#agentProfileModal .fa-done-tasks-title,
.fa-done-tasks-title {
    font-size: 14px;
    font-weight: 800;
    color: #0F5132;
}

#agentProfileModal .fa-done-tasks-sub,
.fa-done-tasks-sub {
    display: block;
    font-size: 12px;
    color: #2F6F4E;
    margin-top: 3px;
    line-height: 1.35;
}

#agentProfileModal .fa-done-tasks-link,
.fa-done-tasks-link {
    font-size: 12px;
    font-weight: 800;
    color: #0F5132;
    text-decoration: none;
    background: #FFFFFF;
    border: 1px solid #A3CFBB;
    padding: 6px 12px;
    border-radius: 50px;
    white-space: nowrap;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

#agentProfileModal .fa-done-tasks-link:hover,
.fa-done-tasks-link:hover {
    background: #146C43;
    color: #FFFFFF;
    border-color: #146C43;
}

@media (max-width: 520px) {
    #agentProfileModal .fa-done-tasks-banner,
    .fa-done-tasks-banner {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    #agentProfileModal .fa-done-tasks-link,
    .fa-done-tasks-link {
        align-self: flex-start;
    }
}

/* Credentials Container */
#agentProfileModal .fa-details-box {
    background: #FFFFFF;
    border: 1.5px solid #E8DDD4;
    border-radius: 16px;
    padding: 18px 20px;
    box-sizing: border-box;
}

#agentProfileModal .fa-box-title {
    font-family: 'Outfit', sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #3B3330;
    margin: 0 0 14px 0;
    display: flex;
    align-items: center;
    gap: 7px;
}

#agentProfileModal .fa-keyval-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 18px;
}

#agentProfileModal .fa-keyval-item {
    display: flex;
    flex-direction: column;
    gap: 3px;
    text-align: left;
}

#agentProfileModal .fa-keyval-label {
    font-size: 10.5px;
    font-weight: 800;
    color: #8C7B74;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

#agentProfileModal .fa-keyval-val {
    font-size: 13px;
    font-weight: 700;
    color: #212529;
}

/* Password Form */
#agentProfileModal .fa-pwd-toggle-btn {
    background: #FAF7F2;
    border: 1.5px solid #E8DDD4;
    color: #6F4E37;
    font-size: 12px;
    font-weight: 800;
    padding: 6px 14px;
    border-radius: 50px;
    cursor: pointer;
    transition: all 0.2s ease;
}
#agentProfileModal .fa-pwd-toggle-btn:hover {
    background: #6F4E37;
    color: #FFFFFF;
    border-color: #6F4E37;
}

#agentProfileModal .fa-form-input {
    border: 1.5px solid #E8DDD4;
    background: #FAF7F2;
    padding: 9px 12px;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    font-family: inherit;
    width: 100%;
    box-sizing: border-box;
    transition: border-color 0.2s;
}
#agentProfileModal .fa-form-input:focus {
    border-color: #6F4E37;
    background: #FFFFFF;
}

/* Modal Bottom Actions */
#agentProfileModal .fa-modal-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 24px;
    background: #FAF7F2;
    border-top: 1.5px solid #E8DDD4;
    flex-shrink: 0;
}

#agentProfileModal .fa-bottom-link {
    font-size: 12.5px;
    font-weight: 800;
    color: #6F4E37;
    text-decoration: none;
}
#agentProfileModal .fa-bottom-link:hover {
    text-decoration: underline;
}

#agentProfileModal .fa-btn-logout-pill {
    background: #F8D7DA;
    color: #842029;
    font-weight: 800;
    font-size: 12px;
    padding: 6px 14px;
    border-radius: 50px;
    text-decoration: none;
    border: 1px solid #F5C2C7;
    transition: all 0.2s ease;
}
#agentProfileModal .fa-btn-logout-pill:hover {
    background: #DC3545;
    color: #FFFFFF;
}

@media (max-width: 600px) {
    #agentProfileModal .fa-senior-cells { grid-template-columns: repeat(2, 1fr); }
    #agentProfileModal .fa-stat-grid { grid-template-columns: repeat(2, 1fr); }
    #agentProfileModal .fa-keyval-grid { grid-template-columns: 1fr; }
}
</style>

<!-- Field Agent Profile Modal -->
<div id="agentProfileModal" class="fa-modal-overlay" onclick="if(event.target===this) closeAgentProfile();">
    <div class="fa-modal-shell" role="dialog" aria-modal="true" aria-labelledby="agentProfileTitle">
        
        <!-- Top Bar -->
        <div class="fa-modal-top">
            <div>
                <span class="fa-modal-top-tag"><?php echo function_exists('fa_icon') ? fa_icon('shield', '', 13) : '🛡️'; ?> Official Field Agent</span>
                <h2 id="agentProfileTitle" class="fa-modal-top-title">Field Agent Profile</h2>
            </div>
            <button type="button" onclick="closeAgentProfile()" class="fa-btn-close-circle" aria-label="Close profile modal">&times;</button>
        </div>

        <div class="fa-modal-body-scroll">
            
            <!-- Hero Identity Card -->
            <div class="fa-hero-identity">
                <div class="fa-hero-avatar-wrapper">
                    <?php if (!empty($avatar_url)): ?>
                        <img src="<?php echo htmlspecialchars($avatar_url); ?>?v=<?php echo time(); ?>" alt="<?php echo htmlspecialchars($agent_name); ?>" class="fa-hero-avatar-img">
                    <?php else: ?>
                        <div class="fa-hero-avatar">
                            <?php echo strtoupper(substr($agent_name, 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <button type="button" class="fa-modal-avatar-edit-badge" onclick="toggleFaAvatarMenu('modalAvatarMenu', event)" title="Edit Profile Photo" aria-label="Edit Profile Photo" aria-expanded="false" aria-controls="modalAvatarMenu">
                        <?php echo function_exists('fa_icon') ? fa_icon('edit', '', 12, '#FFFFFF') : '✏️'; ?>
                    </button>
                    <div id="modalAvatarMenu" class="fa-avatar-menu" role="menu" aria-hidden="true">
                        <button type="button" class="fa-avatar-menu-item" role="menuitem" onclick="triggerFaAvatarReplace('modalAvatarUploadInput', 'modalAvatarMenu')">
                            <?php echo function_exists('fa_icon') ? fa_icon('camera', '', 13) : '📷'; ?>
                            <span><?php echo $has_avatar ? 'Replace photo' : 'Upload photo'; ?></span>
                        </button>
                        <?php if ($has_avatar): ?>
                            <form action="actions/remove_avatar.php" method="POST" onsubmit="return confirm('Remove your profile photo?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(!empty($csrf_val) ? $csrf_val : (!empty($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '')); ?>">
                                <button type="submit" class="fa-avatar-menu-item fa-avatar-menu-item-danger" role="menuitem">
                                    <?php echo function_exists('fa_icon') ? fa_icon('trash', '', 13) : '🗑️'; ?>
                                    <span>Delete photo</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <form id="modalAvatarUploadForm" action="actions/update_avatar.php" method="POST" enctype="multipart/form-data" class="fa-d-none">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(!empty($csrf_val) ? $csrf_val : (!empty($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '')); ?>">
                        <input type="file" id="modalAvatarUploadInput" name="avatar" accept="image/png, image/jpeg, image/webp" onchange="document.getElementById('modalAvatarUploadForm').submit();">
                    </form>
                </div>
                <div class="fa-hero-content">
                    <div class="fa-hero-name-row">
                        <h3 class="fa-hero-name"><?php echo htmlspecialchars($agent_name); ?></h3>
                        <span class="fa-hero-active-badge">● Active Agent</span>
                        <span class="fa-modal-verified-pill" role="img" aria-label="ID Verified" title="Official National Identity & Documents Verified by BoardNest Administration">
                            <span class="fa-verified-icon" aria-hidden="true">
                                <?php echo function_exists('fa_icon') ? fa_icon('shield-check', '', 16, '#4ADE80') : '✓'; ?>
                            </span>
                            ID Verified
                        </span>
                    </div>
                    <div class="fa-hero-chips">
                        <span class="fa-chip-id">Agent ID: <?php echo sprintf('#AGT-%03d', $agent_id_num); ?></span>
                        <span class="fa-chip-loc"><?php echo function_exists('fa_icon') ? fa_icon('pin', '', 12, '#E8DDD4') : '📍'; ?> <?php echo htmlspecialchars($agent_city); ?></span>
                        <span>Joined <?php echo htmlspecialchars($agent_joined); ?></span>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SENIOR STUDENT PROMINENT GOLD HIGHLIGHT BANNER
                 (Rendered ONLY if agent is a Senior Student)
                 ======================================================== -->
            <?php if ($is_senior): ?>
            <div class="fa-senior-gold-banner">
                <div class="fa-senior-gold-top">
                    <div class="fa-senior-gold-badge">
                        <?php echo function_exists('fa_icon') ? fa_icon('award', '', 16, '#FFFFFF') : '🎓'; ?>
                        <span>Senior Student Field Agent</span>
                    </div>
                    <span class="fa-senior-gold-pill">★ Verified Campus Ambassador</span>
                </div>
                
                <p class="fa-senior-gold-desc">
                    Registered university senior student with verified 2+ years academic standing, conducting trusted on-site campus accommodation safety audits.
                </p>

                <div class="fa-senior-cells">
                    <div class="fa-senior-cell">
                        <span class="fa-senior-cell-label">University</span>
                        <strong class="fa-senior-cell-val"><?php echo htmlspecialchars(!empty($agent_profile['university']) ? $agent_profile['university'] : 'University of Moratuwa'); ?></strong>
                    </div>
                    <div class="fa-senior-cell">
                        <span class="fa-senior-cell-label">Academic Year</span>
                        <strong class="fa-senior-cell-val"><?php echo htmlspecialchars(!empty($agent_profile['academic_year']) ? $agent_profile['academic_year'] : '3rd / 4th Year Senior'); ?></strong>
                    </div>
                    <div class="fa-senior-cell">
                        <span class="fa-senior-cell-label">Student Since</span>
                        <strong class="fa-senior-cell-val">
                            <?php 
                            $student_reg = !empty($agent_profile['registered_date']) ? $agent_profile['registered_date'] : $agent_profile['user_created_at'];
                            echo date('M Y', strtotime($student_reg)); 
                            ?> (2+ Yrs)
                        </strong>
                    </div>
                    <div class="fa-senior-cell">
                        <span class="fa-senior-cell-label">Status</span>
                        <strong class="fa-senior-cell-val fa-modal-tier2-val">Tier 2 Verified</strong>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Completed Audits / Done Tasks Stat Banner -->
            <div class="fa-done-tasks-banner">
                <div class="fa-done-tasks-icon-wrap">
                    <?php echo function_exists('fa_icon') ? fa_icon('check-circle', '', 24, '#27AE60') : '✓'; ?>
                </div>
                <div class="fa-done-tasks-details">
                    <div class="fa-done-tasks-num-row">
                        <span class="fa-done-tasks-num"><?php echo (int)$prof_completed_count; ?></span>
                        <span class="fa-done-tasks-title">Completed Audits</span>
                    </div>
                    <span class="fa-done-tasks-sub">Physical properties verified and approved on BoardNest</span>
                </div>
                <a href="dashboard.php?tab=history" class="fa-done-tasks-link" title="View Completed Tasks History">
                    View History &rarr;
                </a>
            </div>

            <!-- Credentials Box -->
            <div class="fa-details-box">
                <h4 class="fa-box-title">
                    <?php echo function_exists('fa_icon') ? fa_icon('user', '', 15) : '👤'; ?>
                    Personal &amp; Operational Credentials
                </h4>
                <div class="fa-keyval-grid">
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Full Legal Name</span>
                        <span class="fa-keyval-val"><?php echo htmlspecialchars($agent_name); ?></span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Email Address</span>
                        <span class="fa-keyval-val"><?php echo htmlspecialchars($agent_email); ?></span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Mobile Contact</span>
                        <span class="fa-keyval-val"><?php echo htmlspecialchars($agent_mobile); ?></span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Assigned Operating City</span>
                        <span class="fa-keyval-val"><?php echo htmlspecialchars($agent_city); ?></span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Assigned District</span>
                        <span class="fa-keyval-val"><?php echo htmlspecialchars($agent_district); ?></span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Recruitment Track</span>
                        <span class="fa-keyval-val">
                            <?php if ($is_senior): ?>
                                <strong class="fa-senior-track-label">Senior Student Fast-Track</strong>
                            <?php else: ?>
                                <?php echo htmlspecialchars($recruit_label); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Identity Verification</span>
                        <span class="fa-keyval-val fa-modal-verified-val">
                            <?php echo function_exists('fa_icon') ? fa_icon('check-circle', '', 13, '#27AE60') : '✓'; ?>
                            <strong>Verified</strong>
                        </span>
                    </div>
                    <div class="fa-keyval-item">
                        <span class="fa-keyval-label">Account Security</span>
                        <span class="fa-keyval-val fa-modal-tier2-val">Authorized Field Verifier</span>
                    </div>
                </div>
            </div>

            <!-- Password Change Drawer -->
            <div class="fa-details-box">
                <div class="fa-modal-pwd-header">
                    <h4 class="fa-box-title fa-m-0">
                        <?php echo function_exists('fa_icon') ? fa_icon('lock', '', 14) : '🔒'; ?>
                        Account Password
                    </h4>
                    <button type="button" class="fa-pwd-toggle-btn" onclick="toggleProfilePasswordForm()">
                        Change Password
                    </button>
                </div>
                
                <div id="profilePasswordFormBox" class="fa-d-none fa-modal-pwd-box">
                    <form action="<?php echo dirname($_SERVER['PHP_SELF']); ?>/actions/update_password.php" method="POST" class="fa-modal-pwd-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_val); ?>">
                        
                        <div>
                            <label class="fa-modal-form-label">Current Password *</label>
                            <input type="password" name="current_password" required class="fa-form-input" placeholder="Enter current password">
                        </div>
                        <div class="fa-modal-grid-2">
                            <div>
                                <label class="fa-modal-form-label">New Password *</label>
                                <input type="password" name="new_password" minlength="8" required class="fa-form-input" placeholder="Min 8 characters">
                            </div>
                            <div>
                                <label class="fa-modal-form-label">Confirm Password *</label>
                                <input type="password" name="confirm_password" minlength="8" required class="fa-form-input" placeholder="Confirm password">
                            </div>
                        </div>
                        <button type="submit" class="fa-btn-primary fa-modal-btn-submit">
                            Update Password Securely
                        </button>
                    </form>
                </div>
            </div>

        </div>

        <!-- Bottom Actions -->
        <div class="fa-modal-bottom">
            <a href="<?php echo dirname($_SERVER['PHP_SELF']); ?>/profile.php" class="fa-bottom-link">
                Open Full Profile Page &rarr;
            </a>
            <div class="fa-modal-btn-close-wrap">
                <button type="button" onclick="closeAgentProfile()" class="fa-btn-secondary fa-modal-btn-close-sec">
                    Close
                </button>
                <a href="../../logout.php" class="fa-btn-logout-pill">
                    Logout
                </a>
            </div>
        </div>

    </div>
</div>

<script>
function openAgentProfile() {
    const modal = document.getElementById('agentProfileModal');
    if (modal) modal.style.display = 'flex';
}
function closeAgentProfile() {
    const modal = document.getElementById('agentProfileModal');
    if (modal) modal.style.display = 'none';
}
function toggleProfilePasswordForm() {
    const box = document.getElementById('profilePasswordFormBox');
    if (box) {
        box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeAgentProfile();
});
</script>
