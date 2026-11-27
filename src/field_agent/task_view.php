<?php
// ============================================================
// BoardNest — Field Agent Task View Logic
// src/field_agent/task_view.php
// ============================================================
require_once __DIR__ . '/../../includes/session.php';
requireRole('field_agent');
require_once __DIR__ . '/../../config/db.php';

$task_id      = isset($_GET['task_id'])      ? intval($_GET['task_id'])      : 0;
$complaint_id = isset($_GET['complaint_id']) ? intval($_GET['complaint_id']) : 0;

// Fetch agent
$stmt = $pdo->prepare("
    SELECT f.*
    FROM field_agents f
    INNER JOIN users u ON f.user_id = u.user_id 
    WHERE f.user_id = ? AND f.is_active = 1 AND u.status = 'active'
");
$stmt->execute(array($_SESSION['user_id']));
$agent = $stmt->fetch();
if (!$agent) die("Field agent account not found.");
$agent_id = $agent['agent_id'];
$city     = $agent['assigned_city'];

// Flash messages
$success_msg = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error_msg   = isset($_SESSION['error'])   ? $_SESSION['error']   : '';
unset($_SESSION['success'], $_SESSION['error']);

// Load data based on mode
if ($complaint_id > 0) {
    try {
        // Primary: attempt query with p.maps_url as defined in schema.sql
        $stmtComp = $pdo->prepare("
            SELECT c.*, ci.findings, ci.visit_fee_charged,
                   p.address, p.structural_type, p.latitude, p.longitude, p.maps_url,
                   u.full_name AS student_name, s.mobile AS student_mobile
            FROM complaints c
            INNER JOIN listings l ON c.listing_id = l.listing_id
            INNER JOIN properties p ON l.property_id = p.property_id
            INNER JOIN complaint_investigations ci ON c.complaint_id = ci.complaint_id
            INNER JOIN users      u ON c.complainant_user_id = u.user_id
            INNER JOIN students   s ON u.user_id = s.user_id
            WHERE c.complaint_id = ? AND ci.field_agent_user_id = ?
        ");
        $stmtComp->execute(array($complaint_id, $_SESSION['user_id']));
        $complaint = $stmtComp->fetch();
    } catch (PDOException $e) {
        // Fallback 1: in case local database has legacy 'maps_link' column
        try {
            $stmtComp = $pdo->prepare("
                SELECT c.*, ci.findings, ci.visit_fee_charged,
                       p.address, p.structural_type, p.latitude, p.longitude, p.maps_link AS maps_url,
                       u.full_name AS student_name, s.mobile AS student_mobile
                FROM complaints c
                INNER JOIN listings l ON c.listing_id = l.listing_id
                INNER JOIN properties p ON l.property_id = p.property_id
                INNER JOIN complaint_investigations ci ON c.complaint_id = ci.complaint_id
                INNER JOIN users      u ON c.complainant_user_id = u.user_id
                INNER JOIN students   s ON u.user_id = s.user_id
                WHERE c.complaint_id = ? AND ci.field_agent_user_id = ?
            ");
            $stmtComp->execute(array($complaint_id, $_SESSION['user_id']));
            $complaint = $stmtComp->fetch();
        } catch (PDOException $e2) {
            // Fallback 2: in case properties table has neither column, fallback to coordinates/address
            $stmtComp = $pdo->prepare("
                SELECT c.*, ci.findings, ci.visit_fee_charged,
                       p.address, p.structural_type, p.latitude, p.longitude, NULL AS maps_url,
                       u.full_name AS student_name, s.mobile AS student_mobile
                FROM complaints c
                INNER JOIN listings l ON c.listing_id = l.listing_id
                INNER JOIN properties p ON l.property_id = p.property_id
                INNER JOIN complaint_investigations ci ON c.complaint_id = ci.complaint_id
                INNER JOIN users      u ON c.complainant_user_id = u.user_id
                INNER JOIN students   s ON u.user_id = s.user_id
                WHERE c.complaint_id = ? AND ci.field_agent_user_id = ?
            ");
            $stmtComp->execute(array($complaint_id, $_SESSION['user_id']));
            $complaint = $stmtComp->fetch();
        }
    }
    if (!$complaint) die("Complaint not found or not assigned to you.");

    // Resolve Google Maps link for the complaint location
    $comp_maps = !empty($complaint['maps_url']) ? $complaint['maps_url'] : '';
    if (empty($comp_maps) && !empty($complaint['latitude']) && !empty($complaint['longitude'])) {
        $comp_maps = 'https://www.google.com/maps?q=' . urlencode($complaint['latitude'] . ',' . $complaint['longitude']);
    } elseif (empty($comp_maps) && !empty($complaint['address'])) {
        $comp_maps = 'https://www.google.com/maps?q=' . urlencode($complaint['address']);
    }
    $complaint['maps_url'] = $comp_maps;

} elseif ($task_id > 0) {
    // Check if properties table has title column in current database schema
    $has_title_col = true;
    try {
        $testTitle = $pdo->query("SELECT title FROM properties LIMIT 0");
    } catch (PDOException $e) {
        $has_title_col = false;
    }
    $title_field = $has_title_col ? "p.title," : "NULL AS title,";

    try {
        // Primary: use maps_url as saved by the Landlord module and defined in schema.sql
        $stmtTask = $pdo->prepare("
            SELECT t.*, {$title_field} p.address, p.structural_type, p.city, p.latitude, p.longitude,
                   p.maps_url, p.facilities, p.property_id
            FROM agent_tasks t
            INNER JOIN properties p ON t.property_id = p.property_id
            WHERE t.task_id = ? AND t.agent_id = ?
        ");
        $stmtTask->execute(array($task_id, $agent_id));
        $task = $stmtTask->fetch();
    } catch (PDOException $e) {
        // Fallback: in case a local development database still has the legacy 'maps_link' column
        $stmtTask = $pdo->prepare("
            SELECT t.*, {$title_field} p.address, p.structural_type, p.city, p.latitude, p.longitude,
                   p.maps_link AS maps_url, p.facilities, p.property_id
            FROM agent_tasks t
            INNER JOIN properties p ON t.property_id = p.property_id
            WHERE t.task_id = ? AND t.agent_id = ?
        ");
        $stmtTask->execute(array($task_id, $agent_id));
        $task = $stmtTask->fetch();
    }
    if (!$task) die("Verification task not found or not assigned to you.");

    // Unify maps link and fallback to coordinates URL if empty
    $raw_maps = !empty($task['maps_url']) ? $task['maps_url'] : (!empty($task['maps_link']) ? $task['maps_link'] : '');
    if (empty($raw_maps) && !empty($task['latitude']) && !empty($task['longitude'])) {
        $raw_maps = 'https://www.google.com/maps?q=' . urlencode($task['latitude'] . ',' . $task['longitude']);
    }
    $task['maps_url']  = $raw_maps;
    $task['maps_link'] = $raw_maps;

    // Query rooms with optional landlord detail extension (room_label)
    $rooms = array();
    try {
        $hasRoomDetails = $pdo->query("SHOW TABLES LIKE 'room_landlord_details'")->fetch();
        if ($hasRoomDetails) {
            $stmtRooms = $pdo->prepare("
                SELECT r.*, rd.room_label
                FROM rooms r
                LEFT JOIN room_landlord_details rd ON rd.room_id = r.room_id
                WHERE r.property_id = ?
                ORDER BY r.room_id ASC
            ");
            $stmtRooms->execute(array($task['property_id']));
            $rooms = $stmtRooms->fetchAll();
        } else {
            $stmtRooms = $pdo->prepare("SELECT * FROM rooms WHERE property_id = ? ORDER BY r.room_id ASC");
            $stmtRooms->execute(array($task['property_id']));
            $rooms = $stmtRooms->fetchAll();
        }
    } catch (PDOException $e) {
        try {
            $stmtRooms = $pdo->prepare("SELECT * FROM rooms WHERE property_id = ? ORDER BY room_id ASC");
            $stmtRooms->execute(array($task['property_id']));
            $rooms = $stmtRooms->fetchAll();
        } catch (PDOException $e2) {
            $rooms = array();
        }
    }

    // Query property surrounding facilities declared by landlord
    $property_facilities = array();
    try {
        $hasFacTable = $pdo->query("SHOW TABLES LIKE 'property_facilities'")->fetch();
        if ($hasFacTable) {
            $stmtFac = $pdo->prepare("
                SELECT * FROM property_facilities 
                WHERE property_id = ? 
                ORDER BY facility_type ASC, distance_meters ASC
            ");
            $stmtFac->execute(array($task['property_id']));
            $property_facilities = $stmtFac->fetchAll();
        }
    } catch (PDOException $e) {
        $property_facilities = array();
    }

    // Query landlord uploaded property photos
    // Primary source: property_photos table (normalised rows with file_path, caption, is_primary)
    $property_photos = array();
    try {
        $stmtPhotos = $pdo->prepare("
            SELECT * FROM property_photos 
            WHERE property_id = ? 
            ORDER BY is_primary DESC, uploaded_at DESC
        ");
        $stmtPhotos->execute(array($task['property_id']));
        $property_photos = $stmtPhotos->fetchAll();
    } catch (PDOException $e) {
        $property_photos = array();
    }

    // Fallback: Landlord may store photos as a JSON array in properties.images
    // (e.g. ["prop_abc.jpg","prop_xyz.png"] in public/uploads/properties/)
    // If the normalised table is empty, synthesise compatible rows from that JSON.
    if (empty($property_photos)) {
        $images_raw = isset($task['images']) ? $task['images'] : null;
        // Re-fetch images column if not already in $task (task query may not select it)
        if ($images_raw === null) {
            try {
                $stmtImg = $pdo->prepare("SELECT images FROM properties WHERE property_id = ?");
                $stmtImg->execute(array($task['property_id']));
                $images_raw = $stmtImg->fetchColumn();
            } catch (PDOException $e) {
                $images_raw = null;
            }
        }
        if (!empty($images_raw)) {
            $filenames = json_decode($images_raw, true);
            if (is_array($filenames)) {
                $idx = 1;
                foreach ($filenames as $filename) {
                    $filename = trim($filename);
                    if ($filename === '') continue;
                    $property_photos[] = array(
                        'photo_id'    => $idx,
                        'property_id' => $task['property_id'],
                        'file_path'   => '/boardnest/public/uploads/properties/' . $filename,
                        'caption'     => ($idx === 1 ? 'Primary Photo' : 'Listing Photo #' . $idx),
                        'is_primary'  => ($idx === 1 ? 1 : 0),
                        'uploaded_at' => null,
                    );
                    $idx++;
                }
            }
        }
    }

    $report = null;
    if ($task['status'] === 'completed') {
        $stmtRep = $pdo->prepare("SELECT * FROM verification_reports WHERE task_id = ?");
        $stmtRep->execute(array($task_id));
        $report = $stmtRep->fetch();
    }
} else {
    header('Location: dashboard.php');
    exit();
}
?>
