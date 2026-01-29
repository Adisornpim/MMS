<?php
// schedule_manage.php - V.Final (Delete Approval Workflow)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// ตั้งค่า Header ให้เป็น UTF-8 เสมอ
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$canApprove = ($role == 'manager' || $role == 'admin' || $role == 'supervisor'); // คนที่มีสิทธิ์ลบจริง

// ต้องระบุ ID เครื่องจักร
if (!isset($_GET['asset_id'])) { header("Location: assets.php"); exit(); }
$asset_id = $_GET['asset_id'];

// 1. ดึงข้อมูลเครื่องจักร
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$asset) die("Asset not found");

// ---------------------------------------------------------
// HANDLE ACTIONS
// ---------------------------------------------------------

// A. เพิ่ม Schedule ใหม่
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_schedule'])) {
    $task = $_POST['task_name'];
    if ($task == 'Other') {
        $task = trim($_POST['task_name_other']); 
        if (empty($task)) $task = "Special Task";
    }
    $freq = $_POST['frequency_days'];
    $last = $_POST['last_done_date'];
    $cat  = $_POST['criticality_category'];
    $next = date('Y-m-d', strtotime($last . " + $freq days"));
    
    try {
        $sql = "INSERT INTO maintenance_schedules (asset_id, task_name, frequency_days, last_done_date, next_due_date, criticality_category) 
                VALUES (:aid, :task, :freq, :last, :next, :cat)";
        $conn->prepare($sql)->execute([':aid' => $asset_id, ':task' => $task, ':freq' => $freq, ':last' => $last, ':next' => $next, ':cat' => $cat]);
        header("Location: schedule_manage.php?asset_id=" . $asset_id); exit();
    } catch (PDOException $e) { $msg = "Error: " . $e->getMessage(); }
}

// B. จัดการการลบ (Delete Workflow)
if (isset($_GET['action']) && isset($_GET['sch_id'])) {
    $sch_id = $_GET['sch_id'];
    $action = $_GET['action'];

    if ($action == 'request_delete') {
        // User ทั่วไปขอลบ -> แค่ติดธง
        $conn->prepare("UPDATE maintenance_schedules SET delete_requested = 1 WHERE id = ?")->execute([$sch_id]);
    } 
    elseif ($action == 'confirm_delete') {
        // หัวหน้าอนุมัติ -> ลบจริง
        if ($canApprove) {
            $conn->prepare("DELETE FROM maintenance_schedules WHERE id = ?")->execute([$sch_id]);
        }
    }
    elseif ($action == 'cancel_request') {
        // ยกเลิกการขอลบ (Reject) -> เอาธงออก
        if ($canApprove) {
            $conn->prepare("UPDATE maintenance_schedules SET delete_requested = 0 WHERE id = ?")->execute([$sch_id]);
        }
    }
    header("Location: schedule_manage.php?asset_id=" . $asset_id); exit();
}

// 2. ดึงรายการ Schedule
$stmt_sch = $conn->prepare("SELECT * FROM maintenance_schedules WHERE asset_id = :id ORDER BY next_due_date ASC");
$stmt_sch->execute([':id' => $asset_id]);
$schedules = $stmt_sch->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Schedule</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-pending-delete { background-color: #ffe5e5 !important; } /* สีพื้นหลังแถวที่ขอลบ */
    </style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="card shadow border-0">
        <div class="card-header bg-info text-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fa-solid fa-clock"></i> Maintenance Schedule</h5>
            <a href="assets.php" class="btn btn-sm btn-light text-dark">กลับหน้ารายการ</a>
        </div>
        <div class="card-body">
            
            <div class="d-flex align-items-center mb-4 p-3 bg-white border rounded">
                <?php if($asset['asset_image']): ?>
                    <img src="uploads/<?php echo $asset['asset_image']; ?>" style="width:60px; height:60px; object-fit:cover; border-radius:5px;" class="me-3">
                <?php endif; ?>
                <div>
                    <h5 class="mb-0 text-primary"><?php echo htmlspecialchars($asset['asset_code']); ?> : <?php echo htmlspecialchars($asset['name_en']); ?></h5>
                    <small class="text-muted">Serial: <?php echo htmlspecialchars($asset['serial_number']); ?></small>
                </div>
            </div>

            <h6 class="fw-bold">แผนการบำรุงรักษาปัจจุบัน (Active Schedules)</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Task / Inspection</th>
                            <th>Category</th>
                            <th>Frequency</th>
                            <th>Next Due</th>
                            <th>Status</th>
                            <th style="width: 150px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($schedules) > 0): ?>
                            <?php foreach($schedules as $row): 
                                $today = date('Y-m-d');
                                $due = $row['next_due_date'];
                                $days_left = (strtotime($due) - strtotime($today)) / (60 * 60 * 24);
                                
                                $status_badge = '<span class="badge bg-success">OK</span>';
                                if ($days_left < 0) $status_badge = '<span class="badge bg-danger">OVERDUE</span>';
                                elseif ($days_left <= 7) $status_badge = '<span class="badge bg-warning text-dark">DUE SOON</span>';
                                
                                $cat_text = $row['criticality_category'];
                                $cat_badge = '<span class="badge bg-secondary">CAT 4</span>';
                                if($cat_text == 'Category 1') $cat_badge = '<span class="badge bg-danger">CAT 1</span>';
                                elseif($cat_text == 'Category 2') $cat_badge = '<span class="badge bg-warning text-dark">CAT 2</span>';
                                elseif($cat_text == 'Category 3') $cat_badge = '<span class="badge bg-info text-dark">CAT 3</span>';

                                $is_requested = ($row['delete_requested'] == 1);
                                $row_class = $is_requested ? 'bg-pending-delete' : '';
                            ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td class="fw-bold">
                                    <?php echo htmlspecialchars($row['task_name']); ?>
                                    <?php if($is_requested) echo '<div class="text-danger small fst-italic"><i class="fa-solid fa-flag"></i> รออนุมัติลบ</div>'; ?>
                                </td>
                                <td><?php echo $cat_badge; ?></td>
                                <td>ทุกๆ <?php echo $row['frequency_days']; ?> วัน</td>
                                <td>
                                    <strong class="<?php echo ($days_left < 0) ? 'text-danger' : ''; ?>">
                                        <?php echo date('d/M/Y', strtotime($due)); ?>
                                    </strong>
                                </td>
                                <td><?php echo $status_badge; ?></td>
                                <td class="text-center">
                                    <?php if ($canApprove): ?>
                                        <?php if ($is_requested): ?>
                                            <div class="btn-group btn-group-sm">
                                                <a href="schedule_manage.php?asset_id=<?php echo $asset_id; ?>&action=confirm_delete&sch_id=<?php echo $row['id']; ?>" class="btn btn-danger" onclick="return confirm('ยืนยันลบแผนนี้?');">อนุมัติลบ</a>
                                                <a href="schedule_manage.php?asset_id=<?php echo $asset_id; ?>&action=cancel_request&sch_id=<?php echo $row['id']; ?>" class="btn btn-secondary">ยกเลิก</a>
                                            </div>
                                        <?php else: ?>
                                            <a href="schedule_manage.php?asset_id=<?php echo $asset_id; ?>&action=confirm_delete&sch_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบแผนนี้?');"><i class="fa-solid fa-trash"></i> ลบ</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if ($is_requested): ?>
                                            <span class="badge bg-secondary text-white">รออนุมัติ...</span>
                                        <?php else: ?>
                                            <a href="schedule_manage.php?asset_id=<?php echo $asset_id; ?>&action=request_delete&sch_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ส่งคำขอลบแผนนี้?');"><i class="fa-solid fa-trash-arrow-up"></i> ขอลบ</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted">ยังไม่มีแผนบำรุงรักษา</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <hr>

            <h6 class="fw-bold mt-4 text-primary"><i class="fa-solid fa-plus-circle"></i> เพิ่มแผนบำรุงรักษาใหม่</h6>
            
            <form method="POST" class="row g-3 align-items-end p-3 bg-light border rounded">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Inspection Type</label>
                    <select name="task_name" class="form-select" id="taskSelect" onchange="handleTaskChange()" required>
                        <option value="">-- เลือกประเภท --</option>
                        <option value="Weekly" data-days="7">Weekly (รายสัปดาห์)</option>
                        <option value="Monthly" data-days="30">Monthly (รายเดือน)</option>
                        <option value="3 Monthly" data-days="90">3 Monthly</option>
                        <option value="6 Monthly" data-days="180">6 Monthly</option>
                        <option value="Annual" data-days="365">Annual (ประจำปี)</option>
                        <option value="NDT" data-days="365">NDT</option>
                        <option value="Load Test" data-days="365">Load Test</option>
                        <option value="Thorough Exam" data-days="180">Thorough Exam</option>
                        <option value="Calibration" data-days="365">Calibration</option>
                        <option value="OEM Inspection">OEM Inspection</option>
                        <option value="Microbiology Test">Microbiology Test</option>
                        <option value="Visual Inspection">Visual Inspection</option>
                        <option value="Other">Other (ระบุเอง)</option>
                    </select>
                    <div class="mt-2" id="otherInputBox" style="display: none;">
                        <input type="text" name="task_name_other" class="form-control form-control-sm" placeholder="ระบุชื่อ..." >
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold text-danger">OPITO Criticality *</label>
                    <select name="criticality_category" class="form-select" required>
                        <option value="Category 1">Cat 1 - Safety Critical</option>
                        <option value="Category 2">Cat 2 - Technical Critical</option>
                        <option value="Category 3">Cat 3 - Business Critical</option>
                        <option value="Category 4">Cat 4 - General</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-bold">Interval (Days)</label>
                    <input type="number" name="frequency_days" id="freqInput" class="form-control" placeholder="จำนวนวัน" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Last Done</label>
                    <input type="date" name="last_done_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add_schedule" class="btn btn-primary w-100"><i class="fa-solid fa-save"></i> บันทึก</button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
function handleTaskChange() {
    var select = document.getElementById('taskSelect');
    var otherBox = document.getElementById('otherInputBox');
    var otherInput = document.querySelector('input[name="task_name_other"]');
    var freqInput = document.getElementById('freqInput');

    if (select.value === 'Other') {
        otherBox.style.display = 'block';
        otherInput.required = true;
        otherInput.focus();
    } else {
        otherBox.style.display = 'none';
        otherInput.required = false;
        otherInput.value = '';
    }

    var days = select.options[select.selectedIndex].getAttribute('data-days');
    if (days) {
        freqInput.value = days;
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>