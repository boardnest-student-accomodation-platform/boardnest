<?php
// Partial: bottom_nav.php
// Fixed mobile bottom tab navigation bar for Field Agent mobile / tablet experience
// Expects: $active_tab (optional), task counts, and $count_history (optional)
require_once __DIR__ . '/icons.php';

$curr_tab = isset($active_tab) ? $active_tab : '';
$cnt_pending = isset($count_pending) ? (int)$count_pending : 0;
$cnt_claimed = isset($count_claimed) ? (int)$count_claimed : 0;
$cnt_complaints = isset($count_complaints) ? (int)$count_complaints : 0;
$cnt_history = isset($count_history) ? (int)$count_history : 0;
if (!isset($count_history) && isset($pdo, $agent_id) && !empty($_SESSION['user_id'])) {
    $stmtHistoryCount = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM agent_tasks
             WHERE agent_id = ? AND status = 'completed' AND task_type = 'verification')
            +
            (SELECT COUNT(*)
             FROM complaint_investigations ci
             INNER JOIN complaints c ON c.complaint_id = ci.complaint_id
             WHERE ci.field_agent_user_id = ?
               AND c.status IN ('resolved', 'upheld', 'dismissed', 'escalated'))
    ");
    $stmtHistoryCount->execute(array((int)$agent_id, (int)$_SESSION['user_id']));
    $cnt_history = (int)$stmtHistoryCount->fetchColumn();
}
?>
<nav class="fa-bottom-nav" aria-label="Mobile Navigation">
    <a href="dashboard.php?tab=overview" class="fa-bottom-nav-item <?php echo $curr_tab === 'overview' ? 'active' : ''; ?>" <?php echo $curr_tab === 'overview' ? 'aria-current="page"' : ''; ?>>
        <span class="fa-bottom-nav-icon-wrapper">
            <?php echo fa_icon('dashboard', '', 20); ?>
        </span>
        <span class="fa-bottom-nav-label">Dashboard</span>
    </a>

    <a href="dashboard.php?tab=pending" class="fa-bottom-nav-item <?php echo $curr_tab === 'pending' ? 'active' : ''; ?>" <?php echo $curr_tab === 'pending' ? 'aria-current="page"' : ''; ?>>
        <span class="fa-bottom-nav-icon-wrapper">
            <?php echo fa_icon('pin', '', 18); ?>
            <?php if ($cnt_pending > 0): ?>
                <span class="fa-bottom-badge"><?php echo $cnt_pending; ?></span>
            <?php endif; ?>
        </span>
        <span class="fa-bottom-nav-label">Pending</span>
    </a>

    <a href="dashboard.php?tab=claimed" class="fa-bottom-nav-item <?php echo $curr_tab === 'claimed' ? 'active' : ''; ?>" <?php echo $curr_tab === 'claimed' ? 'aria-current="page"' : ''; ?>>
        <span class="fa-bottom-nav-icon-wrapper">
            <?php echo fa_icon('clipboard', '', 18); ?>
            <?php if ($cnt_claimed > 0): ?>
                <span class="fa-bottom-badge"><?php echo $cnt_claimed; ?></span>
            <?php endif; ?>
        </span>
        <span class="fa-bottom-nav-label">Claimed</span>
    </a>

    <a href="dashboard.php?tab=complaints" class="fa-bottom-nav-item <?php echo $curr_tab === 'complaints' ? 'active' : ''; ?>" <?php echo $curr_tab === 'complaints' ? 'aria-current="page"' : ''; ?>>
        <span class="fa-bottom-nav-icon-wrapper">
            <?php echo fa_icon('siren', '', 18); ?>
            <?php if ($cnt_complaints > 0): ?>
                <span class="fa-bottom-badge badge-danger"><?php echo $cnt_complaints; ?></span>
            <?php endif; ?>
        </span>
        <span class="fa-bottom-nav-label">Disputes</span>
    </a>

    <a href="dashboard.php?tab=history" class="fa-bottom-nav-item <?php echo $curr_tab === 'history' ? 'active' : ''; ?>" <?php echo $curr_tab === 'history' ? 'aria-current="page"' : ''; ?>>
        <span class="fa-bottom-nav-icon-wrapper">
            <?php echo fa_icon('clock', '', 18); ?>
            <?php if ($cnt_history > 0): ?>
                <span class="fa-bottom-badge"><?php echo $cnt_history; ?></span>
            <?php endif; ?>
        </span>
        <span class="fa-bottom-nav-label">History</span>
    </a>
</nav>
