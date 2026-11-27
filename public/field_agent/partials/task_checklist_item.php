<?php
// Partial: task_checklist_item.php
// Reusable audit toggle-card renderer (PHP 5.x compatible)
// Include this file once, then call renderChecklistItem() as needed

function renderChecklistItem($id, $title, $subtitle, $fieldName, $landlordClaim = '') {
    $id_esc = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    $fn_esc = htmlspecialchars($fieldName, ENT_QUOTES, 'UTF-8');
    $title_esc = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $sub_esc = htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8');
    
    echo '<div class="checklist-card" id="card_' . $id_esc . '">';
    echo '  <div class="checklist-card-row">';
    echo '    <div class="checklist-card-info">';
    if (!empty($landlordClaim)) {
        echo '      <div class="fa-compact-check-title">';
        echo '        <span class="fa-check-label">' . $title_esc . ':</span> ';
        echo '        <span class="fa-check-val" id="claim_' . $id_esc . '">' . htmlspecialchars($landlordClaim, ENT_QUOTES, 'UTF-8') . '</span>';
        echo '      </div>';
    } else {
        echo '      <div class="fa-compact-check-title">';
        echo '        <span class="fa-check-label">' . $title_esc . '</span>';
        if ($sub_esc !== '') {
            echo ': <span class="fa-check-val-sub">' . $sub_esc . '</span>';
        }
        echo '      </div>';
    }
    echo '    </div>';
    echo '    <div class="segmented-control" role="group" aria-label="' . $title_esc . ' status">';
    echo '      <button type="button" class="segmented-btn btn-match" id="btn_match_' . $id_esc . '" onclick="setAuditSegment(\'' . $id_esc . '\', true)" title="Verified Match (Pass)" aria-label="Verified Match (Right Sign)">' . (function_exists('fa_icon') ? fa_icon('check', 'fa-sign-check', 18) : '&#10003;') . '</button>';
    echo '      <button type="button" class="segmented-btn btn-issue" id="btn_issue_' . $id_esc . '" onclick="setAuditSegment(\'' . $id_esc . '\', false)" title="Issue Found (Log Discrepancy Note)" aria-label="Issue Found (Wrong Sign)">' . (function_exists('fa_icon') ? fa_icon('x', 'fa-sign-x', 18) : '&#10005;') . '</button>';
    echo '    </div>';
    echo '    <input type="hidden" id="input_' . $id_esc . '" name="' . $fn_esc . '" value="">';
    echo '  </div>';
    echo '  <div id="' . $id_esc . '_reason_container" class="checklist-reason-box">';
    echo '    <label class="form-label form-label--required text-error fa-checklist-label-error">What is the issue on-site?</label>';
    echo '    <textarea class="textarea-styled fa-checklist-textarea" id="' . $id_esc . '_reason" name="' . $fn_esc . '_reason" oninput="if(typeof checkSubmitReadiness===\'function\') checkSubmitReadiness();" placeholder="Note what is actually on-site (e.g. Shared bathroom instead of attached, rent is 30,000)..."></textarea>';
    echo '  </div>';
    echo '</div>';
}

function renderChecklistItemReadOnly($title, $subtitle, $isMatch, $note = '', $landlordClaim = '') {
    $card_state_class = '';
    if ((int)$isMatch === 1) {
        $card_state_class = ' checklist-card--verified';
    } elseif ($isMatch !== null && $isMatch !== '' && (int)$isMatch === 0) {
        $card_state_class = ' checklist-card--issue';
    }

    echo '<div class="checklist-card fa-checklist-card-ro' . $card_state_class . '">';
    echo '  <div class="checklist-card-row fa-checklist-card-ro-header">';
    echo '    <div class="checklist-card-info">';
    if (!empty($landlordClaim)) {
        echo '      <div class="fa-compact-check-title">';
        echo '        <span class="fa-check-label">' . htmlspecialchars($title) . ':</span> ';
        echo '        <span class="fa-check-val">' . htmlspecialchars($landlordClaim) . '</span>';
        echo '      </div>';
    } else {
        echo '      <div class="fa-compact-check-title">';
        echo '        <span class="fa-check-label">' . htmlspecialchars($title) . '</span>';
        if (!empty($subtitle)) {
            echo ': <span class="fa-check-val-sub">' . htmlspecialchars($subtitle) . '</span>';
        }
        echo '      </div>';
    }
    echo '    </div>';
    echo '    <div class="fa-checklist-ro-badge-wrap">';
    if ($isMatch === null || $isMatch === '') {
        echo '    <span class="fa-checklist-badge-unrecorded">' . (function_exists('fa_icon') ? fa_icon('dot-gray') : '') . ' Not recorded</span>';
    } elseif ((int)$isMatch === 1) {
        echo '    <span class="fa-checklist-badge-match">' . (function_exists('fa_icon') ? fa_icon('check', '', 12) : '&#10003;') . ' Verified Match</span>';
    } else {
        echo '    <span class="fa-checklist-badge-issue">' . (function_exists('fa_icon') ? fa_icon('x', '', 12) : '&#10005;') . ' Issue Flagged</span>';
    }
    echo '    </div>';
    echo '  </div>';
    if ($isMatch !== null && $isMatch !== '' && (int)$isMatch === 0 && !empty($note)) {
        echo '  <div class="fa-checklist-note-box">';
        echo '    <strong>Discrepancy Note:</strong> ' . htmlspecialchars($note);
        echo '  </div>';
    }
    echo '</div>';
}
