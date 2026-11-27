<?php
// Partial: task_property_sidebar.php
// Left sticky column: property specs, GPS, landlord photos, registered rooms
// Expects: $task (array), $rooms (array)
?>

<!-- Property Details Card -->
<div class="details-card">
    <div class="fa-sidebar-header">
        <span class="badge-pill-status <?php echo $task['status'] === 'completed' ? 'badge-verified-match' : 'badge-discrepancy-found'; ?>">
            <?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($task['status']))); ?>
        </span>
        <span class="fa-sidebar-date">Assigned: <?php echo date('M d, Y', strtotime($task['created_at'])); ?></span>
    </div>
    <div class="fa-sidebar-title-row">
        <h1 class="details-title"><?php echo htmlspecialchars(!empty($task['title']) ? $task['title'] : 'Verification #VT-' . $task['task_id']); ?></h1>
        <span class="fa-sidebar-task-code">#VT-<?php echo $task['task_id']; ?></span>
    </div>
    <p class="details-subtitle"><?php echo fa_icon('pin', '', 14); ?> <?php echo htmlspecialchars($task['address']); ?><?php if (!empty($task['city'])) echo ', ' . htmlspecialchars($task['city']); ?></p>

    <div class="section-label">Property Specifications</div>
    <div class="spec-grid">
        <div>
            <span class="spec-label">Property Type</span>
            <span class="spec-value"><?php echo htmlspecialchars(!empty($task['structural_type']) ? ucfirst(str_replace('_', ' ', $task['structural_type'])) : 'Apartment'); ?></span>
        </div>
        <div>
            <span class="spec-label">City / Region</span>
            <span class="spec-value"><?php echo htmlspecialchars(!empty($task['city']) ? $task['city'] : 'Colombo'); ?></span>
        </div>
        <div>
            <span class="spec-label">Facilities Provided</span>
            <span class="spec-value"><?php echo htmlspecialchars(!empty($task['facilities']) ? $task['facilities'] : 'None listed'); ?></span>
        </div>
        <div>
            <span class="spec-label">Google Maps</span>
            <?php 
            $maps_href = !empty($task['maps_url']) ? $task['maps_url'] : (!empty($task['maps_link']) ? $task['maps_link'] : '');
            if (empty($maps_href) || $maps_href === '#') {
                if (!empty($task['latitude']) && !empty($task['longitude'])) {
                    $maps_href = 'https://www.google.com/maps?q=' . urlencode($task['latitude'] . ',' . $task['longitude']);
                } else {
                    $maps_href = '#';
                }
            }
            ?>
            <?php if ($maps_href !== '#'): ?>
                <a href="<?php echo htmlspecialchars($maps_href); ?>" target="_blank" rel="noopener noreferrer"
                   class="fa-sidebar-link">Open Maps ↗</a>
            <?php else: ?>
                <span class="spec-value fa-spec-not-provided">Not provided</span>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $landlord_listing_photos = array();
    if (!empty($property_photos) && is_array($property_photos)) {
        foreach ($property_photos as $p) {
            $cap = !empty($p['caption']) ? $p['caption'] : (!empty($p['is_primary']) ? 'Primary Photo' : 'Listing Photo #' . $p['photo_id']);
            $raw_src = $p['file_path'];
            if (preg_match('#^https?://#', $raw_src)) {
                $src = $raw_src;
            } else {
                $trimmed = ltrim($raw_src, '/');
                if (strpos($trimmed, 'boardnest/') === 0) {
                    $src = '/' . $trimmed;
                } elseif (strpos($trimmed, 'public/') === 0) {
                    $src = '/boardnest/' . $trimmed;
                } else {
                    $src = '/boardnest/public/' . $trimmed;
                }
            }
            $landlord_listing_photos[] = array(
                'id'         => $p['photo_id'],
                'title'      => $cap,
                'src'        => $src,
                'is_primary' => !empty($p['is_primary'])
            );
        }
    }

    ?>
    <?php if (!empty($landlord_listing_photos)): ?>
        <script>
            window.landlordPhotoIds = <?php echo json_encode(array_map('intval', array_column($landlord_listing_photos, 'id'))); ?>;
        </script>
        <div class="fa-sidebar-photo-header">
            <div class="section-label fa-m-0">Landlord Listing Photos (<?php echo count($landlord_listing_photos); ?>)</div>
            <span id="landlordPhotosStatus" class="fa-sidebar-photo-status fa-sidebar-photo-status-default">
                0 of <?php echo count($landlord_listing_photos); ?> Photos Verified (0%)
            </span>
        </div>

        <div class="fa-sidebar-photo-grid">
            <?php foreach ($landlord_listing_photos as $lp): ?>
            <div class="fa-sidebar-photo-card" id="landlord_photo_card_<?php echo $lp['id']; ?>">
                <img src="<?php echo htmlspecialchars($lp['src']); ?>"
                     alt="Landlord Photo <?php echo $lp['id']; ?>"
                     onclick="openPhotoModal('<?php echo htmlspecialchars($lp['src']); ?>','<?php echo htmlspecialchars($lp['title']); ?>')"
                     class="fa-sidebar-photo-img">
                <div class="fa-sidebar-photo-footer">
                    <span class="fa-sidebar-photo-title">
                        <?php if (!empty($lp['is_primary'])): ?>
                            <span class="fa-photo-primary-badge">Cover</span>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($lp['title']); ?>
                    </span>
                    <?php if ($task['status'] === 'completed'): ?>
                        <span class="fa-sidebar-photo-badge">
                            <?php echo fa_icon('check', '', 12); ?> Photo Verified
                        </span>
                    <?php else: ?>
                        <div class="fa-sidebar-photo-actions">
                            <button type="button" class="fa-photo-action-btn btn-match"
                                    id="photo_verify_btn_<?php echo $lp['id']; ?>"
                                    onclick="setLandlordPhotoStatus(<?php echo $lp['id']; ?>, true)"
                                    title="Mark Photo Verified Match">
                                <?php echo fa_icon('check', '', 11); ?> Verify
                            </button>
                            <button type="button" class="fa-photo-action-btn btn-issue"
                                    id="photo_discrepancy_btn_<?php echo $lp['id']; ?>"
                                    onclick="setLandlordPhotoStatus(<?php echo $lp['id']; ?>, false)"
                                    title="Flag Photo Discrepancy / Issue">
                                <?php echo fa_icon('x', '', 11); ?> Issue
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <script>
            window.landlordPhotoIds = [];
        </script>
        <div class="fa-sidebar-photo-header">
            <div class="section-label fa-m-0">Landlord Listing Photos (0)</div>
        </div>
        <div class="fa-sidebar-empty-photos">
            <?php echo fa_icon('camera', '', 20, '#A4856D'); ?>
            <p>No listing photos uploaded by the landlord yet.</p>
        </div>
    <?php endif; ?>

    <div class="section-label fa-mt-16">Registered Student Rooms (<?php echo count($rooms); ?>)</div>
    <?php foreach ($rooms as $room): 
        $r_label  = !empty($room['room_label']) ? $room['room_label'] : (ucfirst($room['room_type']) . ' Room');
        $r_type   = ucfirst($room['room_type']);
        $r_cap    = !empty($room['slot_capacity']) ? $room['slot_capacity'] : (!empty($room['slot_cap']) ? $room['slot_cap'] : 1);
        $r_dep    = !empty($room['security_deposit']) ? $room['security_deposit'] : (!empty($room['deposit']) ? $room['deposit'] : 0);
        $r_furn   = !empty($room['furnishing']) ? ucwords(str_replace('_', ' ', $room['furnishing'])) : 'Furnished';
        $r_bath   = !empty($room['bathroom_access']) ? ucfirst($room['bathroom_access']) : (!empty($room['bathroom_type']) ? ucfirst($room['bathroom_type']) : 'Shared');
        $r_wifi   = (!empty($room['wifi_available']) || !empty($room['wifi'])) ? 'Yes' : 'No';
        $r_gender = !empty($room['gender_pref']) ? ($room['gender_pref'] === 'female' ? 'Girls Only' : ($room['gender_pref'] === 'male' ? 'Boys Only' : 'Any Gender')) : '';
    ?>
    <div class="room-card-custom">
        <div class="fa-sidebar-room-header">
            <div>
                <span class="fa-sidebar-room-title"><?php echo htmlspecialchars($r_label); ?></span>
                <span class="fa-sidebar-room-subtitle"><?php echo htmlspecialchars($r_type); ?> · Cap: <?php echo htmlspecialchars($r_cap); ?></span>
            </div>
            <span class="fa-sidebar-room-price">LKR <?php echo number_format($room['price'], 2); ?>/mo</span>
        </div>
        <div class="fa-sidebar-room-tags">
            <span class="fa-room-tag"><?php echo htmlspecialchars($r_furn); ?></span>
            <span class="fa-room-tag">Bath: <?php echo htmlspecialchars($r_bath); ?></span>
            <span class="fa-room-tag">Wi-Fi: <?php echo htmlspecialchars($r_wifi); ?></span>
            <?php if (!empty($r_gender)): ?>
                <span class="fa-room-tag gender"><?php echo htmlspecialchars($r_gender); ?></span>
            <?php endif; ?>
            <?php if (!empty($room['partial_occupancy']) || !empty($room['partial_occupancy_allowed'])): ?>
                <span class="fa-room-tag partial">Partial Allowed</span>
            <?php endif; ?>
        </div>
        <div class="fa-sidebar-room-specs">
            <div>Deposit: LKR <?php echo number_format($r_dep); ?></div>
            <div>Bath: <?php echo htmlspecialchars($r_bath); ?></div>
            <div>Wi-Fi: <?php echo htmlspecialchars($r_wifi); ?></div>
            <?php if (!empty($room['house_rules'])): ?>
                <div class="fa-room-rules-note" title="<?php echo htmlspecialchars($room['house_rules']); ?>">
                    <strong>Rules:</strong> <?php echo htmlspecialchars(mb_strimwidth($room['house_rules'], 0, 70, '...')); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (!empty($property_facilities)): ?>
        <div class="section-label fa-mt-16">Surrounding Facilities (<?php echo count($property_facilities); ?>)</div>
        <div class="fa-sidebar-facilities-list">
            <?php foreach ($property_facilities as $pf): 
                $fac_type_lbl = ucwords(str_replace('_', ' ', $pf['facility_type']));
                $fac_dist     = !empty($pf['distance_meters']) ? intval($pf['distance_meters']) . 'm' : '';
                $fac_status   = !empty($pf['verification_status']) ? $pf['verification_status'] : 'pending';
            ?>
                <div class="fa-sidebar-facility-item">
                    <div class="fa-fac-info">
                        <span class="fa-fac-name"><?php echo htmlspecialchars($pf['facility_name']); ?></span>
                        <span class="fa-fac-meta"><?php echo htmlspecialchars($fac_type_lbl); ?><?php if ($fac_dist !== '') echo ' · ' . htmlspecialchars($fac_dist); ?></span>
                    </div>
                    <span class="fa-fac-status-badge <?php echo htmlspecialchars($fac_status); ?>">
                        <?php echo htmlspecialchars(ucfirst($fac_status)); ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
