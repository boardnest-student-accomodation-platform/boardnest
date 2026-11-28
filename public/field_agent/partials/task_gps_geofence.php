<?php
// Partial: task_gps_geofence.php
// GPS Geofence Presence Match card
// Supports both verification tasks ($task) and complaint investigations ($complaint)

$is_complaint_mode = isset($complaint_id) && $complaint_id > 0 && isset($complaint);
$geo_sess_key = $is_complaint_mode ? ('geofence_passed_comp_' . $complaint_id) : ('geofence_passed_' . $task_id);
$geo_lat = $is_complaint_mode ? (float)$complaint['latitude'] : (float)(isset($task['latitude']) ? $task['latitude'] : 0);
$geo_lng = $is_complaint_mode ? (float)$complaint['longitude'] : (float)(isset($task['longitude']) ? $task['longitude'] : 0);
$unlock_title = $is_complaint_mode ? "Investigation Form Unlocked" : "Verification Form Unlocked";
$lock_title = fa_icon('lock', '', 14) . ' ' . ($is_complaint_mode ? "Investigation Form Locked" : "Checklist Locked");
$geo_authorization = isset($_SESSION[$geo_sess_key]) ? $_SESSION[$geo_sess_key] : null;
$geo_is_valid = is_array($geo_authorization)
    && isset($geo_authorization['expires'])
    && time() <= (int)$geo_authorization['expires'];
if (!$geo_is_valid) {
    unset($_SESSION[$geo_sess_key]);
}
?>
<div class="details-card">
    <div class="section-label">GPS Geofence Presence Match</div>
    <p class="fa-geofence-desc">
        <?php if (!$is_complaint_mode && (empty($task['latitude']) || (float)$task['latitude'] == 0)): ?>
            The landlord provided a Google Maps location link. Tap below on-site to capture verified device coordinates and anchor the property location.
        <?php else: ?>
            You must be physically present at the property (within 100m) to unlock the <?php echo $is_complaint_mode ? 'dispute investigation form' : 'verification checklist'; ?>.
        <?php endif; ?>
    </p>

    <?php if ($geo_is_valid): ?>
        <div class="geofence-box-custom unlocked">
            <div class="fa-geofence-status-ok"><?php echo fa_icon('check-circle', '', 16, '#0f5132'); ?> GPS Geofence Verified</div>
            <div class="fa-geofence-status-text-ok">Device location matches property coordinates (within 100m). <?php echo $unlock_title; ?>.</div>
        </div>
    <?php else: ?>
        <div class="geofence-box-custom locked" id="geofenceBox">
            <div class="fa-geofence-status-fail" id="geofenceStatus"><?php echo $lock_title; ?></div>
            <div class="fa-geofence-status-text-fail" id="geofenceDesc">Click button below to capture device GPS location.</div>
            <div class="fa-geofence-actions fa-geofence-actions-flex">
                <button type="button" class="btn-camera-capture" id="btnVerifyGPS" onclick="verifyGPSLocation()"><?php echo (!$is_complaint_mode && (empty($task['latitude']) || (float)$task['latitude'] == 0)) ? 'Capture On-Site GPS Location' : 'Verify My GPS Location'; ?></button>
                <button type="button" class="btn-camera-capture fa-demo-gps-btn" id="btnDemoGPS" onclick="simulateGPSMatch()">Demo: Verify GPS (Presentation)</button>
            </div>
        </div>

        <form id="geofenceSuccessForm" action="actions/update_task.php" method="POST" class="hidden">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <?php if ($is_complaint_mode): ?>
                <input type="hidden" name="complaint_id" value="<?php echo $complaint_id; ?>">
            <?php else: ?>
                <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
            <?php endif; ?>
            <input type="hidden" name="action_type" value="verify_geofence">
            <input type="hidden" name="verified_lat" id="verifiedLat" value="">
            <input type="hidden" name="verified_lng" id="verifiedLng" value="">
        </form>
    <?php endif; ?>
</div>

<!-- GPS coordinates injected for field_agent.js -->
<script>
    var propLat       = <?php echo $geo_lat; ?>;
    var propLng       = <?php echo $geo_lng; ?>;
    var hasPropCoords = <?php echo ($geo_lat != 0 && $geo_lng != 0) ? 'true' : 'false'; ?>;
    var taskId        = <?php echo (int)$task_id; ?>;
    var complaintId   = <?php echo (int)$complaint_id; ?>;
</script>
