<?php
// api_kanban.php - V.2 (Include Update Logs)
header('Content-Type: application/json');
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { echo json_encode([]); exit(); }

$role = $_SESSION['role'];
$my_branch = $_SESSION['branch'];

// 1. &#3604;&#3638;&#3591;&#3591;&#3634;&#3609; Active
$sql_open = "SELECT i.*, a.asset_code, a.name_en, a.asset_image, a.id as asset_id
             FROM inspections i 
             JOIN assets a ON i.asset_id = a.id 
             WHERE i.inspection_type = 'Ad-hoc Request' 
             AND a.status = 'Under Repair' 
             AND i.repair_date IS NULL";
$params = [];
if ($role != 'manager' && $role != 'admin') { 
    $sql_open .= " AND a.branch = :branch"; $params[':branch'] = $my_branch; 
}
$sql_open .= " ORDER BY i.inspection_date DESC";
$stmt = $conn->prepare($sql_open); $stmt->execute($params);
$open_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. &#3604;&#3638;&#3591;&#3591;&#3634;&#3609; Done (&#3618;&#3657;&#3629;&#3609;&#3627;&#3621;&#3633;&#3591; 24 &#3594;&#3617;.)
$sql_done = "SELECT i.*, a.asset_code, a.name_en, a.asset_image, a.id as asset_id, i.repair_details
             FROM inspections i 
             JOIN assets a ON i.asset_id = a.id 
             WHERE i.inspection_type = 'Ad-hoc Request' 
             AND i.repair_date >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
if ($role != 'manager' && $role != 'admin') { 
    $sql_done .= " AND a.branch = :branch"; 
}
$sql_done .= " ORDER BY i.repair_date DESC";
$stmt = $conn->prepare($sql_done); $stmt->execute($params);
$done_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$data = ['new' => [], 'progress' => [], 'done' => []];

// &#3615;&#3633;&#3591;&#3585;&#3660;&#3594;&#3633;&#3609;&#3604;&#3638;&#3591; Log &#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;
function get_updates($conn, $insp_id) {
    $sql = "SELECT r.*, u.fullname 
            FROM repair_updates r 
            LEFT JOIN users u ON r.updated_by = u.id 
            WHERE inspection_id = ? 
            ORDER BY update_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$insp_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Loop Active Jobs
foreach ($open_jobs as $r) {
    // &#3604;&#3638;&#3591; Log &#3607;&#3633;&#3657;&#3591;&#3627;&#3617;&#3604;&#3586;&#3629;&#3591;&#3591;&#3634;&#3609;&#3609;&#3637;&#3657;
    $r['updates'] = get_updates($conn, $r['id']);
    
    // Status &#3621;&#3656;&#3634;&#3626;&#3640;&#3604;&#3588;&#3639;&#3629;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3649;&#3619;&#3585;&#3651;&#3609; Log
    $last_status = !empty($r['updates']) ? $r['updates'][0]['status_label'] : 'New Request';
    $r['last_status'] = $last_status;
    $r['is_done'] = false;
    
    if (!$last_status || $last_status == 'New Request') {
        $data['new'][] = $r;
    } else {
        $data['progress'][] = $r;
    }
}

// Loop Done Jobs
foreach ($done_jobs as $d) {
    // &#3604;&#3638;&#3591; Log &#3648;&#3627;&#3617;&#3639;&#3629;&#3609;&#3585;&#3633;&#3609;
    $d['updates'] = get_updates($conn, $d['id']);
    
    $d['last_status'] = 'Done';
    $d['is_done'] = true;
    $data['done'][] = $d;
}

echo json_encode($data);
?>