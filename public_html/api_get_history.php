<?php
// api_get_history.php - Fetch Repair Tracking History
header('Content-Type: application/json');
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { echo json_encode([]); exit(); }
if (!isset($_GET['id'])) { echo json_encode([]); exit(); }

$insp_id = $_GET['id'];

try {
    // &#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3585;&#3634;&#3619;&#3629;&#3633;&#3611;&#3648;&#3604;&#3605; + &#3594;&#3639;&#3656;&#3629;&#3588;&#3609;&#3629;&#3633;&#3611;&#3648;&#3604;&#3605;
    $sql = "SELECT r.*, u.fullname 
            FROM repair_updates r 
            LEFT JOIN users u ON r.updated_by = u.id 
            WHERE r.inspection_id = :id 
            ORDER BY r.update_date DESC"; // &#3648;&#3619;&#3637;&#3618;&#3591;&#3592;&#3634;&#3585;&#3621;&#3656;&#3634;&#3626;&#3640;&#3604;&#3652;&#3611;&#3648;&#3585;&#3656;&#3634;&#3626;&#3640;&#3604;
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $insp_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($history);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>