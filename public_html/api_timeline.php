<?php
// api_timeline.php - (English Version)
session_start();
require_once 'db.php';
// &#3610;&#3633;&#3591;&#3588;&#3633;&#3610; Header &#3648;&#3611;&#3655;&#3609; UTF-8 &#3648;&#3614;&#3639;&#3656;&#3629;&#3619;&#3629;&#3591;&#3619;&#3633;&#3610;&#3607;&#3640;&#3585;&#3616;&#3634;&#3625;&#3634;
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// 1. Get Timeline
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $insp_id = $_GET['id'];
    
    $sql = "SELECT r.*, u.fullname, u.role 
            FROM repair_updates r 
            LEFT JOIN users u ON r.updated_by = u.id 
            WHERE r.inspection_id = ? 
            ORDER BY r.update_date ASC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute([$insp_id]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // &#3651;&#3594;&#3657; JSON_UNESCAPED_UNICODE &#3648;&#3614;&#3639;&#3656;&#3629;&#3585;&#3633;&#3609;&#3616;&#3634;&#3625;&#3634;&#3652;&#3607;&#3618;&#3648;&#3614;&#3637;&#3657;&#3618;&#3609;
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// 2. Post Message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['inspection_id']) || empty($input['message'])) {
        echo json_encode(['success' => false, 'msg' => 'Empty data']);
        exit();
    }
    
    $insp_id = $input['inspection_id'];
    $msg = trim($input['message']);
    $user_id = $_SESSION['user_id'];
    
    // [CHANGE] &#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609; Label &#3648;&#3611;&#3655;&#3609;&#3616;&#3634;&#3625;&#3634;&#3629;&#3633;&#3591;&#3585;&#3620;&#3625;
    $status_label = "&#128172; Message from User"; 
    
    try {
        $sql = "INSERT INTO repair_updates (inspection_id, status_label, comment, updated_by, update_date) 
                VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([$insp_id, $status_label, $msg, $user_id]);
        
        echo json_encode(['success' => $result]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}
?>