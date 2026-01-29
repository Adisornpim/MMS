<?php
// assets.php - V.Final Sticker Edition (Printable QR Asset Tags)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

// --- 1. Get User Info ---
$user_id = $_SESSION['user_id'];
$stmt_u = $conn->prepare("SELECT role, branch, fullname FROM users WHERE id = :id");
$stmt_u->execute([':id' => $user_id]);
$current_user = $stmt_u->fetch(PDO::FETCH_ASSOC);

$role = $current_user['role'];
$my_branch = $current_user['branch'];
$fullname = $current_user['fullname'];
$isAdmin = ($role == 'manager' || $role == 'admin');

// --- 2. Prepare Dropdowns ---
$opt_courses = $conn->query("SELECT * FROM training_courses ORDER BY course_code ASC")->fetchAll();
$opt_specs = $conn->query("SELECT * FROM opito_specs ORDER BY spec_name ASC")->fetchAll();
$opt_users = $conn->query("SELECT * FROM users ORDER BY fullname ASC")->fetchAll();
$opt_locs = $conn->query("SELECT DISTINCT location FROM assets WHERE location IS NOT NULL AND location != '' ORDER BY location ASC")->fetchAll();

// --- 3. Receive Parameters ---
$view = $_GET['view'] ?? 'list';
$search = $_GET['search'] ?? '';

$filter_status = $_GET['status'] ?? '';
$filter_risk   = $_GET['risk'] ?? '';
$filter_course = $_GET['course'] ?? '';
$filter_spec   = $_GET['spec'] ?? '';
$filter_owner  = $_GET['owner'] ?? '';
$filter_location = $_GET['location'] ?? '';

// --- 4. Build Query ---
$params = [];
$sql = "SELECT DISTINCT a.*, u.fullname as owner_name, os.spec_name 
        FROM assets a 
        LEFT JOIN users u ON a.responsible_person_id = u.id 
        LEFT JOIN opito_specs os ON a.opito_spec_id = os.id
        LEFT JOIN asset_courses ac ON a.id = ac.asset_id 
        WHERE 1=1 ";

// Permission
if ($isAdmin) {
    if ($role != 'admin') {
        $sql .= " AND a.branch = :branch ";
        $params[':branch'] = $my_branch;
    }
} else {
    $sql .= " AND a.responsible_person_id = :uid ";
    $params[':uid'] = $user_id;
}

// Search & Filters
if (!empty($search)) {
    $sql .= " AND (a.asset_code LIKE :s OR a.name_en LIKE :s OR a.serial_number LIKE :s) ";
    $params[':s'] = "%$search%";
}
if (!empty($filter_status)) { $sql .= " AND a.status = :fst "; $params[':fst'] = $filter_status; }
if (!empty($filter_risk)) { $sql .= " AND a.risk_level = :frk "; $params[':frk'] = $filter_risk; }
if (!empty($filter_course)) { $sql .= " AND ac.course_id = :fcourse "; $params[':fcourse'] = $filter_course; }
if (!empty($filter_spec)) { $sql .= " AND a.opito_spec_id = :fspec "; $params[':fspec'] = $filter_spec; }
if (!empty($filter_owner)) { $sql .= " AND a.responsible_person_id = :fowner "; $params[':fowner'] = $filter_owner; }
if (!empty($filter_location)) { $sql .= " AND a.location = :floc "; $params[':floc'] = $filter_location; }

$sql .= " ORDER BY a.location ASC, a.id DESC"; 

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- 5. Grouping Logic ---
$grouped_assets = [];
if ($view == 'group') {
    foreach ($assets as $asset) {
        $loc = trim($asset['location']);
        if (empty($loc)) $loc = "Unassigned Location"; 
        $grouped_assets[$loc][] = $asset;
    }
    ksort($grouped_assets); 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; }
        .asset-card { transition: transform 0.2s; border: none; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .asset-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .card-img-top { height: 160px; object-fit: cover; border-bottom: 1px solid #eee; }
        .asset-thumb-list { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; }
        .filter-bar { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .form-label-sm { font-size: 0.8rem; font-weight: bold; color: #6c757d; margin-bottom: 2px; }
        .accordion-button:not(.collapsed) { background-color: #e7f1ff; color: #0d6efd; }
        .accordion-button { font-weight: bold; }

        /* --- STICKER PRINT STYLES --- */
        #stickerContent {
            border: 2px solid #000;
            padding: 15px;
            background: #fff;
            text-align: center;
            border-radius: 8px;
            margin: 0 auto;
            max-width: 350px; /* &#3586;&#3609;&#3634;&#3604;&#3626;&#3605;&#3636;&#3658;&#3585;&#3648;&#3585;&#3629;&#3619;&#3660; */
        }
        .sticker-title { font-weight: 900; font-size: 1.4rem; text-transform: uppercase; margin-bottom: 5px; color: #000; }
        .sticker-subtitle { font-size: 0.9rem; color: #333; margin-bottom: 10px; font-weight: bold; }
        .sticker-info { text-align: left; font-size: 0.85rem; margin-top: 10px; border-top: 1px dashed #aaa; padding-top: 10px; color: #000; }
        .sticker-label { font-weight: bold; display: inline-block; width: 60px; }

        @media print {
            body * { visibility: hidden; } /* &#3595;&#3656;&#3629;&#3609;&#3607;&#3640;&#3585;&#3629;&#3618;&#3656;&#3634;&#3591; */
            #qrModal, #qrModal * { visibility: visible; } /* &#3650;&#3594;&#3623;&#3660;&#3648;&#3593;&#3614;&#3634;&#3632; Modal */
            #qrModal { position: absolute; left: 0; top: 0; margin: 0; padding: 0; width: 100%; height: 100%; background: white; }
            .modal-dialog { margin: 0; width: 100%; max-width: 100%; }
            .modal-content { border: none; box-shadow: none; }
            .no-print { display: none !important; } /* &#3595;&#3656;&#3629;&#3609;&#3611;&#3640;&#3656;&#3617;&#3605;&#3656;&#3634;&#3591;&#3654; &#3605;&#3629;&#3609;&#3614;&#3636;&#3617;&#3614;&#3660; */
            #stickerContent { border: 2px solid black; width: 300px; margin: 20px auto; page-break-inside: avoid; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fa-solid fa-screwdriver-wrench text-warning"></i> MMS System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="assets.php">Assets</a></li>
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

    <div class="container mt-4 mb-5">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold"><i class="fa-solid fa-boxes-stacked text-primary"></i> Assets (&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;)</h4>
            <?php if ($isAdmin): ?>
                <a href="asset_add.php" class="btn btn-success shadow-sm"><i class="fa-solid fa-plus"></i> Add New</a>
            <?php endif; ?>
        </div>

        <div class="filter-bar">
            <form method="GET">
                <input type="hidden" name="view" value="<?php echo htmlspecialchars($view); ?>">

                <div class="row g-2 mb-2">
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label-sm">Search</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-search"></i></span>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Code, Name, Serial..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label-sm">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <option value="Active" <?php echo ($filter_status=='Active')?'selected':''; ?>>Active</option>
                            <option value="Under Repair" <?php echo ($filter_status=='Under Repair')?'selected':''; ?>>Repair</option>
                            <option value="Out of Service" <?php echo ($filter_status=='Out of Service')?'selected':''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label-sm">Risk</label>
                        <select name="risk" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <option value="High" <?php echo ($filter_risk=='High')?'selected':''; ?>>High</option>
                            <option value="Medium" <?php echo ($filter_risk=='Medium')?'selected':''; ?>>Medium</option>
                            <option value="Low" <?php echo ($filter_risk=='Low')?'selected':''; ?>>Low</option>
                        </select>
                    </div>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label-sm">Location</label>
                        <select name="location" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <?php foreach($opt_locs as $l): ?>
                                <option value="<?php echo $l['location']; ?>" <?php echo ($filter_location==$l['location'])?'selected':''; ?>><?php echo htmlspecialchars($l['location']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label-sm">Owner</label>
                        <select name="owner" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <?php foreach($opt_users as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo ($filter_owner==$u['id'])?'selected':''; ?>><?php echo htmlspecialchars($u['fullname']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label-sm">Course</label>
                        <select name="course" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <?php foreach($opt_courses as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo ($filter_course==$c['id'])?'selected':''; ?>><?php echo htmlspecialchars($c['course_code']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label-sm">Spec</label>
                        <select name="spec" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <?php foreach($opt_specs as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo ($filter_spec==$s['id'])?'selected':''; ?>><?php echo htmlspecialchars($s['spec_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-12 col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fa-solid fa-filter"></i> Filter</button>
                        <a href="assets.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-times"></i></a>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-12 text-end">
                        <div class="btn-group shadow-sm" role="group">
                            <a href="?view=list&<?php echo http_build_query(array_merge($_GET, ['view'=>'list'])); ?>" class="btn btn-sm btn-outline-secondary <?php echo ($view=='list')?'active':''; ?>"><i class="fa-solid fa-list"></i> List</a>
                            <a href="?view=card&<?php echo http_build_query(array_merge($_GET, ['view'=>'card'])); ?>" class="btn btn-sm btn-outline-secondary <?php echo ($view=='card')?'active':''; ?>"><i class="fa-solid fa-grip"></i> Grid</a>
                            <a href="?view=group&<?php echo http_build_query(array_merge($_GET, ['view'=>'group'])); ?>" class="btn btn-sm btn-outline-secondary <?php echo ($view=='group')?'active':''; ?>"><i class="fa-solid fa-layer-group"></i> Group</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <?php if(count($assets) == 0): ?>
            <div class="alert alert-warning text-center"><i class="fa-solid fa-triangle-exclamation"></i> &#3652;&#3617;&#3656;&#3614;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;</div>
        <?php else: ?>

            <?php if ($view == 'list'): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Img</th>
                                        <th>Code / Name</th>
                                        <th>Spec / Course</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Owner</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assets as $row): 
                                        $status_badge = '<span class="badge bg-secondary">Unknown</span>';
                                        if ($row['status'] == 'Active') $status_badge = '<span class="badge bg-success bg-opacity-10 text-success border border-success">Ready</span>';
                                        elseif ($row['status'] == 'Under Repair') $status_badge = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Repair</span>';
                                        elseif ($row['status'] == 'Out of Service') $status_badge = '<span class="badge bg-dark">Inactive</span>';
                                        
                                        // Prepare data for JS
                                        $js_code = htmlspecialchars($row['asset_code'], ENT_QUOTES);
                                        $js_name = htmlspecialchars($row['name_en'], ENT_QUOTES);
                                        $js_serial = htmlspecialchars($row['serial_number'] ?? '-', ENT_QUOTES);
                                        $js_owner = htmlspecialchars($row['owner_name'] ?? '-', ENT_QUOTES);
                                    ?>
                                    <tr>
                                        <td class="ps-3">
                                            <?php if($row['asset_image']): ?>
                                                <img src="uploads/<?php echo $row['asset_image']; ?>" class="asset-thumb-list">
                                            <?php else: ?>
                                                <div class="asset-thumb-list bg-light d-flex align-items-center justify-content-center text-muted"><i class="fa-solid fa-image"></i></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary"><?php echo htmlspecialchars($row['asset_code']); ?></div>
                                            <div class="small"><?php echo htmlspecialchars($row['name_en']); ?></div>
                                            <div class="small text-muted">S/N: <?php echo htmlspecialchars($row['serial_number']); ?></div>
                                        </td>
                                        <td>
                                            <?php if($row['spec_name']): ?>
                                                <span class="badge bg-light text-dark border mb-1"><?php echo htmlspecialchars($row['spec_name']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><div class="small text-dark"><i class="fa-solid fa-map-pin text-danger"></i> <?php echo htmlspecialchars($row['location']); ?></div></td>
                                        <td><?php echo $status_badge; ?></td>
                                        <td><small class="text-muted"><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($row['owner_name']); ?></small></td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <a href="asset_edit.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                                <a href="schedule_manage.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-outline-info" title="PM"><i class="fa-solid fa-calendar"></i></a>
                                                <a href="inspection_history.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-outline-primary" title="History"><i class="fa-solid fa-clock-rotate-left"></i></a>
                                                
                                                <button class="btn btn-outline-dark" onclick="showQR('<?php echo $row['id']; ?>', '<?php echo $js_code; ?>', '<?php echo $js_name; ?>', '<?php echo $js_serial; ?>', '<?php echo $js_owner; ?>')" title="Sticker"><i class="fa-solid fa-qrcode"></i></button>
                                                
                                                <a href="report_issue.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-outline-warning text-dark" title="Report"><i class="fa-solid fa-triangle-exclamation"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($view == 'card'): ?>
                <div class="row g-4">
                    <?php foreach ($assets as $row): 
                         $status_color = ($row['status'] == 'Active') ? 'success' : (($row['status'] == 'Under Repair') ? 'danger' : 'dark');
                         
                         $js_code = htmlspecialchars($row['asset_code'], ENT_QUOTES);
                         $js_name = htmlspecialchars($row['name_en'], ENT_QUOTES);
                         $js_serial = htmlspecialchars($row['serial_number'] ?? '-', ENT_QUOTES);
                         $js_owner = htmlspecialchars($row['owner_name'] ?? '-', ENT_QUOTES);
                    ?>
                    <div class="col-md-6 col-lg-4 col-xl-3">
                        <div class="card asset-card h-100">
                            <div class="position-relative">
                                <?php if($row['asset_image']): ?>
                                    <img src="uploads/<?php echo $row['asset_image']; ?>" class="card-img-top">
                                <?php else: ?>
                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center text-muted"><i class="fa-solid fa-image fa-3x"></i></div>
                                <?php endif; ?>
                                <span class="position-absolute top-0 end-0 badge bg-<?php echo $status_color; ?> m-2 shadow-sm"><?php echo $row['status']; ?></span>
                            </div>
                            <div class="card-body">
                                <h6 class="card-title fw-bold text-primary mb-1"><?php echo htmlspecialchars($row['asset_code']); ?></h6>
                                <p class="card-text small text-dark mb-2 text-truncate"><?php echo htmlspecialchars($row['name_en']); ?></p>
                                
                                <div class="small text-muted mb-2"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($row['location']); ?></div>
                                <div class="small text-muted mb-3"><i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($row['owner_name']); ?></div>

                                <?php if($row['spec_name']): ?><div class="mb-3"><span class="badge bg-light text-dark border w-100"><?php echo htmlspecialchars($row['spec_name']); ?></span></div><?php endif; ?>

                                <div class="d-grid gap-2">
                                    <div class="btn-group">
                                        <a href="schedule_manage.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-info">PM</a>
                                        <a href="inspection_history.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary">History</a>
                                        <button class="btn btn-sm btn-outline-dark" onclick="showQR('<?php echo $row['id']; ?>', '<?php echo $js_code; ?>', '<?php echo $js_name; ?>', '<?php echo $js_serial; ?>', '<?php echo $js_owner; ?>')"><i class="fa-solid fa-qrcode"></i></button>
                                    </div>
                                    <a href="report_issue.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">Report</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($view == 'group'): ?>
                <div class="accordion" id="accordionLocation">
                    <?php $idx = 0; foreach ($grouped_assets as $location_name => $items): $idx++; ?>
                        <div class="accordion-item mb-3 shadow-sm border rounded overflow-hidden">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?php echo ($idx > 1) ? 'collapsed' : ''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $idx; ?>">
                                    <i class="fa-solid fa-map-location-dot me-2"></i> <?php echo htmlspecialchars($location_name); ?> <span class="badge bg-secondary ms-2"><?php echo count($items); ?></span>
                                </button>
                            </h2>
                            <div id="collapse<?php echo $idx; ?>" class="accordion-collapse collapse <?php echo ($idx === 1) ? 'show' : ''; ?>" data-bs-parent="#accordionLocation">
                                <div class="accordion-body bg-light">
                                    <div class="row g-3">
                                        <?php foreach ($items as $row): 
                                            $status_color = ($row['status'] == 'Active') ? 'success' : 'danger';
                                            
                                            $js_code = htmlspecialchars($row['asset_code'], ENT_QUOTES);
                                            $js_name = htmlspecialchars($row['name_en'], ENT_QUOTES);
                                            $js_serial = htmlspecialchars($row['serial_number'] ?? '-', ENT_QUOTES);
                                            $js_owner = htmlspecialchars($row['owner_name'] ?? '-', ENT_QUOTES);
                                        ?>
                                        <div class="col-md-6 col-lg-4 col-xl-3">
                                            <div class="card h-100 border-0 shadow-sm">
                                                <div class="card-body d-flex align-items-center">
                                                    <?php if($row['asset_image']): ?>
                                                        <img src="uploads/<?php echo $row['asset_image']; ?>" class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-secondary bg-opacity-10 rounded me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="fa-solid fa-image"></i></div>
                                                    <?php endif; ?>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-0 fw-bold text-primary" style="font-size: 0.9rem;"><?php echo htmlspecialchars($row['asset_code']); ?></h6>
                                                        <div class="small text-muted text-truncate" style="max-width: 150px;"><?php echo htmlspecialchars($row['name_en']); ?></div>
                                                        <span class="badge bg-<?php echo $status_color; ?>" style="font-size: 0.65rem;"><?php echo $row['status']; ?></span>
                                                    </div>
                                                    
                                                    <div class="ms-2 d-flex flex-column">
                                                        <a href="inspection_history.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary mb-1 py-0 px-2" title="History"><i class="fa-solid fa-clock-rotate-left" style="font-size: 0.8rem;"></i></a>
                                                        <button class="btn btn-sm btn-light border py-0 px-2" onclick="showQR('<?php echo $row['id']; ?>', '<?php echo $js_code; ?>', '<?php echo $js_name; ?>', '<?php echo $js_serial; ?>', '<?php echo $js_owner; ?>')"><i class="fa-solid fa-qrcode" style="font-size: 0.8rem;"></i></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <div class="modal fade" id="qrModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white p-2 no-print">
                    <h6 class="modal-title mx-auto"><i class="fa-solid fa-print"></i> Print Asset Sticker</h6>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    
                    <div id="stickerContent">
                        <div class="sticker-title">ASSET TAG</div>
                        <img id="qrImage" src="" alt="QR" style="width: 150px; height: 150px;">
                        
                        <h4 class="mt-2 mb-0 fw-bold" id="stCode">CODE</h4>
                        <div class="sticker-subtitle" id="stName">Name</div>
                        
                        <div class="sticker-info">
                            <div><span class="sticker-label">S/N:</span> <span id="stSerial">-</span></div>
                            <div><span class="sticker-label">Owner:</span> <span id="stOwner">-</span></div>
                        </div>
                    </div>

                    <div class="text-center mt-3 no-print">
                        <button class="btn btn-primary w-100 mb-2" onclick="window.print()">
                            <i class="fa-solid fa-print"></i> Print Sticker
                        </button>
                        <div class="small text-muted">
                            <i class="fa-solid fa-info-circle"></i> Use standard label printer or A4 paper.
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showQR(id, code, name, serial, owner) {
            let baseUrl = window.location.origin + window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));
            let targetUrl = baseUrl + '/report_issue.php?asset_id=' + id;
            let qrApi = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" + encodeURIComponent(targetUrl);
            
            document.getElementById('qrImage').src = qrApi;
            document.getElementById('stCode').innerText = code;
            document.getElementById('stName').innerText = name;
            document.getElementById('stSerial').innerText = serial;
            document.getElementById('stOwner').innerText = owner;
            
            new bootstrap.Modal(document.getElementById('qrModal')).show();
        }
    </script>
</body>
</html>