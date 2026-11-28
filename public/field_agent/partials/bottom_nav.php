<?php
// Partial: bottom_nav.php
// Fixed mobile bottom tab navigation bar for Field Agent mobile / tablet experience
// Expects: $active_tab (optional), task counts, and $count_history (optional)
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/agent_nav_data.php';

$curr_tab = isset($active_tab) ? $active_tab : '';
$mobile_counts = fa_resolve_nav_counts(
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
$mobile_nav_items = fa_get_nav_items($mobile_counts);
?>
<nav class="fa-bottom-nav" aria-label="Mobile Navigation">
    <?php foreach ($mobile_nav_items as $item): ?>
        <?php $is_active = ($curr_tab === $item['tab']); ?>
        <a href="dashboard.php?tab=<?php echo $item['tab']; ?>" class="fa-bottom-nav-item <?php echo $is_active ? 'active' : ''; ?>" <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
            <span class="fa-bottom-nav-icon-wrapper">
                <?php echo fa_icon($item['mobile_icon'], '', $item['mobile_icon_size']); ?>
                <?php if ($item['count'] !== null && $item['count'] > 0): ?>
                    <span class="fa-bottom-badge <?php echo $item['mobile_badge_class']; ?>"><?php echo (int)$item['count']; ?></span>
                <?php endif; ?>
            </span>
            <span class="fa-bottom-nav-label"><?php echo htmlspecialchars($item['mobile_label']); ?></span>
        </a>
    <?php endforeach; ?>
</nav>
