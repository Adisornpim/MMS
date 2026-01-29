<?php
// index.php - V.Final Ultimate (With My Requests Link & Unified Notifications)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// &#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634; Header &#3651;&#3627;&#3657;&#3648;&#3611;&#3655;&#3609; UTF-8
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

// --- 1. Get User Info ---
$user_id = $_SESSION['user_id'];
try {
    $stmt_u = $conn->prepare("SELECT role, branch, fullname FROM users WHERE id = :id");
    $stmt_u->execute([':id' => $user_id]);
    $current_user = $stmt_u->fetch(PDO::FETCH_ASSOC);

    $role = $current_user['role'];
    $my_branch = $current_user['branch'];
    $fullname = $current_user['fullname'];
} catch (PDOException $e) { die("Database Error"); }

$isAdmin = ($role == 'manager' || $role == 'admin');

// --- 2. Prepare Filter Data ---
$opt_courses = $conn->query("SELECT * FROM training_courses ORDER BY course_code ASC")->fetchAll();
$opt_specs = $conn->query("SELECT * FROM opito_specs ORDER BY spec_name ASC")->fetchAll();
$opt_users = $conn->query("SELECT * FROM users ORDER BY fullname ASC")->fetchAll();

// --- 3. Receive Filter Parameters ---
$filter_time   = $_GET['filter_time'] ?? '7'; 
$filter_course = $_GET['filter_course'] ?? '';
$filter_spec   = $_GET['filter_spec'] ?? '';
$filter_risk   = $_GET['filter_risk'] ?? '';
$filter_owner  = $_GET['filter_owner'] ?? '';

// --- 4. Build Main Query ---
$params = [];
$sql = "SELECT s.*, a.asset_code, a.name_en, a.asset_image, a.branch, a.risk_level, a.status as asset_status,
               os.spec_name, u.fullname as responsible_name
        FROM maintenance_schedules s
        JOIN assets a ON s.asset_id = a.id
        LEFT JOIN opito_specs os ON a.opito_spec_id = os.id
        LEFT JOIN users u ON a.responsible_person_id = u.id
        LEFT JOIN asset_courses ac ON a.id = ac.asset_id 
        WHERE 1=1 ";

if (!$isAdmin) {
    $sql .= " AND a.branch = :mybranch ";
    $params[':mybranch'] = $my_branch;
}

// Logic: &#3595;&#3656;&#3629;&#3609;&#3591;&#3634;&#3609;&#3607;&#3637;&#3656;&#3607;&#3635;&#3648;&#3626;&#3619;&#3655;&#3592;&#3649;&#3621;&#3657;&#3623;&#3651;&#3609;&#3623;&#3633;&#3609;&#3609;&#3637;&#3657;
if ($filter_time == 'overdue') { 
    $sql .= " AND s.next_due_date < CURDATE() "; 
} else if ($filter_time == '7') { 
    $sql .= " AND s.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ";
    $sql .= " AND (s.last_done_date < CURDATE() OR s.last_done_date IS NULL) "; 
} else if ($filter_time == '30') { 
    $sql .= " AND s.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ";
    $sql .= " AND (s.last_done_date < CURDATE() OR s.last_done_date IS NULL) ";
}

if (!empty($filter_course)) { $sql .= " AND ac.course_id = :fcourse "; $params[':fcourse'] = $filter_course; }
if (!empty($filter_spec)) { $sql .= " AND a.opito_spec_id = :fspec "; $params[':fspec'] = $filter_spec; }
if (!empty($filter_risk)) { $sql .= " AND a.risk_level = :frisk "; $params[':frisk'] = $filter_risk; }
if (!empty($filter_owner)) { $sql .= " AND a.responsible_person_id = :fowner "; $params[':fowner'] = $filter_owner; }

$sql .= " GROUP BY s.id ORDER BY s.next_due_date ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$alerts = $stmt->fetchAll();

// --- 5. KPI Counts ---
$kpi_params = (!$isAdmin) ? [':branch'=>$my_branch] : [];
$branch_sql = (!$isAdmin) ? " AND branch = :branch" : "";

$ready_assets = $conn->prepare("SELECT COUNT(*) FROM assets WHERE status = 'Active' $branch_sql");
$ready_assets->execute($kpi_params);
$count_ready = $ready_assets->fetchColumn();

$repair_assets = $conn->prepare("SELECT COUNT(*) FROM assets WHERE status = 'Under Repair' $branch_sql");
$repair_assets->execute($kpi_params);
$count_repair = $repair_assets->fetchColumn();

$overdue_tasks = $conn->prepare("SELECT COUNT(*) FROM maintenance_schedules s JOIN assets a ON s.asset_id=a.id WHERE s.next_due_date < CURDATE() $branch_sql");
$overdue_tasks->execute($kpi_params);
$count_overdue = $overdue_tasks->fetchColumn();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>MMS Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; }
        .card-kpi { border: none; border-radius: 12px; color: white; transition: transform 0.2s; }
        .card-kpi:hover { transform: translateY(-3px); }
        .asset-thumb { width: 45px; height: 45px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd; }
        .filter-section { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .alert-notify { border-left: 5px solid #dc3545; background-color: #fff3cd; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-0">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fa-solid fa-screwdriver-wrench text-warning"></i> MMS System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="assets.php">Assets</a></li>
                    <li class="nav-item"><a class="nav-link" href="repair_requests.php">Repair Jobs</a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="my_requests.php"><i class="fa-solid fa-list-check"></i> My Requests</a></li>
                </ul>
                <div class="text-white me-3 d-none d-md-block">
                    <small><?php echo htmlspecialchars($fullname); ?> | <?php echo $my_branch; ?></small>
                </div>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <?php 
    if ($isAdmin) {
        $del_params = (!$role == 'admin') ? [':br' => $my_branch] : [];
        $del_where = ($role != 'admin') ? " AND a.branch = :br" : "";

        // 1. &#3627;&#3634;&#3588;&#3635;&#3586;&#3629;&#3621;&#3610; "&#3649;&#3612;&#3609;&#3610;&#3635;&#3619;&#3640;&#3591;&#3619;&#3633;&#3585;&#3625;&#3634;" (Schedule)
        $sql_sch = "SELECT s.id, s.task_name, a.asset_code, a.id as asset_id 
                    FROM maintenance_schedules s 
                    JOIN assets a ON s.asset_id = a.id 
                    WHERE s.delete_requested = 1 $del_where";
        $stmt_sch = $conn->prepare($sql_sch);
        if($role != 'admin') $stmt_sch->execute([':br' => $my_branch]); else $stmt_sch->execute();
        $req_schedules = $stmt_sch->fetchAll();

        // 2. &#3627;&#3634;&#3588;&#3635;&#3586;&#3629;&#3621;&#3610; "&#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;" (History)
        $sql_hist = "SELECT i.id, i.inspection_type, i.delete_ticket_number, a.asset_code, a.id as asset_id 
                     FROM inspections i 
                     JOIN assets a ON i.asset_id = a.id 
                     WHERE i.delete_requested = 1 $del_where";
        $stmt_hist = $conn->prepare($sql_hist);
        if($role != 'admin') $stmt_hist->execute([':br' => $my_branch]); else $stmt_hist->execute();
        $req_history = $stmt_hist->fetchAll();

        $total_req = count($req_schedules) + count($req_history);
        
        if($total_req > 0): 
    ?>
    <div class="container mt-4">
        <div class="alert alert-notify shadow-sm d-flex flex-column p-3">
            <div class="d-flex align-items-center mb-2">
                <i class="fa-solid fa-bell text-danger me-2 fa-lg"></i>
                <h6 class="fw-bold mb-0 text-dark">&#3617;&#3637;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3619;&#3629;&#3629;&#3609;&#3640;&#3617;&#3633;&#3605;&#3636;&#3621;&#3610;&#3619;&#3623;&#3617; <?php echo $total_req; ?> &#3619;&#3634;&#3618;&#3585;&#3634;&#3619;</h6>
            </div>
            
            <div class="ms-4">
                <?php if(count($req_schedules) > 0): ?>
                    <div class="mb-2">
                        <strong class="text-primary small"><i class="fa-solid fa-clock"></i> &#3649;&#3612;&#3609;&#3610;&#3635;&#3619;&#3640;&#3591;&#3619;&#3633;&#3585;&#3625;&#3634;:</strong>
                        <?php foreach($req_schedules as $r): ?>
                            <div class="d-inline-block me-2 mb-1">
                                <span class="badge bg-white text-dark border">
                                    <?php echo htmlspecialchars($r['asset_code']); ?>: <?php echo htmlspecialchars($r['task_name']); ?>
                                </span>
                                <a href="schedule_manage.php?asset_id=<?php echo $r['asset_id']; ?>" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 0.7rem;">&#3592;&#3633;&#3604;&#3585;&#3634;&#3619;</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if(count($req_history) > 0): ?>
                    <div>
                        <strong class="text-success small"><i class="fa-solid fa-file-contract"></i> &#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;:</strong>
                        <?php foreach($req_history as $r): ?>
                            <div class="d-inline-block me-2 mb-1">
                                <span class="badge bg-white text-dark border">
                                    <?php echo htmlspecialchars($r['asset_code']); ?> (Ticket: <?php echo htmlspecialchars($r['delete_ticket_number']); ?>)
                                </span>
                                <a href="inspection_history.php?asset_id=<?php echo $r['asset_id']; ?>" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 0.7rem;">&#3592;&#3633;&#3604;&#3585;&#3634;&#3619;</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; } ?>
    <div class="container mb-5 mt-4">
        
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-kpi bg-success shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div><p class="small mb-1 text-uppercase">Ready to Use</p><h2 class="fw-bold mb-0"><?php echo $count_ready; ?></h2></div>
                        <i class="fa-solid fa-circle-check fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-kpi bg-danger shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div><p class="small mb-1 text-uppercase">Under Repair</p><h2 class="fw-bold mb-0"><?php echo $count_repair; ?></h2></div>
                        <i class="fa-solid fa-screwdriver-wrench fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-kpi bg-warning text-dark shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div><p class="small mb-1 text-uppercase">Overdue Tasks</p><h2 class="fw-bold mb-0"><?php echo $count_overdue; ?></h2></div>
                        <i class="fa-solid fa-clock-rotate-left fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="filter-section">
            <h6 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-filter"></i> Advanced Filters</h6>
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="small fw-bold">Timeframe</label>
                    <select name="filter_time" class="form-select form-select-sm">
                        <option value="7" <?php echo ($filter_time=='7')?'selected':''; ?>>Next 7 Days</option>
                        <option value="30" <?php echo ($filter_time=='30')?'selected':''; ?>>Next 30 Days</option>
                        <option value="overdue" <?php echo ($filter_time=='overdue')?'selected':''; ?>>Overdue Only</option>
                        <option value="all" <?php echo ($filter_time=='all')?'selected':''; ?>>All Tasks</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold">Training Course</label>
                    <select name="filter_course" class="form-select form-select-sm">
                        <option value="">-- All Courses --</option>
                        <?php foreach($opt_courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($filter_course==$c['id'])?'selected':''; ?>>
                                <?php echo htmlspecialchars($c['course_code']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold">OPITO Spec</label>
                    <select name="filter_spec" class="form-select form-select-sm">
                        <option value="">-- All Specs --</option>
                        <?php foreach($opt_specs as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo ($filter_spec==$s['id'])?'selected':''; ?>>
                                <?php echo htmlspecialchars($s['spec_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold">Risk Level</label>
                    <select name="filter_risk" class="form-select form-select-sm">
                        <option value="">-- All Risks --</option>
                        <option value="Low" <?php echo ($filter_risk=='Low')?'selected':''; ?>>Low Risk</option>
                        <option value="Medium" <?php echo ($filter_risk=='Medium')?'selected':''; ?>>Medium Risk</option>
                        <option value="High" <?php echo ($filter_risk=='High')?'selected':''; ?>>High Risk</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold">Owner</label>
                    <select name="filter_owner" class="form-select form-select-sm">
                        <option value="">-- All Owners --</option>
                        <?php foreach($opt_users as $u): ?>
                            <option value="<?php echo $u['id']; ?>" <?php echo ($filter_owner==$u['id'])?'selected':''; ?>>
                                <?php echo htmlspecialchars($u['fullname']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-search"></i> Go</button>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-calendar-check text-primary"></i> Maintenance Schedule</h5>
                
                <div class="d-flex align-items-center">
                    <button class="btn btn-sm btn-outline-secondary me-2 shadow-sm" onclick="window.location.reload()" title="Refresh Data">
                        <i class="fa-solid fa-arrows-rotate"></i> Refresh
                    </button>
                    <span class="badge bg-light text-dark border">Showing: <?php echo count($alerts); ?> tasks</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 80px;">Img</th>
                                <th>Asset Info / Status</th>
                                <th>Task / Risk</th>
                                <th>Due Date</th>
                                <th>Owner</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alerts as $row): 
                                $due_ts = strtotime($row['next_due_date']);
                                $is_late = ($due_ts < strtotime(date('Y-m-d')));
                                
                                $risk_color = 'success';
                                if($row['risk_level'] == 'High') $risk_color = 'danger';
                                if($row['risk_level'] == 'Medium') $risk_color = 'warning text-dark';

                                $status_badge = '';
                                if ($row['asset_status'] == 'Active') {
                                    $status_badge = '<span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-check-circle"></i> Ready to Use</span>';
                                } elseif ($row['asset_status'] == 'Under Repair') {
                                    $status_badge = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-screwdriver-wrench"></i> Under Repair</span>';
                                } elseif ($row['asset_status'] == 'Out of Service') {
                                    $status_badge = '<span class="badge bg-dark"><i class="fa-solid fa-ban"></i> Out of Service</span>';
                                }
                            ?>
                            <tr class="<?php echo $is_late ? 'table-danger' : ''; ?>">
                                <td class="ps-3">
                                    <?php if($row['asset_image']): ?>
                                        <img src="uploads/<?php echo $row['asset_image']; ?>" class="asset-thumb">
                                    <?php else: ?>
                                        <div class="bg-light text-muted d-flex align-items-center justify-content-center rounded" style="width:45px;height:45px;">-</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary"><?php echo htmlspecialchars($row['asset_code']); ?></div>
                                    <div class="small"><?php echo htmlspecialchars($row['name_en']); ?></div>
                                    <div class="mt-1"><?php echo $status_badge; ?></div>
                                    <?php if($row['spec_name']): ?>
                                        <div class="mt-1"><span class="badge bg-light text-secondary border"><i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($row['spec_name']); ?></span></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($row['task_name']); ?></div>
                                    <span class="badge bg-<?php echo $risk_color; ?> rounded-pill" style="font-size: 0.65rem;">
                                        <?php echo htmlspecialchars($row['risk_level']); ?> Risk
                                    </span>
                                </td>
                                <td class="fw-bold <?php echo $is_late ? 'text-danger' : ''; ?>">
                                    <?php echo date('d/m/Y', $due_ts); ?>
                                    <?php if($is_late) echo '<div class="small text-danger">OVERDUE</div>'; ?>
                                </td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($row['responsible_name']); ?></small></td>
                                <td class="text-center">
                                    <?php if ($row['asset_status'] == 'Under Repair'): ?>
                                        <a href="inspection_add.php?asset_id=<?php echo $row['asset_id']; ?>&task_type=<?php echo urlencode($row['task_name']); ?>" 
                                           class="btn btn-sm btn-warning shadow-sm" title="Asset is under repair">
                                            <i class="fa-solid fa-triangle-exclamation"></i> Check
                                        </a>
                                    <?php else: ?>
                                        <a href="inspection_add.php?asset_id=<?php echo $row['asset_id']; ?>&task_type=<?php echo urlencode($row['task_name']); ?>" 
                                           class="btn btn-sm btn-primary shadow-sm">
                                            <i class="fa-solid fa-clipboard-check"></i> Check
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($alerts)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">No upcoming tasks found matching your filters.</td></tr>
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