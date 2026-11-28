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
    <?php
    require_once __DIR__ . '/agent_nav_data.php';
    $sidebar_counts = fa_resolve_nav_counts(
        isset($pdo) ? $pdo : null,
        isset($agent_id) ? $agent_id : null,
        isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
        isset($city) ? $city : null,
        array(
            'pending'    => isset($count_pending)    ? $count_pending    : null,
            'claimed'    => isset($count_claimed)    ? $count_claimed    : null,
            'complaints' => isset($count_complaints) ? $count_complaints : null,
            'completed'  => isset($count_completed)  ? $count_completed  : null,
            'history'    => isset($count_history)    ? $count_history    : null,
        )
    );
    $sidebar_nav_items = fa_get_nav_items($sidebar_counts);
    ?>
    <nav class="fa-sidebar-nav" aria-label="Sidebar Navigation">
        <?php foreach ($sidebar_nav_items as $item): ?>
            <?php $is_active = ($active_tab === $item['tab']); ?>
            <a href="dashboard.php?tab=<?php echo $item['tab']; ?>" class="sidebar-nav-item <?php echo $is_active ? 'active' : ''; ?>" <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
                <span class="fa-nav-item-content"><?php echo fa_icon($item['web_icon'], '', $item['web_icon_size']); ?> <?php echo htmlspecialchars($item['web_label']); ?></span>
                <?php if ($item['count'] !== null): ?>
                    <span class="nav-badge <?php echo trim($item['web_badge_class'] . ($is_active && $item['web_badge_class'] ? ' active' : '')); ?>"><?php echo (int)$item['count']; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

</aside>
