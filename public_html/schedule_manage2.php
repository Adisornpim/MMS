<?php
// schedule_manage.php - &#3611;&#3619;&#3633;&#3610;&#3611;&#3619;&#3640;&#3591; (&#3648;&#3614;&#3636;&#3656;&#3617; Microbiology & Other)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

// &#3605;&#3657;&#3629;&#3591;&#3619;&#3632;&#3610;&#3640; ID &#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;&#3607;&#3637;&#3656;&#3592;&#3632;&#3592;&#3633;&#3604;&#3585;&#3634;&#3619;
if (!isset($_GET['asset_id'])) { header("Location: assets.php"); exit(); }
$asset_id = $_GET['asset_id'];

// 1. &#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;&#3617;&#3634;&#3650;&#3594;&#3623;&#3660;&#3627;&#3633;&#3623;&#3586;&#3657;&#3629;
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$asset) die("Asset not found");

// 2. &#3604;&#3638;&#3591;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619; Schedule &#3607;&#3637;&#3656;&#3605;&#3633;&#3657;&#3591;&#3652;&#3623;&#3657;&#3649;&#3621;&#3657;&#3623;
$stmt_sch = $conn->prepare("SELECT * FROM maintenance_schedules WHERE asset_id = :id ORDER BY next_due_date ASC");
$stmt_sch->execute([':id' => $asset_id]);
$schedules = $stmt_sch->fetchAll();

// 3. &#3648;&#3614;&#3636;&#3656;&#3617; Schedule &#3651;&#3627;&#3617;&#3656;
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_schedule'])) {
    
    $task = $_POST['task_name'];
    
    // --- [&#3648;&#3614;&#3636;&#3656;&#3617;&#3651;&#3627;&#3617;&#3656;] &#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;&#3623;&#3656;&#3634;&#3648;&#3621;&#3639;&#3629;&#3585; Other &#3627;&#3619;&#3639;&#3629;&#3652;&#3617;&#3656; ---
    if ($task == 'Other') {
        $task = trim($_POST['task_name_other']); // &#3619;&#3633;&#3610;&#3588;&#3656;&#3634;&#3592;&#3634;&#3585;&#3594;&#3656;&#3629;&#3591;&#3585;&#3619;&#3629;&#3585;&#3648;&#3629;&#3591;
        if (empty($task)) $task = "Special Task"; // &#3588;&#3656;&#3634; Default &#3585;&#3633;&#3609;&#3648;&#3627;&#3609;&#3637;&#3618;&#3623;
    }
    // ---------------------------------------------

    $freq = $_POST['frequency_days'];
    $last = $_POST['last_done_date'];
    
    // &#3588;&#3635;&#3609;&#3623;&#3603;&#3623;&#3633;&#3609;&#3588;&#3619;&#3610;&#3585;&#3635;&#3627;&#3609;&#3604; (Next Due = Last Done + Frequency)
    $next = date('Y-m-d', strtotime($last . " + $freq days"));
    
    try {
        $sql = "INSERT INTO maintenance_schedules (asset_id, task_name, frequency_days, last_done_date, next_due_date) 
                VALUES (:aid, :task, :freq, :last, :next)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':aid' => $asset_id, ':task' => $task, ':freq' => $freq, ':last' => $last, ':next' => $next]);
        
        // Refresh &#3627;&#3609;&#3657;&#3634;
        header("Location: schedule_manage.php?asset_id=" . $asset_id);
        exit();
    } catch (PDOException $e) { $msg = "Error: " . $e->getMessage(); }
}

// 4. &#3621;&#3610; Schedule
if (isset($_GET['delete_id'])) {
    $conn->prepare("DELETE FROM maintenance_schedules WHERE id = ?")->execute([$_GET['delete_id']]);
    header("Location: schedule_manage.php?asset_id=" . $asset_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Schedule</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="card shadow border-0">
        <div class="card-header bg-info text-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fa-solid fa-clock"></i> Maintenance Schedule</h5>
            <a href="assets.php" class="btn btn-sm btn-light text-dark">&#3585;&#3621;&#3633;&#3610;&#3627;&#3609;&#3657;&#3634;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;</a>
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

            <h6 class="fw-bold">&#3649;&#3612;&#3609;&#3585;&#3634;&#3619;&#3610;&#3635;&#3619;&#3640;&#3591;&#3619;&#3633;&#3585;&#3625;&#3634;&#3611;&#3633;&#3592;&#3592;&#3640;&#3610;&#3633;&#3609; (Active Schedules)</h6>
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Task / Inspection</th>
                        <th>Frequency</th>
                        <th>Last Done</th>
                        <th>Next Due</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($schedules) > 0): ?>
                        <?php foreach($schedules as $row): 
                            // &#3588;&#3635;&#3609;&#3623;&#3603;&#3626;&#3606;&#3634;&#3609;&#3632;
                            $today = date('Y-m-d');
                            $due = $row['next_due_date'];
                            $days_left = (strtotime($due) - strtotime($today)) / (60 * 60 * 24);
                            
                            $status_badge = '<span class="badge bg-success">OK</span>';
                            if ($days_left < 0) $status_badge = '<span class="badge bg-danger">OVERDUE</span>';
                            elseif ($days_left <= 7) $status_badge = '<span class="badge bg-warning text-dark">DUE SOON</span>';
                        ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($row['task_name']); ?></td>
                            <td>&#3607;&#3640;&#3585;&#3654; <?php echo $row['frequency_days']; ?> &#3623;&#3633;&#3609;</td>
                            <td><?php echo date('d/M/Y', strtotime($row['last_done_date'])); ?></td>
                            <td>
                                <strong class="<?php echo ($days_left < 0) ? 'text-danger' : ''; ?>">
                                    <?php echo date('d/M/Y', strtotime($due)); ?>
                                </strong>
                                <br><small class="text-muted">(<?php echo ($days_left > 0) ? "&#3629;&#3637;&#3585; ".ceil($days_left)." &#3623;&#3633;&#3609;" : "&#3648;&#3621;&#3618;&#3617;&#3634; ".abs(ceil($days_left))." &#3623;&#3633;&#3609;"; ?>)</small>
                            </td>
                            <td><?php echo $status_badge; ?></td>
                            <td>
                                <a href="schedule_manage.php?asset_id=<?php echo $asset_id; ?>&delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('&#3618;&#3639;&#3609;&#3618;&#3633;&#3609;&#3585;&#3634;&#3619;&#3621;&#3610;&#3649;&#3612;&#3609;&#3609;&#3637;&#3657;?');"><i class="fa-solid fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted">&#3618;&#3633;&#3591;&#3652;&#3617;&#3656;&#3652;&#3604;&#3657;&#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634;&#3649;&#3612;&#3609;&#3610;&#3635;&#3619;&#3640;&#3591;&#3619;&#3633;&#3585;&#3625;&#3634;</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <hr>

            <h6 class="fw-bold mt-4 text-primary"><i class="fa-solid fa-plus-circle"></i> &#3648;&#3614;&#3636;&#3656;&#3617;&#3649;&#3612;&#3609;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;&#3651;&#3627;&#3617;&#3656;</h6>
            
            <form method="POST" class="row g-3 align-items-end p-3 bg-light border rounded">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Inspection Type</label>
                    
                    <select name="task_name" class="form-select" id="taskSelect" onchange="handleTaskChange()">
                        <option value="">-- &#3648;&#3621;&#3639;&#3629;&#3585;&#3611;&#3619;&#3632;&#3648;&#3616;&#3607; --</option>
                        <option value="Weekly" data-days="7">Weekly (&#3619;&#3634;&#3618;&#3626;&#3633;&#3611;&#3604;&#3634;&#3627;&#3660;)</option>
                        <option value="Monthly" data-days="30">Monthly (&#3619;&#3634;&#3618;&#3648;&#3604;&#3639;&#3629;&#3609;)</option>
                        <option value="3 Monthly" data-days="90">3 Monthly / 90 Days</option>
                        <option value="6 Monthly" data-days="180">6 Monthly</option>
                        <option value="Annual" data-days="365">Annual (&#3611;&#3619;&#3632;&#3592;&#3635;&#3611;&#3637;)</option>
                        <option value="NDT" data-days="365">NDT (Non-Destructive Test)</option>
                        <option value="Load Test" data-days="365">Load Test</option>
                        <option value="Thorough Exam" data-days="180">Thorough Exam</option>
                        <option value="Calibration" data-days="365">Calibration</option>
                        <option value="OEM Inspection" data-days="365">OEM Annual Inspection</option>
                        
                        <option value="Microbiology Test">Microbiology Test</option>
                        <option value="Other">Other (&#3619;&#3632;&#3610;&#3640;&#3648;&#3629;&#3591;)</option>
                    </select>

                    <div class="mt-2" id="otherInputBox" style="display: none;">
                        <input type="text" name="task_name_other" class="form-control form-control-sm" placeholder="&#3619;&#3632;&#3610;&#3640;&#3594;&#3639;&#3656;&#3629;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;..." >
                    </div>
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-bold">Interval (Days)</label>
                    <input type="number" name="frequency_days" id="freqInput" class="form-control" placeholder="&#3592;&#3635;&#3609;&#3623;&#3609;&#3623;&#3633;&#3609;" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Last Done Date (&#3607;&#3635;&#3621;&#3656;&#3634;&#3626;&#3640;&#3604;&#3648;&#3617;&#3639;&#3656;&#3629;)</label>
                    <input type="date" name="last_done_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" name="add_schedule" class="btn btn-primary w-100"><i class="fa-solid fa-save"></i> &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3605;&#3634;&#3619;&#3634;&#3591;</button>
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

    // 1. &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;&#3594;&#3656;&#3629;&#3591; Other
    if (select.value === 'Other') {
        otherBox.style.display = 'block';
        otherInput.required = true;
        otherInput.focus();
    } else {
        otherBox.style.display = 'none';
        otherInput.required = false;
        otherInput.value = ''; // &#3648;&#3588;&#3621;&#3637;&#3618;&#3619;&#3660;&#3588;&#3656;&#3634;
    }

    // 2. &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;&#3592;&#3635;&#3609;&#3623;&#3609;&#3623;&#3633;&#3609;&#3629;&#3633;&#3605;&#3650;&#3609;&#3617;&#3633;&#3605;&#3636; (&#3606;&#3657;&#3634;&#3617;&#3637; data-days)
    var days = select.options[select.selectedIndex].getAttribute('data-days');
    if (days) {
        freqInput.value = days;
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>