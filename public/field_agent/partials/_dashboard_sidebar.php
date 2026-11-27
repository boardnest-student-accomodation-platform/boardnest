<?php
// Partial: dashboard_sidebar.php
// Left sidebar: agent profile card + nav tabs + area report link
// Expects: $active_tab, $city, $count_pending, $count_claimed, $count_complaints, $count_completed, $agent_id
?>
<aside class="sidebar-custom">
    <!-- Agent Profile Summary Card (Tablet & Desktop full card) -->
    <div class="agent-profile-card fa-cursor-pointer" onclick="openAgentProfile()" title="Click to view full agent profile">
        <div class="fa-agent-info">
            <?php 
            $sidebar_avatar = function_exists('fa_avatar_url') 
                ? fa_avatar_url(!empty($agent['avatar']) ? $agent['avatar'] : null) 
                : '../assets/uploads/avatars/agent_1.jpg';
            $agent_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Field Agent';
            ?>
            <?php if (!empty($sidebar_avatar)): ?>
                <img src="<?php echo htmlspecialchars($sidebar_avatar); ?>?v=<?php echo time(); ?>" alt="Avatar" class="fa-agent-avatar fa-sidebar-avatar-img">
            <?php else: ?>
                <div class="fa-agent-avatar">
                    <?php echo strtoupper(substr($agent_name, 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div>
                <div class="fa-agent-name"><?php echo htmlspecialchars($agent_name); ?></div>
                <div class="fa-agent-id">Agent ID: <?php echo sprintf('#AGT-%03d', (int)$agent_id); ?></div>
                <?php if (!empty($is_senior)): ?>
                    <span class="fa-sidebar-senior-badge">
                        <?php echo fa_icon('award', '', 11, '#F59E0B'); ?> Senior Student
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="fa-agent-footer">
            <span class="fa-agent-region">Region: <strong><?php echo htmlspecialchars($city); ?></strong></span>
            <?php $status_display = (isset($agent_status) && $agent_status === 'suspended') ? fa_icon('dot-red') . ' Suspended' : fa_icon('dot-green') . ' Active'; ?>
            <span class="fa-status-active"><?php echo $status_display; ?></span>
        </div>
        <div class="fa-sidebar-profile-action fa-sidebar-profile-action-btn" onclick="event.stopPropagation(); openAgentProfile();">
            <span class="fa-sidebar-profile-action-text">
                <?php echo fa_icon('user', '', 12, '#FFFFFF'); ?> View My Profile
            </span>
            <span class="fa-sidebar-profile-action-arrow">&rarr;</span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <nav class="fa-sidebar-nav" aria-label="Sidebar Navigation">
        <a href="dashboard.php?tab=overview" class="sidebar-nav-item <?php echo $active_tab === 'overview' ? 'active' : ''; ?>" <?php echo $active_tab === 'overview' ? 'aria-current="page"' : ''; ?>>
            <span class="fa-nav-item-content"><?php echo fa_icon('dashboard', '', 15); ?> Dashboard</span>
        </a>
        <a href="dashboard.php?tab=pending" class="sidebar-nav-item <?php echo $active_tab === 'pending' ? 'active' : ''; ?>" <?php echo $active_tab === 'pending' ? 'aria-current="page"' : ''; ?>>
            <span class="fa-nav-item-content"><?php echo fa_icon('pin', '', 14); ?> Pending Pool</span>
            <span class="nav-badge"><?php echo (int)$count_pending; ?></span>
        </a>
        <a href="dashboard.php?tab=claimed" class="sidebar-nav-item <?php echo $active_tab === 'claimed' ? 'active' : ''; ?>" <?php echo $active_tab === 'claimed' ? 'aria-current="page"' : ''; ?>>
            <span class="fa-nav-item-content"><?php echo fa_icon('clipboard', '', 14); ?> Claimed Tasks</span>
            <span class="nav-badge"><?php echo (int)$count_claimed; ?></span>
        </a>
        <a href="dashboard.php?tab=complaints" class="sidebar-nav-item <?php echo $active_tab === 'complaints' ? 'active' : ''; ?>" <?php echo $active_tab === 'complaints' ? 'aria-current="page"' : ''; ?>>
            <span class="fa-nav-item-content"><?php echo fa_icon('siren', '', 14); ?> Complaints</span>
            <span class="nav-badge complaint <?php echo $active_tab === 'complaints' ? 'active' : ''; ?>"><?php echo (int)$count_complaints; ?></span>
        </a>
        <a href="dashboard.php?tab=history" class="sidebar-nav-item <?php echo $active_tab === 'history' ? 'active' : ''; ?>" <?php echo $active_tab === 'history' ? 'aria-current="page"' : ''; ?>>
            <span class="fa-nav-item-content"><?php echo fa_icon('check-circle', '', 14); ?> Completed History</span>
            <span class="nav-badge"><?php echo (int)$count_completed; ?></span>
        </a>

    </nav>

</aside>
