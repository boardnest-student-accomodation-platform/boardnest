<?php
// Partial: global_header.php
// Sticky top navbar for field agent task_view
// Expects: $city (string)
require_once __DIR__ . '/icons.php';
?>
<header class="fa-header">
    <a href="../../index.html" class="fa-header-brand">BoardNest</a>

    <div class="fa-header-actions">
        <button type="button" onclick="openAgentGuide()" class="fa-header-btn-guide" title="Inspection Guide" aria-label="Inspection Guide">
            <?php echo fa_icon('book', '', 14); ?>
            <span class="fa-header-btn-text">Inspection Guide</span>
        </button>
        <button type="button" onclick="if(typeof openAgentProfile==='function'){openAgentProfile();}else{window.location.href='profile.php';}" class="fa-header-profile-pill" title="View Agent Profile" aria-label="View Agent Profile">
            <?php 
            $header_avatar = function_exists('fa_avatar_url') 
                ? fa_avatar_url(isset($agent['avatar']) ? $agent['avatar'] : null) 
                : '../assets/uploads/avatars/agent_1.jpg';
            ?>
            <?php if (!empty($header_avatar)): ?>
                <img src="<?php echo htmlspecialchars($header_avatar); ?>?v=<?php echo time(); ?>" alt="Avatar" class="user-avatar-circle fa-avatar-xs user-avatar-circle-cover">
            <?php else: ?>
                <span class="user-avatar-circle fa-avatar-xs"><?php echo strtoupper(substr(isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'A', 0, 1)); ?></span>
            <?php endif; ?>
            <span class="fa-header-role-text"><?php echo htmlspecialchars($city); ?> Agent</span>
        </button>
        <a href="dashboard.php" class="fa-report-btn-secondary" title="Back to Dashboard" aria-label="Back to Dashboard">
            ← <span class="fa-header-btn-text">Back to Dashboard</span>
        </a>
    </div>
</header>
