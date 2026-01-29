<?php
// inspection_history.php - V.Final (With Rejection Reason)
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
// HANDLE REQUESTS
// ---------------------------------------------------------

// A. &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;&#3588;&#3635;&#3586;&#3629; (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. User &#3626;&#3656;&#3591;&#3588;&#3635;&#3586;&#3629;&#3621;&#3610;
    if (isset($_POST['action']) && $_POST['action'] == 'request_delete') {
        $insp_id = $_POST['insp_id'];
        $reason = $_POST['delete_reason'];

        $ticket_no = "DEL-" . date('Ymd') . "-" . rand(1000, 9999);
        $req_date = date('Y-m-d H:i:s');
        
        // &#3648;&#3588;&#3621;&#3637;&#3618;&#3619;&#3660; rejection_reason &#3648;&#3585;&#3656;&#3634;&#3607;&#3636;&#3657;&#3591; (&#3606;&#3657;&#3634;&#3617;&#3637;) &#3648;&#3617;&#3639;&#3656;&#3629;&#3586;&#3629;&#3651;&#3627;&#3617;&#3656;
        $sql = "UPDATE inspections SET delete_requested = 1, delete_ticket_number = ?, delete_request_date = ?, delete_reason = ?, rejection_reason = NULL WHERE id = ?";
        $conn->prepare($sql)->execute([$ticket_no, $req_date, $reason, $insp_id]);
        
        header("Location: inspection_history.php?asset_id=" . $asset_id . "&msg=req_sent");
        exit();
    }

    // 2. Manager &#3611;&#3599;&#3636;&#3648;&#3626;&#3608;&#3588;&#3635;&#3586;&#3629; (Reject)
    if (isset($_POST['action']) && $_POST['action'] == 'reject_request') {
        if ($canApprove) {
            $insp_id = $_POST['insp_id'];
            $reject_reason = $_POST['rejection_reason'];

            // &#3618;&#3585;&#3648;&#3621;&#3636;&#3585;&#3626;&#3606;&#3634;&#3609;&#3632;&#3586;&#3629;&#3621;&#3610; (delete_requested=0) &#3649;&#3605;&#3656;&#3648;&#3585;&#3655;&#3610; ticket &#3652;&#3623;&#3657;&#3648;&#3611;&#3655;&#3609; history &#3627;&#3619;&#3639;&#3629;&#3592;&#3632;&#3621;&#3610;&#3585;&#3655;&#3652;&#3604;&#3657; 
            // &#3651;&#3609;&#3607;&#3637;&#3656;&#3609;&#3637;&#3657;&#3612;&#3617;&#3592;&#3632;&#3648;&#3588;&#3621;&#3637;&#3618;&#3619;&#3660; Ticket &#3629;&#3629;&#3585; &#3649;&#3605;&#3656;&#3648;&#3585;&#3655;&#3610; rejection_reason &#3652;&#3623;&#3657;&#3650;&#3594;&#3623;&#3660;
            $sql = "UPDATE inspections SET delete_requested = 0, delete_ticket_number = NULL, delete_request_date = NULL, rejection_reason = ? WHERE id = ?";
            $conn->prepare($sql)->execute([$reject_reason, $insp_id]);
            
            header("Location: inspection_history.php?asset_id=" . $asset_id . "&msg=rejected");
            exit();
        }
    }
}

// B. &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;&#3588;&#3635;&#3586;&#3629;&#3649;&#3610;&#3610;&#3621;&#3636;&#3591;&#3585;&#3660; (GET) - &#3585;&#3619;&#3603;&#3637;&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;&#3621;&#3610; (Confirm Delete)
if (isset($_GET['action']) && isset($_GET['insp_id'])) {
    $insp_id = $_GET['insp_id'];
    $action = $_GET['action'];

    if ($action == 'confirm_delete') {
        if ($canApprove) {
            $conn->prepare("DELETE FROM inspections WHERE id = ?")->execute([$insp_id]);
        }
        header("Location: inspection_history.php?asset_id=" . $asset_id); exit();
    }
}

// 2. &#3604;&#3638;&#3591;&#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;
$sql_hist = "SELECT i.*, u.fullname as inspector_name 
             FROM inspections i 
             LEFT JOIN users u ON i.inspector_id = u.id 
             WHERE i.asset_id = :aid 
             ORDER BY i.created_at DESC"; // &#3651;&#3594;&#3657; created_at &#3627;&#3619;&#3639;&#3629; id &#3585;&#3655;&#3652;&#3604;&#3657;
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
        .row-pending { background-color: #fff5f5; }
        .ticket-badge { font-family: monospace; font-size: 0.8rem; background: #ffe3e3; color: #dc3545; padding: 2px 6px; border-radius: 4px; display: inline-block; margin-top: 4px; border: 1px solid #f5c6cb; }
        .reason-text { font-size: 0.85rem; color: #dc3545; font-style: italic; margin-top: 4px; display: block; }
        .reject-text { font-size: 0.85rem; color: #d63384; font-weight: bold; background: #f8d7da; padding: 3px 8px; border-radius: 4px; display: inline-block; margin-top: 5px; }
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
                            <th>Date / Ticket</th>
                            <th>Type</th>
                            <th>Result</th>
                            <th>Details / Reason</th>
                            <th>Evidence</th>
                            <th class="text-center" style="width: 150px;">Action</th>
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
                                        <span class="ticket-badge" title="Deletion Ticket">
                                            <i class="fa-solid fa-ticket"></i> <?php echo htmlspecialchars($row['delete_ticket_number']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['inspection_type']); ?></td>
                                <td><span class="badge bg-<?php echo $res_class; ?>"><?php echo htmlspecialchars($row['result']); ?></span></td>
                                <td>
                                    <div class="small fw-bold"><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($row['inspector_name']); ?></div>
                                    
                                    <?php if($row['notes']): ?>
                                        <div class="text-muted small">Note: "<?php echo htmlspecialchars($row['notes']); ?>"</div>
                                    <?php endif; ?>

                                    <?php if($is_req && !empty($row['delete_reason'])): ?>
                                        <span class="reason-text">
                                            <i class="fa-solid fa-comment-dots"></i> &#3586;&#3629;&#3621;&#3610;: "<?php echo htmlspecialchars($row['delete_reason']); ?>"
                                        </span>
                                    <?php endif; ?>

                                    <?php if(!$is_req && !empty($row['rejection_reason'])): ?>
                                        <div class="reject-text">
                                            <i class="fa-solid fa-circle-xmark"></i> &#3606;&#3641;&#3585;&#3611;&#3599;&#3636;&#3648;&#3626;&#3608;: "<?php echo htmlspecialchars($row['rejection_reason']); ?>"
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                        if($row['photo_evidence']) echo "<a href='uploads/{$row['photo_evidence']}' target='_blank' class='btn btn-sm btn-outline-primary me-1'><i class='fa-solid fa-image'></i></a>";
                                        if($row['ref_document']) echo "<a href='uploads/{$row['ref_document']}' target='_blank' class='btn btn-sm btn-outline-secondary'><i class='fa-solid fa-file-pdf'></i></a>";
                                    ?>
                                </td>
                                <td class="text-center">
                                    <?php if($canApprove): ?>
                                        <?php if($is_req): ?>
                                            <div class="btn-group btn-group-sm">
                                                <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>&action=confirm_delete&insp_id=<?php echo $row['id']; ?>" class="btn btn-danger" onclick="return confirm('&#3618;&#3639;&#3609;&#3618;&#3633;&#3609;&#3621;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3609;&#3637;&#3657;?');">&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;</a>
                                                <button class="btn btn-secondary" onclick="openRejectModal('<?php echo $row['id']; ?>')">&#3611;&#3599;&#3636;&#3648;&#3626;&#3608;</button>
                                            </div>
                                        <?php else: ?>
                                            <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>&action=confirm_delete&insp_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('&#3621;&#3610;&#3648;&#3621;&#3618;&#3627;&#3619;&#3639;&#3629;&#3652;&#3617;&#3656;?');"><i class="fa-solid fa-trash"></i></a>
                                        <?php endif; ?>

                                    <?php else: ?>
                                        <?php if($is_req): ?>
                                            <span class="badge bg-secondary">&#3619;&#3629;&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;...</span>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="openDeleteModal('<?php echo $row['id']; ?>')">
                                                <i class="fa-solid fa-trash-arrow-up"></i> &#3586;&#3629;&#3621;&#3610;
                                            </button>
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

<div class="modal fade" id="deleteRequestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation"></i> &#3649;&#3592;&#3657;&#3591;&#3586;&#3629;&#3621;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="request_delete">
                    <input type="hidden" name="insp_id" id="modal_req_id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">&#3619;&#3632;&#3610;&#3640;&#3648;&#3627;&#3605;&#3640;&#3612;&#3621;&#3607;&#3637;&#3656;&#3605;&#3657;&#3629;&#3591;&#3585;&#3634;&#3619;&#3621;&#3610;:</label>
                        <textarea name="delete_reason" class="form-control" rows="3" placeholder="&#3648;&#3594;&#3656;&#3609; &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3612;&#3636;&#3604;, &#3619;&#3641;&#3611;&#3616;&#3634;&#3614;&#3652;&#3617;&#3656;&#3594;&#3633;&#3604;&#3648;&#3592;&#3609;..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">&#3618;&#3585;&#3648;&#3621;&#3636;&#3585;</button>
                    <button type="submit" class="btn btn-danger">&#3626;&#3656;&#3591;&#3588;&#3635;&#3586;&#3629;</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectRequestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title"><i class="fa-solid fa-ban"></i> &#3611;&#3599;&#3636;&#3648;&#3626;&#3608;&#3588;&#3635;&#3586;&#3629;</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="reject_request">
                    <input type="hidden" name="insp_id" id="modal_rej_id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">&#3619;&#3632;&#3610;&#3640;&#3648;&#3627;&#3605;&#3640;&#3612;&#3621;&#3607;&#3637;&#3656;&#3611;&#3599;&#3636;&#3648;&#3626;&#3608;:</label>
                        <textarea name="rejection_reason" class="form-control" rows="3" placeholder="&#3648;&#3594;&#3656;&#3609; &#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3606;&#3641;&#3585;&#3605;&#3657;&#3629;&#3591;&#3649;&#3621;&#3657;&#3623;, &#3627;&#3657;&#3634;&#3617;&#3621;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3609;&#3637;&#3657;..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">&#3618;&#3585;&#3648;&#3621;&#3636;&#3585;</button>
                    <button type="submit" class="btn btn-dark">&#3618;&#3639;&#3609;&#3618;&#3633;&#3609;&#3585;&#3634;&#3619;&#3611;&#3599;&#3636;&#3648;&#3626;&#3608;</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // &#3648;&#3611;&#3636;&#3604; Modal &#3586;&#3629;&#3621;&#3610; (User)
    function openDeleteModal(id) {
        document.getElementById('modal_req_id').value = id;
        new bootstrap.Modal(document.getElementById('deleteRequestModal')).show();
    }
    // &#3648;&#3611;&#3636;&#3604; Modal &#3611;&#3599;&#3636;&#3648;&#3626;&#3608; (Manager)
    function openRejectModal(id) {
        document.getElementById('modal_rej_id').value = id;
        new bootstrap.Modal(document.getElementById('rejectRequestModal')).show();
    }
</script>
</body>
</html>