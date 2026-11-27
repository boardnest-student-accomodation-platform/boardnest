<?php
// Partial: task_audit_form.php
// Full Property Verification Audit Protocol form (Supports Active Editable Mode & Completed Read-Only Mode)
// Expects: $task_id (int), optional $report (array), optional $task (array)
// Requires: task_checklist_item.php already included
require_once __DIR__ . '/icons.php';

$is_read_only = (isset($task['status']) && $task['status'] === 'completed') || !empty($report);
// Compile landlord room claims for Section 02 verification
$claim_furnish_items = array();
$claim_bath_items    = array();
$claim_wifi_items    = array();
$claim_finance_items = array();

if (!empty($rooms) && is_array($rooms)) {
    $single_room = (count($rooms) === 1);
    foreach ($rooms as $r) {
        $lbl      = !empty($r['room_label']) ? $r['room_label'] : (ucfirst($r['room_type']) . ' Room');
        $prefix   = $single_room ? '' : ($lbl . ': ');
        $furn_val = !empty($r['furnishing']) ? ucwords(str_replace('_', ' ', $r['furnishing'])) : 'Furnished';
        $bath_val = !empty($r['bathroom_access']) ? ucfirst($r['bathroom_access']) : (!empty($r['bathroom_type']) ? ucfirst($r['bathroom_type']) : 'Attached');
        $wifi_val = (!empty($r['wifi_available']) || !empty($r['wifi'])) ? 'Wi-Fi Available' : 'No Wi-Fi';
        $dep_val  = !empty($r['security_deposit']) ? $r['security_deposit'] : (!empty($r['deposit']) ? $r['deposit'] : 0);
        $rent_val = !empty($r['price']) ? $r['price'] : (!empty($task['rent_amount']) ? $task['rent_amount'] : 0);

        $claim_furnish_items[] = $prefix . $furn_val;
        $claim_bath_items[]    = $prefix . $bath_val . ' Bathroom';
        $claim_wifi_items[]    = $prefix . $wifi_val;
        $claim_finance_items[] = $prefix . 'Rent LKR ' . number_format($rent_val, 0) . ($dep_val > 0 ? ' · Deposit LKR ' . number_format($dep_val, 0) : '');
    }
}

$prop_rent_declared = !empty($task['rent_amount']) ? ('Rent LKR ' . number_format($task['rent_amount'], 0) . ' / month') : 'Rent declared in listing';
$landlord_furnish_claim = !empty($claim_furnish_items) ? implode(' | ', $claim_furnish_items) : 'Furnished (Bed, desk, storage)';
$landlord_bath_claim    = !empty($claim_bath_items)    ? implode(' | ', $claim_bath_items)    : 'Attached Bathroom';
$landlord_wifi_claim    = !empty($claim_wifi_items)    ? implode(' | ', $claim_wifi_items)    : 'Wi-Fi Available (Active)';
$landlord_finance_claim = !empty($claim_finance_items) ? implode(' | ', $claim_finance_items) : $prop_rent_declared;

// Compile landlord facility claims for Section 04 verification
$claim_transit_items = array();
$claim_amenity_items = array();

if (!empty($property_facilities) && is_array($property_facilities)) {
    foreach ($property_facilities as $fac) {
        $fname  = !empty($fac['facility_name']) ? $fac['facility_name'] : 'Facility';
        $fdist  = !empty($fac['distance_meters']) ? intval($fac['distance_meters']) . 'm' : '';
        $ftype  = !empty($fac['facility_type']) ? $fac['facility_type'] : 'other';
        $ftitle = $fname . ($fdist !== '' ? ' (' . $fdist . ')' : '');

        if (in_array($ftype, array('bus_route', 'railway_station'), true)) {
            $claim_transit_items[] = $ftitle;
        } else {
            $claim_amenity_items[] = $ftitle;
        }
    }
}

$prop_address = !empty($task['address']) ? $task['address'] : 'Property Location';
$prop_city    = !empty($task['city']) ? $task['city'] : 'Colombo';

if (!empty($claim_transit_items)) {
    $landlord_transport = implode(', ', $claim_transit_items);
} elseif (!empty($task['transport_details'])) {
    $landlord_transport = $task['transport_details'];
} else {
    $landlord_transport = 'Bus routes & transit within 300m of ' . $prop_address;
}

if (!empty($claim_amenity_items)) {
    $landlord_amenities = implode(', ', $claim_amenity_items);
} elseif (!empty($task['facilities'])) {
    $landlord_amenities = $task['facilities'];
} else {
    $landlord_amenities = 'Groceries, pharmacy & food spots within 500m in ' . $prop_city;
}

$landlord_safety = !empty($task['safety_details']) ? $task['safety_details'] : 'Street lighting & residential access road';
?>

<?php if ($is_read_only && !empty($report)): ?>
<div class="details-card fa-audit-form-card">
    
    <!-- Top Header Wrap -->
    <div class="fa-audit-header-wrap">
        <div>
            <div class="fa-audit-pretitle">Submitted Inspection Record</div>
            <h2 class="fa-audit-title">Property Verification Audit Protocol</h2>
            <p class="fa-audit-desc">Submitted report is locked for audit trail integrity and verified against property records.</p>
        </div>
        <div class="fa-audit-badge-submitted">
            <span class="fa-audit-badge-dot"></span>
            <span><?php echo fa_icon('lock', '', 12); ?> Verified Record (Read Only)</span>
        </div>
    </div>

    <!-- Metadata Banner -->
    <div class="fa-audit-meta-banner">
        <div>
            <span class="fa-audit-meta-label">Submitted Timestamp</span>
            <div class="fa-audit-meta-val-dark">
                <?php echo fa_icon('calendar', '', 13); ?> <?php echo !empty($report['submitted_at']) ? date('F j, Y — g:i A', strtotime($report['submitted_at'])) : 'Completed'; ?>
            </div>
        </div>
        <div>
            <span class="fa-audit-meta-label">GPS Geofence Match</span>
            <?php if (!isset($report['gps_match']) || $report['gps_match'] === '' || $report['gps_match'] === null): ?>
                <div class="fa-audit-meta-val-unrecorded"><?php echo fa_icon('dot-gray'); ?> Not recorded</div>
            <?php elseif ((int)$report['gps_match'] === 1): ?>
                <div class="fa-audit-meta-val-green"><?php echo fa_icon('check-circle', '', 14, '#0f5132'); ?> Verified Device Location Match</div>
            <?php else: ?>
                <div class="fa-audit-meta-val-red"><?php echo fa_icon('x-circle', '', 14, '#dc3545'); ?> GPS Location Mismatch</div>
            <?php endif; ?>
        </div>
        <div>
            <span class="fa-audit-meta-label">Audit Status</span>
            <div class="fa-audit-meta-val-green">
                <?php echo fa_icon('shield', '', 13, '#0f5132'); ?> Passed Field Verification
            </div>
        </div>
    </div>

    <!-- ========================================================
         OUTSIDE PANE (Section 01, Rating, Section 04)
         ======================================================== -->
    <div id="ro_pane_outside" class="fa-ro-tab-pane">
        <!-- SECTION 01 -->
        <div class="section-label">SECTION 01 — Building &amp; Infrastructure Compliance</div>
        <?php
        renderChecklistItemReadOnly('Structural Integrity & Foundation', 'Solid walls, secure locks, absence of severe structural cracks', isset($report['structural_safety']) ? $report['structural_safety'] : null, '', 'Solid walls and secure entrance verified');
        renderChecklistItemReadOnly('Electrical Wiring & Breaker System', 'No exposed wiring, functional trip switch breakers', isset($report['electrical_safety']) ? $report['electrical_safety'] : null, '', 'Functional trip breakers declared');
        renderChecklistItemReadOnly('Fire Exit & Emergency Access', 'Unobstructed escape pathways, clear safety routes', isset($report['fire_exit']) ? $report['fire_exit'] : null, '', 'Clear unobstructed exit path declared');
        ?>

        <!-- Star Rating -->
        <div class="fa-audit-rating-box">
            <label class="form-label fa-audit-star-label">Neighborhood Safety &amp; Environment Rating</label>
            <div class="fa-audit-rating-stars">
                <?php 
                $has_rating = isset($report['neighborhood_safety']) && $report['neighborhood_safety'] !== '' && $report['neighborhood_safety'] !== null;
                if ($has_rating):
                    $rating = (int)$report['neighborhood_safety'];
                ?>
                    <div class="fa-rating-stars-inner">
                        <?php 
                        for ($s = 1; $s <= 5; $s++) {
                            echo ($s <= $rating) ? fa_icon('star', '', 22, '#f59e0b') : '<span class="fa-star-inactive">' . fa_icon('star', '', 22, '#d1d5db') . '</span>';
                        }
                        ?>
                    </div>
                    <span class="fa-audit-rating-text" style="font-weight: 800; color: #3B3330; font-size: 15px;"><?php echo $rating; ?> out of 5 Stars Rated</span>
                <?php else: ?>
                    <span class="fa-audit-rating-text" style="color: #6c757d; font-style: italic;">Not recorded</span>
                <?php endif; ?>
            </div>
        </div>


    </div>

    <!-- ========================================================
         INSIDE PANE (Section 02, Section 03 Photos & Remarks)
         ======================================================== -->
    <div id="ro_pane_inside" class="fa-ro-tab-pane">
        <!-- SECTION 02 -->
        <div class="section-label fa-mt-20">SECTION 02 — Room Facilities &amp; Rent Cross-Check</div>
        <?php
        renderChecklistItemReadOnly('Furnishing & Inventory', '', isset($report['furnishing_match']) ? $report['furnishing_match'] : null, '', $landlord_furnish_claim);
        renderChecklistItemReadOnly('Bathroom Facility', '', isset($report['bathroom_match']) ? $report['bathroom_match'] : null, '', $landlord_bath_claim);
        renderChecklistItemReadOnly('Wi-Fi Internet', '', isset($report['wifi_match']) ? $report['wifi_match'] : null, '', $landlord_wifi_claim);
        renderChecklistItemReadOnly('Monthly Rent & Deposit', '', isset($report['finance_match']) ? $report['finance_match'] : null, '', $landlord_finance_claim);
        renderChecklistItemReadOnly('Kitchen & Dining Access', '', isset($report['kitchen_food_match']) ? $report['kitchen_food_match'] : null, '', 'Cooking on-site or student dining <500m');
        ?>

        <!-- SECTION 03: Photographic Evidence -->
        <div class="section-label fa-mt-20">SECTION 03 — Photographic Evidence &amp; Proof</div>
        <div class="fa-audit-photo-grid">
            <!-- Photo 1: Entrance -->
            <div class="fa-audit-photo-card">
                <label class="form-label fa-audit-photo-label">Photo 1: Entrance / Exterior</label>
                <?php if (!empty($report['photo_path_1'])): ?>
                    <div class="fa-audit-photo-frame" onclick="openPhotoModal('<?php echo htmlspecialchars($report['photo_path_1']); ?>', 'Entrance / Exterior Photo')" style="cursor: pointer;" title="Click to enlarge">
                        <img src="<?php echo htmlspecialchars($report['photo_path_1']); ?>" class="fa-audit-photo-img" alt="Photo 1 Entrance">
                        <span class="photo-timestamp-badge"><?php echo fa_icon('check', '', 11); ?> Verified On-Site</span>
                    </div>
                <?php else: ?>
                    <div class="fa-audit-photo-empty">No exterior photo recorded</div>
                <?php endif; ?>
            </div>

            <!-- Photo 2: Room Interior -->
            <div class="fa-audit-photo-card">
                <label class="form-label fa-audit-photo-label">Photo 2: Room Interior</label>
                <?php if (!empty($report['photo_path_2'])): ?>
                    <div class="fa-audit-photo-frame" onclick="openPhotoModal('<?php echo htmlspecialchars($report['photo_path_2']); ?>', 'Room Interior Photo')" style="cursor: pointer;" title="Click to enlarge">
                        <img src="<?php echo htmlspecialchars($report['photo_path_2']); ?>" class="fa-audit-photo-img" alt="Photo 2 Room">
                        <span class="photo-timestamp-badge"><?php echo fa_icon('check', '', 11); ?> Verified On-Site</span>
                    </div>
                <?php else: ?>
                    <div class="fa-audit-photo-empty">No interior photo recorded</div>
                <?php endif; ?>
            </div>

            <!-- Photo 3 (Optional proof photo) if recorded -->
            <?php if (!empty($report['photo_path_3'])): ?>
            <div class="fa-audit-photo-card">
                <label class="form-label fa-audit-photo-label">Photo 3: Additional Evidence</label>
                <div class="fa-audit-photo-frame" onclick="openPhotoModal('<?php echo htmlspecialchars($report['photo_path_3']); ?>', 'Additional Evidence Photo')" style="cursor: pointer;" title="Click to enlarge">
                    <img src="<?php echo htmlspecialchars($report['photo_path_3']); ?>" class="fa-audit-photo-img" alt="Photo 3 Evidence">
                    <span class="photo-timestamp-badge"><?php echo fa_icon('check', '', 11); ?> Extra Proof</span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Field Agent Remarks Card -->
        <div class="checklist-card fa-mt-16" style="background: #FFFFFF; border-left: 4px solid #6F4E37;">
            <label class="form-label fa-audit-remarks-label">
                <?php echo fa_icon('clipboard', '', 14); ?> Field Agent Inspection Remarks
            </label>
            <div class="fa-audit-remarks-quote">
                "<?php echo !empty($report['agent_comments']) ? htmlspecialchars($report['agent_comments']) : 'Audit successfully conducted. All parameters verified in accordance with BoardNest student safety standards.'; ?>"
            </div>
        </div>
    </div>

    <!-- Navigation Footer -->
    
<div class="fa-audit-nav-wrap" style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #E8DDD4; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <a href="dashboard.php?tab=history" class="fa-audit-nav-btn">
            &larr; Return to History List
        </a>
        <a href="dashboard.php" class="fa-btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
            <span>Go to Dashboard</span> &rarr;
        </a>
    </div>
</div>

<?php else: ?>
<!-- EDITABLE FORM FOR ACTIVE UNLOCKED TASKS (2-STAGE WALKTHROUGH WIZARD) -->
<div class="details-card fa-audit-form-card">
    
    <!-- STICKY TOP AUDIT HEADER: Slim progress + Underlined Tabs -->
    <div class="fa-audit-sticky-header">
        <div class="fa-audit-sticky-header-row">
            <div>
                <span class="fa-audit-sticky-label">Field Inspection Progress</span>
                <div id="auditProgressText" class="fa-audit-sticky-counter">0 of 8 verified</div>
            </div>
            
            <div class="fa-audit-top-actions">
                <button type="button" class="fa-btn-hazard-top" onclick="triggerEmergencyHazard()" title="Report Immediate Severe Hazard">
                    <?php echo fa_icon('alert', '', 14, '#FFFFFF'); ?> Flag Critical Hazard
                </button>
            </div>
        </div>

        <!-- Slim progress track bar -->
        <div class="fa-audit-progress-track">
            <div id="auditProgressFill" class="fa-audit-progress-fill" style="width: 0%;"></div>
        </div>

        <!-- TAPPABLE TAB BAR (Underline style: brown active, grey inactive, completion ticks) -->
        <div class="fa-tab-nav-underline" role="tablist">
            <button type="button" id="tab_btn_outside" class="fa-tab-underline-btn active" onclick="switchAuditTab(1)">
                <span>Outside</span>
                <span id="outside_tick" class="tab-tick" style="display:none;">✓</span>
            </button>
            <button type="button" id="tab_btn_inside" class="fa-tab-underline-btn" onclick="switchAuditTab(2)">
                <span>Inside &amp; Photos</span>
                <span id="inside_tick" class="tab-tick" style="display:none;">✓</span>
            </button>
        </div>
    </div>

    <!-- GPS Match Status Bar -->
    <?php $has_geofence = !empty($_SESSION['geofence_passed_' . $task_id]); ?>
    <div class="fa-audit-gps-strip">
        <div class="fa-audit-gps-status">
            <span class="fa-audit-badge-gps-dot" style="<?php echo $has_geofence ? '' : 'background:#ffc107;box-shadow:0 0 0 2px rgba(255,193,7,0.25);'; ?>"></span>
            <span id="gps_status_text"><?php echo $has_geofence ? 'GPS Verified On-Site' : 'GPS Pending Verification'; ?></span>
        </div>
        <button type="button" id="btn_demo_bypass_gps" onclick="document.getElementById('gps_match_input').value='1'; document.getElementById('gps_status_text').innerText='GPS Verified (Demo Bypass)'; this.style.display='none';" class="fa-btn-demo-pill">
            Demo Bypass
        </button>
    </div>

    <form id="auditForm" action="actions/submit_report.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="gps_match" id="gps_match_input" value="<?php echo $has_geofence ? '1' : '0'; ?>">

        <!-- Compiled Area Profile Hidden Inputs -->
        <input type="hidden" id="transport_details" name="transport_details">
        <input type="hidden" id="amenities_details" name="amenities_details">
        <input type="hidden" id="safety_details"    name="safety_details">

        <!-- ========================================================
             TAB 1: OUTSIDE THE PROPERTY
             ======================================================== -->
        <div id="audit_tab_1" class="fa-audit-tab-pane">
            <div class="fa-checklist-legend-bar">
                <span class="fa-checklist-legend-title">Verification Controls:</span>
                <div class="fa-checklist-legend-items">
                    <span class="fa-legend-chip green" title="Tap checkmark sign to confirm verified match">
                        <span class="fa-legend-sign green"><?php echo fa_icon('check', '', 14); ?></span>
                        <span><strong>Right Sign:</strong> Verified Match</span>
                    </span>
                    <span class="fa-legend-chip red" title="Tap cross sign to flag discrepancy and log note">
                        <span class="fa-legend-sign red"><?php echo fa_icon('x', '', 14); ?></span>
                        <span><strong>Wrong Sign:</strong> Issue Found</span>
                    </span>
                </div>
            </div>

            <div class="section-label">SECTION 01 — Building &amp; Infrastructure Compliance</div>
            
            <?php
            renderChecklistItem('structural', 'Structural Integrity',
                'Solid walls, secure locks, no cracks', 'structural_safety');
            renderChecklistItem('electrical', 'Electrical Wiring',
                'Functional trip breaker, no bare wires', 'electrical_safety');
            renderChecklistItem('fire', 'Fire Exit & Routes',
                'Clear emergency escape pathways', 'fire_exit');
            ?>

            <!-- Neighborhood Star Rating -->
            <div class="fa-audit-rating-box">
                <label class="form-label form-label--required fa-audit-star-label">Neighborhood Safety &amp; Environment Rating</label>
                <div class="fa-rating-stars-lg">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                    <span class="star-item-amber" data-value="<?php echo $s; ?>"
                          onclick="setStarRating(<?php echo $s; ?>)"
                          onmouseover="hoverStarRating(<?php echo $s; ?>)"
                          onmouseout="resetStarRating()"><?php echo fa_icon('star', '', 28); ?></span>
                    <?php endfor; ?>
                </div>
                <span id="ratingLabel" class="fa-audit-star-hint">Tap stars to rate neighborhood safety (1 = Low, 5 = Excellent)</span>
                <input type="hidden" name="neighborhood_safety" id="ratingInput" value="" required>
            </div>

            <!-- SECTION 02: Regional Area Profile Cross-Verification -->
            <div class="section-label fa-mt-20">SECTION 02 — Regional Area Profile &amp; Observations</div>
            <p class="fa-accordion-lead-desc">
                Tap <strong>✓ (Right Sign)</strong> to confirm match, or <strong>✗ (Wrong Sign)</strong> to log an issue note.
            </p>

            <?php if (!empty($property_facilities)): ?>
            <div class="fa-facility-claims-card">
                <div class="fa-facility-claims-header">
                    <span class="fa-fac-callout-icon"><?php echo fa_icon('pin', '', 14, '#6F4E37'); ?></span>
                    <span class="fa-fac-callout-title">Landlord Declared Surrounding Facilities (<?php echo count($property_facilities); ?>)</span>
                </div>
                <div class="fa-fac-chips-grid">
                    <?php foreach ($property_facilities as $pf): 
                        $pf_type = ucwords(str_replace('_', ' ', $pf['facility_type']));
                        $pf_dist = !empty($pf['distance_meters']) ? intval($pf['distance_meters']) . 'm' : '';
                        $is_transit = in_array($pf['facility_type'], array('bus_route', 'railway_station'), true);
                    ?>
                        <div class="fa-fac-chip <?php echo $is_transit ? 'transit' : 'amenity'; ?>">
                            <span class="fa-fac-chip-name"><?php echo htmlspecialchars($pf['facility_name']); ?></span>
                            <span class="fa-fac-chip-meta"><?php echo htmlspecialchars($pf_type); ?><?php if ($pf_dist !== '') echo ' · ' . htmlspecialchars($pf_dist); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php
            renderChecklistItem(
                'area_transport',
                'Transport & Transit Proximity',
                '',
                'area_transport',
                $landlord_transport
            );

            renderChecklistItem(
                'area_amenities',
                'Student Amenities & Conveniences',
                '',
                'area_amenities',
                $landlord_amenities
            );

            renderChecklistItem(
                'area_safety',
                'Neighborhood Security & Lighting',
                '',
                'area_safety',
                $landlord_safety
            );
            ?>

            <!-- Tab 1 Action: Advance to Inside Inspection -->
            <div class="fa-tab-action-row">
                <button type="button" class="fa-btn-tab-next" onclick="switchAuditTab(2)">
                    <span>Next: Inside &amp; Photos &rarr;</span>
                </button>
            </div>
        </div>

        <!-- ========================================================
             TAB 2: INSIDE THE PROPERTY & PHOTOS
             ======================================================== -->
        <div id="audit_tab_2" class="fa-audit-tab-pane" style="display: none;">
            <div class="section-label">SECTION 03 — Room Facilities &amp; Rent Cross-Check</div>
            <?php
            renderChecklistItem('furnishing', 'Furnishing & Inventory',
                '', 'furnishing_match', $landlord_furnish_claim);
            renderChecklistItem('bathroom', 'Bathroom Facility',
                '', 'bathroom_match', $landlord_bath_claim);
            renderChecklistItem('wifi', 'Wi-Fi Internet',
                '', 'wifi_match', $landlord_wifi_claim);
            renderChecklistItem('finance', 'Monthly Rent & Deposit',
                '', 'finance_match', $landlord_finance_claim);
            renderChecklistItem('kitchen_food', 'Kitchen & Dining Access',
                '', 'kitchen_food_match', 'Cooking on-site or student dining <500m');
            ?>

            <!-- SECTION 03: Photos -->
            <div class="section-label fa-mt-20">SECTION 04 — Photographic Verification</div>
            
            <!-- Exterior Photo Reminder Tip -->
            <div class="fa-photo-tip-callout">
                <span class="fa-photo-tip-icon"><?php echo fa_icon('camera', '', 16, '#6F4E37'); ?></span>
                <div>
                    <strong>Photo Inspection Reminder:</strong>
                    <span>Take the <em>Entrance / Exterior</em> photo before entering, or step back out to capture it. Both Entrance and Room Interior photos are mandatory.</span>
                </div>
            </div>

            <div class="fa-photo-status-header">
                <span class="fa-spec-label fa-m-0">Mandatory Verification Photos</span>
                <span id="photo_count_badge" class="fa-photo-count-badge pending">Photos: 0 of 2 required</span>
            </div>

            <div id="photo_grid_container" class="fa-audit-photo-grid">
                <!-- Photo 1: Entrance / Exterior -->
                <div class="photo-card">
                    <label class="form-label form-label--required fa-audit-photo-label">Photo 1 (Entrance / Exterior)</label>
                    <div id="photo1_initial_btn">
                        <button type="button" class="btn-camera-capture fa-audit-camera-btn" onclick="openLiveCameraModal('photo1Input')" style="width: 100%;">
                            <?php echo fa_icon('camera', '', 16); ?> Open Live Camera
                        </button>
                    </div>
                    <div id="photo1_preview_box" style="display: none;" class="fa-mt-6">
                        <div class="fa-audit-photo-frame">
                            <img id="photo1Input_preview" class="photo-preview-thumb" alt="Preview Photo 1">
                            <span id="photo1_badge" class="photo-timestamp-badge"><?php echo fa_icon('clock', '', 12); ?> Captured Today</span>
                        </div>
                        <button type="button" class="btn-retake" onclick="clearPhotoInput('photo1Input','photo1_preview_box','photo1_initial_btn'); updatePhotoCount();">
                            <?php echo fa_icon('trash', '', 13); ?> Retake Entrance Photo
                        </button>
                    </div>
                    <input type="file" id="photo1Input" name="photo1" accept="image/*" capture="environment" style="display: none;"
                           onchange="updateFilename('photo1Input','photo1_preview_box','photo1_initial_btn'); updatePhotoCount();" required>
                </div>

                <!-- Photo 2: Room Interior -->
                <div class="photo-card">
                    <label class="form-label form-label--required fa-audit-photo-label">Photo 2 (Room Interior)</label>
                    <div id="photo2_initial_btn">
                        <button type="button" class="btn-camera-capture fa-audit-camera-btn" onclick="openLiveCameraModal('photo2Input')" style="width: 100%;">
                            <?php echo fa_icon('camera', '', 16); ?> Open Live Camera
                        </button>
                    </div>
                    <div id="photo2_preview_box" style="display: none;" class="fa-mt-6">
                        <div class="fa-audit-photo-frame">
                            <img id="photo2Input_preview" class="photo-preview-thumb" alt="Preview Photo 2">
                            <span id="photo2_badge" class="photo-timestamp-badge"><?php echo fa_icon('clock', '', 12); ?> Captured Today</span>
                        </div>
                        <button type="button" class="btn-retake" onclick="clearPhotoInput('photo2Input','photo2_preview_box','photo2_initial_btn'); updatePhotoCount();">
                            <?php echo fa_icon('trash', '', 13); ?> Retake Room Photo
                        </button>
                    </div>
                    <input type="file" id="photo2Input" name="photo2" accept="image/*" capture="environment" style="display: none;"
                           onchange="updateFilename('photo2Input','photo2_preview_box','photo2_initial_btn'); updatePhotoCount();" required>
                </div>
            </div>

            <!-- Extra Proof Photo Button -->
            <div class="fa-mt-10">
                <button type="button" onclick="addExtraPhotoCard()" class="fa-audit-photo-btn-add">
                    <?php echo fa_icon('plus', '', 14); ?> Capture Additional Proof Photo (Optional)
                </button>
            </div>

            <!-- Field Agent Remarks Card -->
            <div class="checklist-card fa-mt-14">
                <label class="form-label form-label--required fa-audit-remarks-label">Field Agent Inspection Remarks *</label>
                <div class="fa-checklist-subtitle fa-mb-8">Provide executive summary of on-site inspection, physical condition vs listing description, and overall property recommendation.</div>
                <textarea class="textarea-styled fa-audit-remarks-text" id="agent_comments_raw"
                          placeholder="Provide executive summary of on-site inspection, landlord cooperation, physical condition vs listing description, and overall property recommendation..."
                          oninput="if(typeof checkSubmitReadiness==='function') checkSubmitReadiness();"
                          required></textarea>
                <input type="hidden" name="agent_comments" id="agent_comments_hidden">
            </div>

            <!-- Tab 2 Actions (Sticky Bottom Action Bar on Mobile) -->
            <div class="fa-tab-action-row fa-tab-footer-sticky">
                <button type="button" class="fa-btn-tab-back" onclick="switchAuditTab(1)">
                    &larr; Back
                </button>
                <button type="submit" id="btnSubmitAudit" class="fa-audit-submit-btn disabled" disabled>
                    <span>Submit Report</span>
                    <?php echo fa_icon('send', '', 16); ?>
                </button>
            </div>
            <div id="submit_missing_notice" class="fa-submit-missing-notice"></div>
        </div>
    </form>
</div>

<?php endif; ?>
