<?php
// inspection_history.php - V.Final (With Deletion Ticket Number)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// &#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634; Header &#3651;&#3627;&#3657;&#3648;&#3611;&#3655;&#3609; UTF-8
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$canApprove = ($role == 'manager' || $role == 'admin' || $role == 'supervisor');

if (!isset($_GET['asset_id'])) { header("Location: assets.php"); exit(); }
$asset_id = $_GET['asset_id'];

// 1. &#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621; Asset
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$asset) die("Asset not found");

// ---------------------------------------------------------
// HANDLE DELETE REQUESTS
// ---------------------------------------------------------
if (isset($_GET['action']) && isset($_GET['insp_id'])) {
    $insp_id = $_GET['insp_id'];
    $action = $_GET['action'];

    if ($action == 'request_delete') {
        // &#3626;&#3619;&#3657;&#3634;&#3591;&#3627;&#3617;&#3634;&#3618;&#3648;&#3621;&#3586; Ticket (Ex: DEL-20231027-4829)
        $ticket_no = "DEL-" . date('Ymd') . "-" . rand(1000, 9999);
        $req_date = date('Y-m-d H:i:s');
        
        $sql = "UPDATE inspections SET delete_requested = 1, delete_ticket_number = ?, delete_request_date = ? WHERE id = ?";
        $conn->prepare($sql)->execute([$ticket_no, $req_date, $insp_id]);
    }
    elseif ($action == 'confirm_delete') {
        // &#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;&#3621;&#3610; (&#3621;&#3610;&#3592;&#3619;&#3636;&#3591;)
        if ($canApprove) {
            $conn->prepare("DELETE FROM inspections WHERE id = ?")->execute([$insp_id]);
        }
    }
    elseif ($action == 'cancel_request') {
        // &#3618;&#3585;&#3648;&#3621;&#3636;&#3585;/&#3611;&#3599;&#3636;&#3648;&#3626;&#3608; (&#3648;&#3588;&#3621;&#3637;&#3618;&#3619;&#3660;&#3588;&#3656;&#3634;&#3585;&#3621;&#3633;&#3610;&#3648;&#3611;&#3655;&#3609; NULL)
        if ($canApprove) {
            $sql = "UPDATE inspections SET delete_requested = 0, delete_ticket_number = NULL, delete_request_date = NULL WHERE id = ?";
            $conn->prepare($sql)->execute([$insp_id]);
        }
    }
    header("Location: inspection_history.php?asset_id=" . $asset_id); exit();
}

// 2. &#3604;&#3638;&#3591;&#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;
$sql_hist = "SELECT i.*, u.fullname as inspector_name 
             FROM inspections i 
             LEFT JOIN users u ON i.inspector_id = u.id 
             WHERE i.asset_id = :aid 
             ORDER BY i.created_at DESC";
$stmt_hist = $conn->prepare($sql_hist);
$stmt_hist->execute([':aid' => $asset_id]);
$history = $stmt_hist->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Inspection History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .row-pending { background-color: #fff5f5; } /* &#3626;&#3637;&#3649;&#3604;&#3591;&#3629;&#3656;&#3629;&#3609;&#3626;&#3635;&#3627;&#3619;&#3633;&#3610;&#3649;&#3606;&#3623;&#3607;&#3637;&#3656;&#3619;&#3629;&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636; */
        .ticket-badge { font-family: monospace; font-size: 0.85rem; background: #e9ecef; color: #dc3545; padding: 2px 6px; border-radius: 4px; border: 1px dashed #dc3545; display: inline-block; margin-top: 4px; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    
    <div class="card shadow border-0 mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <?php if($asset['asset_image']): ?>
                    <img src="uploads/<?php echo $asset['asset_image']; ?>" style="width:60px; height:60px; object-fit:cover; border-radius:8px;" class="me-3 border">
                <?php endif; ?>
                <div>
                    <h5 class="mb-0 fw-bold text-primary"><?php echo htmlspecialchars($asset['asset_code']); ?></h5>
                    <div class="text-muted small"><?php echo htmlspecialchars($asset['name_en']); ?></div>
                </div>
            </div>
            <div>
                <a href="inspection_add.php?asset_id=<?php echo $asset_id; ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> &#3648;&#3614;&#3636;&#3656;&#3617;&#3612;&#3621;&#3605;&#3619;&#3623;&#3592;</a>
                <a href="assets.php" class="btn btn-outline-secondary">&#3585;&#3621;&#3633;&#3610;</a>
            </div>
        </div>
    </div>

    <div class="card shadow border-0">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-clock-rotate-left"></i> &#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; (History)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date / Time</th>
                            <th>Type</th>
                            <th>Result</th>
                            <th>Inspector</th>
                            <th>Evidence</th>
                            <th class="text-center" style="width: 180px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($history) > 0): ?>
                            <?php foreach($history as $row): 
                                $res_class = ($row['result'] == 'Pass') ? 'success' : 'danger';
                                $is_req = ($row['delete_requested'] == 1);
                                $row_class = $is_req ? 'row-pending' : '';
                            ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td>
                                    <?php echo date('d/M/Y H:i', strtotime($row['created_at'])); ?>
                                    
                                    <?php if($is_req): ?>
                                        <br>
                                        <span class="ticket-badge" title="Deletion Ticket Number">
                                            <i class="fa-solid fa-ticket"></i> <?php echo htmlspecialchars($row['delete_ticket_number']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['inspection_type']); ?></td>
                                <td><span class="badge bg-<?php echo $res_class; ?>"><?php echo htmlspecialchars($row['result']); ?></span></td>
                                <td>
                                    <div class="small"><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($row['inspector_name']); ?></div>
                                    <?php if($row['notes']): ?>
                                        <div class="text-muted small fst-italic mt-1">"<?php echo htmlspecialchars($row['notes']); ?>"</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                        if($row['photo_evidence']) echo "<a href='uploads/{$row['photo_evidence']}' target='_blank' class='btn btn-sm btn-outline-primary me-1'><i class='fa-solid fa-image'></i> Img</a>";
                                        if($row['ref_document']) echo "<a href='uploads/{$row['ref_document']}' target='_blank' class='btn btn-sm btn-outline-secondary'><i class='fa-solid fa-file-pdf'></i> Doc</a>";
                                    ?>
                                </td>
                                <td class="text-center">
                                    <?php if($canApprove): ?>
                                        <?php if($is_req): ?>
                                            <div class="d-grid gap-1">
                                                <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>&action=confirm_delete&insp_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger w-100" onclick="return confirm('&#3618;&#3639;&#3609;&#3618;&#3633;&#3609;&#3621;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3605;&#3634;&#3617; Ticket: <?php echo $row['delete_ticket_number']; ?>?');">&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;&#3621;&#3610;</a>
                                                <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>&action=cancel_request&insp_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-secondary w-100">&#3611;&#3599;&#3636;&#3648;&#3626;&#3608;</a>
                                            </div>
                                        <?php else: ?>
                                            <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>&action=confirm_delete&insp_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('&#3588;&#3640;&#3603;&#3648;&#3611;&#3655;&#3609;&#3627;&#3633;&#3623;&#3627;&#3609;&#3657;&#3634; &#3621;&#3610;&#3648;&#3621;&#3618;&#3627;&#3619;&#3639;&#3629;&#3652;&#3617;&#3656;?');"><i class="fa-solid fa-trash"></i> &#3621;&#3610;</a>
                                        <?php endif; ?>

                                    <?php else: ?>
                                        <?php if($is_req): ?>
                                            <span class="badge bg-secondary">&#3619;&#3629;&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;...</span>
                                        <?php else: ?>
                                            <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>&action=request_delete&insp_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('&#3605;&#3657;&#3629;&#3591;&#3585;&#3634;&#3619;&#3586;&#3629;&#3621;&#3610;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3609;&#3637;&#3657;? &#3619;&#3632;&#3610;&#3610;&#3592;&#3632;&#3626;&#3619;&#3657;&#3634;&#3591;&#3651;&#3610;&#3588;&#3635;&#3586;&#3629;');">
                                                <i class="fa-solid fa-trash-arrow-up"></i> &#3586;&#3629;&#3621;&#3610;
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">&#3618;&#3633;&#3591;&#3652;&#3617;&#3656;&#3617;&#3637;&#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>