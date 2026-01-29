<?php
// api_kanban.php - V.Corrected (Standard Sorting)
header('Content-Type: application/json');
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { echo json_encode([]); exit(); }

$role = $_SESSION['role'];
$my_branch = $_SESSION['branch'];

// 1. &#3591;&#3634;&#3609; Active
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
// &#3648;&#3619;&#3637;&#3618;&#3591;&#3621;&#3635;&#3604;&#3633;&#3610;&#3605;&#3634;&#3617;&#3623;&#3633;&#3609;&#3607;&#3637;&#3656;&#3649;&#3592;&#3657;&#3591; (&#3651;&#3627;&#3617;&#3656;&#3626;&#3640;&#3604;&#3629;&#3618;&#3641;&#3656;&#3610;&#3609;)
$sql_open .= " ORDER BY i.inspection_date DESC";
               
$stmt = $conn->prepare($sql_open); $stmt->execute($params);
$open_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. &#3591;&#3634;&#3609; Done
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

foreach ($open_jobs as $r) {
    $r['updates'] = get_updates($conn, $r['id']);
    $last_status = !empty($r['updates']) ? $r['updates'][0]['status_label'] : 'New Request';
    $r['last_status'] = $last_status;
    $r['is_done'] = false;
    
    if (!$last_status || $last_status == 'New Request') {
        $data['new'][] = $r;
    } else {
        $data['progress'][] = $r;
    }
}

foreach ($done_jobs as $d) {
    $d['updates'] = get_updates($conn, $d['id']);
    $d['last_status'] = 'Done';
    $d['is_done'] = true;
    $data['done'][] = $d;
}

echo json_encode($data);
?>