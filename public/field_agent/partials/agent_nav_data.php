<?php
// ============================================================
// Partial: agent_nav_data.php
// Single source of truth for Field Agent navigation items & badge counts
// shared by _dashboard_sidebar.php (Web) and bottom_nav.php (Mobile).
// ============================================================

if (!function_exists('fa_resolve_nav_counts')) {
    function fa_resolve_nav_counts($pdo = null, $agent_id = null, $user_id = null, $city = null, $overrides = array()) {
        $counts = array(
            'pending'    => isset($overrides['pending'])    ? $overrides['pending']    : null,
            'claimed'    => isset($overrides['claimed'])    ? $overrides['claimed']    : null,
            'complaints' => isset($overrides['complaints']) ? $overrides['complaints'] : null,
            'completed'  => isset($overrides['completed'])  ? $overrides['completed']  : null,
            'history'    => isset($overrides['history'])    ? $overrides['history']    : null,
        );

        $needs_query = ($counts['pending'] === null || $counts['claimed'] === null || $counts['complaints'] === null || $counts['completed'] === null || $counts['history'] === null);

        if ($needs_query && $pdo && !empty($agent_id) && !empty($user_id)) {
            $aid = (int)$agent_id;
            $uid = (int)$user_id;

            if ($counts['pending'] === null && !empty($city)) {
                $stmtP = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM agent_tasks t
                    INNER JOIN properties p ON t.property_id = p.property_id
                    WHERE t.agent_id IS NULL
                      AND t.status = 'pending'
                      AND t.task_type = 'verification'
                      AND p.city = ?
                ");
                $stmtP->execute(array($city));
                $counts['pending'] = (int)$stmtP->fetchColumn();
            }

            if ($counts['claimed'] === null) {
                $stmtCl = $pdo->prepare("
                    SELECT COUNT(*) FROM agent_tasks
                    WHERE agent_id = ? AND status = 'in_progress' AND task_type = 'verification'
                ");
                $stmtCl->execute(array($aid));
                $counts['claimed'] = (int)$stmtCl->fetchColumn();
            }

            if ($counts['complaints'] === null) {
                $stmtCp = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM complaint_investigations ci
                    INNER JOIN complaints c ON c.complaint_id = ci.complaint_id
                    WHERE ci.field_agent_user_id = ?
                      AND c.status IN ('assigned', 'under_investigation')
                ");
                $stmtCp->execute(array($uid));
                $counts['complaints'] = (int)$stmtCp->fetchColumn();
            }

            if ($counts['completed'] === null) {
                $stmtCo = $pdo->prepare("
                    SELECT COUNT(*) FROM agent_tasks
                    WHERE agent_id = ? AND status = 'completed' AND task_type = 'verification'
                ");
                $stmtCo->execute(array($aid));
                $counts['completed'] = (int)$stmtCo->fetchColumn();
            }

            if ($counts['history'] === null) {
                $stmtCc = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM complaint_investigations ci
                    INNER JOIN complaints c ON c.complaint_id = ci.complaint_id
                    WHERE ci.field_agent_user_id = ?
                      AND c.status IN ('resolved', 'upheld', 'dismissed', 'escalated')
                ");
                $stmtCc->execute(array($uid));
                $counts['history'] = (int)$counts['completed'] + (int)$stmtCc->fetchColumn();
            }
        }

        foreach ($counts as $k => $v) {
            $counts[$k] = $v !== null ? (int)$v : 0;
        }

        return $counts;
    }
}

if (!function_exists('fa_get_nav_items')) {
    function fa_get_nav_items($counts) {
        return array(
            array(
                'tab'                => 'overview',
                'web_label'          => 'Dashboard',
                'mobile_label'       => 'Dashboard',
                'web_icon'           => 'dashboard',
                'mobile_icon'        => 'dashboard',
                'web_icon_size'      => 15,
                'mobile_icon_size'   => 20,
                'count'              => null,
                'web_badge_class'    => '',
                'mobile_badge_class' => '',
            ),
            array(
                'tab'                => 'pending',
                'web_label'          => 'Pending Pool',
                'mobile_label'       => 'Pending',
                'web_icon'           => 'pin',
                'mobile_icon'        => 'pin',
                'web_icon_size'      => 14,
                'mobile_icon_size'   => 18,
                'count'              => isset($counts['pending']) ? (int)$counts['pending'] : 0,
                'web_badge_class'    => '',
                'mobile_badge_class' => '',
            ),
            array(
                'tab'                => 'claimed',
                'web_label'          => 'Claimed Tasks',
                'mobile_label'       => 'Claimed',
                'web_icon'           => 'clipboard',
                'mobile_icon'        => 'clipboard',
                'web_icon_size'      => 14,
                'mobile_icon_size'   => 18,
                'count'              => isset($counts['claimed']) ? (int)$counts['claimed'] : 0,
                'web_badge_class'    => '',
                'mobile_badge_class' => '',
            ),
            array(
                'tab'                => 'complaints',
                'web_label'          => 'Complaints',
                'mobile_label'       => 'Disputes',
                'web_icon'           => 'siren',
                'mobile_icon'        => 'siren',
                'web_icon_size'      => 14,
                'mobile_icon_size'   => 18,
                'count'              => isset($counts['complaints']) ? (int)$counts['complaints'] : 0,
                'web_badge_class'    => 'complaint',
                'mobile_badge_class' => 'badge-danger',
            ),
            array(
                'tab'                => 'history',
                'web_label'          => 'Completed History',
                'mobile_label'       => 'History',
                'web_icon'           => 'check-circle',
                'mobile_icon'        => 'clock',
                'web_icon_size'      => 14,
                'mobile_icon_size'   => 18,
                'count'              => isset($counts['history']) ? (int)$counts['history'] : 0,
                'web_badge_class'    => '',
                'mobile_badge_class' => '',
            ),
        );
    }
}
