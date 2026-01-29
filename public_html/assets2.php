<?php
// assets.php - V.16.1 (Single File Version - Fixed Error)
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

// 1. &#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; Login
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

// &#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621; User
try {
    $stmt_u = $conn->prepare("SELECT role, branch, fullname FROM users WHERE id = :id");
    $stmt_u->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt_u->fetch(PDO::FETCH_ASSOC);
    if (!$current_user) { header("Location: logout.php"); exit(); }
    
    $role = $current_user['role'];
    $my_branch = $current_user['branch'];
    $my_id = $_SESSION['user_id'];
    
} catch (PDOException $e) { die("DB Error: " . $e->getMessage()); }

$canEdit = ($role == 'manager' || $role == 'admin' || $role == 'supervisor');
$isAdmin = ($role == 'manager' || $role == 'admin');

// 2. &#3619;&#3633;&#3610;&#3588;&#3656;&#3634; View Mode (Default = group)
$view_mode = isset($_GET['view']) ? $_GET['view'] : 'group';

// -----------------------------------------------------------
// &#3615;&#3633;&#3591;&#3585;&#3660;&#3594;&#3633;&#3609;&#3626;&#3635;&#3627;&#3619;&#3633;&#3610;&#3649;&#3626;&#3604;&#3591;&#3649;&#3606;&#3623;&#3605;&#3634;&#3619;&#3634;&#3591; (&#3619;&#3623;&#3617;&#3652;&#3623;&#3657;&#3607;&#3637;&#3656;&#3609;&#3637;&#3656;&#3648;&#3621;&#3618; &#3652;&#3617;&#3656;&#3605;&#3657;&#3629;&#3591;&#3651;&#3594;&#3657;&#3652;&#3615;&#3621;&#3660;&#3649;&#3618;&#3585;)
// -----------------------------------------------------------
function render_asset_row($row, $isAdmin, $canEdit) {
?>
    <tr>
        <td>
            <?php if ($row['asset_image']): ?>
                <img src="uploads/<?php echo htmlspecialchars($row['asset_image']); ?>" class="asset-thumb">
            <?php else: ?> - <?php endif; ?>
        </td>
        
        <td>
            <div class="fw-bold text-primary"><?php echo htmlspecialchars($row['asset_code']); ?></div>
            <div class="small text-muted">SN: <?php echo htmlspecialchars($row['serial_number']); ?></div>
            <?php if($isAdmin): ?>
                <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.65rem;"><?php echo htmlspecialchars($row['branch']); ?></span>
            <?php endif; ?>
            
            <div class="small mt-1 text-dark">
                <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($row['responsible_name']); ?>
            </div>
            
            <?php if ($row['status'] == 'Under Repair'): ?>
                <span class="badge bg-danger mt-1">Under Repair</span>
            <?php elseif ($row['status'] == 'Out of Service'): ?>
                <span class="badge bg-dark mt-1">Out of Service</span>
            <?php elseif ($row['is_high_risk']): ?>
                <span class="badge bg-danger mt-1" style="font-size: 0.65rem;">High Risk</span>
            <?php endif; ?>
        </td>
        
        <td>
            <?php if($row['brand']): ?><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['brand']); ?></span><?php endif; ?>
            <div class="small"><?php echo htmlspecialchars($row['model']); ?></div>
            <div class="small text-muted"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($row['location']); ?></div>
        </td>

        <td>
            <?php 
                $has_doc = false;
                if($row['manual_file']) { 
                    echo "<a href='uploads/{$row['manual_file']}' target='_blank' class='doc-btn' title='Manual'><i class='fa-solid fa-book'></i> Manual</a>"; 
                    $has_doc=true; 
                }
                if($row['wi_file']) { 
                    echo "<a href='uploads/{$row['wi_file']}' target='_blank' class='doc-btn' title='WI'><i class='fa-solid fa-clipboard-list'></i> WI</a>"; 
                    $has_doc=true; 
                }
                if($row['inspection_forms']) {
                    $forms = json_decode($row['inspection_forms'], true);
                    if(is_array($forms) && count($forms) > 0) {
                        echo "<div class='dropdown d-inline-block'>";
                        echo "<button class='doc-btn dropdown-toggle' type='button' data-bs-toggle='dropdown'><i class='fa-solid fa-check-double'></i> Forms (".count($forms).")</button>";
                        echo "<ul class='dropdown-menu'>";
                        foreach($forms as $k => $f) {
                            echo "<li><a class='dropdown-item small' href='uploads/$f' target='_blank'><i class='fa-regular fa-file-lines'></i> Form ".($k+1)."</a></li>";
                        }
                        echo "</ul></div>"; 
                        $has_doc=true;
                    }
                }
                if(!$has_doc) echo "<span class='text-muted small' style='font-size:0.7rem;'>-</span>";
            ?>
        </td>

        <td class="text-end">
            <div class="btn-group" role="group">
                <a href="report_issue.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" title="Report Issue"><i class="fa-solid fa-triangle-exclamation"></i></a>
                <a href="schedule_manage.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-info" title="Plan"><i class="fa-solid fa-clock"></i></a>
                <a href="inspection_history.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-secondary" title="History"><i class="fa-solid fa-folder-open"></i></a>
                <a href="print_qr.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="QR"><i class="fa-solid fa-qrcode"></i></a>

                <?php if ($canEdit): ?>
                    <a href="edit_asset.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
                    <a href="add_machine.php?copy_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-dark" title="Copy"><i class="fa-solid fa-copy"></i></a>
                <?php endif; ?>
            </div>
        </td>
    </tr>
<?php
}

// -----------------------------------------------------------
// Main Query Logic
// -----------------------------------------------------------
$sql = "SELECT assets.*, users.fullname as responsible_name 
        FROM assets 
        LEFT JOIN users ON assets.responsible_person_id = users.id 
        WHERE 1=1 "; 

$params = [];

// Filter: Branch / Visibility
if ($isAdmin) {
    if (!empty($_GET['filter_branch'])) {
        $sql .= " AND assets.branch = :fbranch ";
        $params[':fbranch'] = $_GET['filter_branch'];
    }
} else {
    $sql .= " AND assets.branch = :mybranch ";
    $params[':mybranch'] = $my_branch;
    if ($role == 'technician') {
        $sql .= " AND assets.responsible_person_id = :my_id ";
        $params[':my_id'] = $my_id;
    }
}

// Filter: General
if (!empty($_GET['filter_name'])) { $sql .= " AND assets.name_en = :fname"; $params[':fname'] = $_GET['filter_name']; }
if (!empty($_GET['filter_owner'])) { $sql .= " AND assets.responsible_person_id = :fowner"; $params[':fowner'] = $_GET['filter_owner']; }

$sql .= " ORDER BY assets.name_en ASC, assets.brand ASC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $all_assets = $stmt->fetchAll();
} catch (PDOException $e) { echo "Error"; }

// Group Data (&#3651;&#3594;&#3657;&#3648;&#3593;&#3614;&#3634;&#3632;&#3605;&#3629;&#3609; View = group)
$grouped_assets = [];
if ($view_mode == 'group') {
    foreach ($all_assets as $row) { $grouped_assets[$row['name_en']][] = $row; }
}

// Dropdown Options
$opt_assets = $conn->query("SELECT DISTINCT name_en FROM assets ORDER BY name_en ASC")->fetchAll(PDO::FETCH_COLUMN);
if ($isAdmin) {
    $opt_users = $conn->query("SELECT id, fullname FROM users ORDER BY fullname ASC")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT id, fullname FROM users WHERE branch = ? ORDER BY fullname ASC");
    $stmt->execute([$my_branch]);
    $opt_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Assets List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .group-high-risk .accordion-button { border-left: 5px solid #dc3545; }
        .asset-thumb { width: 45px; height: 45px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; cursor: zoom-in; transition: transform 0.2s; }
        .asset-thumb:hover { transform: scale(4); z-index: 100; position: absolute; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .accordion-button:not(.collapsed) { background-color: #e7f1ff; color: #0c63e4; }
        .filter-box { background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .doc-btn { font-size: 0.75rem; padding: 2px 8px; border-radius: 12px; background: #e9ecef; color: #495057; text-decoration: none; margin-right: 3px; display: inline-block; margin-top: 2px; border: 1px solid #ced4da; }
        .doc-btn:hover { background: #ced4da; color: #000; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">&#128295; MMS System</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="assets.php">Assets</a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="repair_requests.php">&#3591;&#3634;&#3609;&#3595;&#3656;&#3629;&#3617;</a></li>
                </ul>
                <div class="d-flex align-items-center text-white me-3">
                    <div class="text-end d-none d-md-block">
                        <small class="d-block fw-bold"><?php echo htmlspecialchars($current_user['fullname']); ?></small>
                        <small class="text-secondary" style="font-size: 0.75rem;">
                            <i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($my_branch); ?> | <?php echo ucfirst($role); ?>
                        </small>
                    </div>
                </div>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>&#128450;&#65039; &#3607;&#3632;&#3648;&#3610;&#3637;&#3618;&#3609;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619; (<?php echo $isAdmin ? 'All Branches' : $my_branch; ?>)</h3>
            <?php if ($canEdit): ?>
            <a href="add_machine.php" class="btn btn-primary shadow-sm"><i class="fa-solid fa-plus"></i> &#3648;&#3614;&#3636;&#3656;&#3617;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;</a>
            <?php endif; ?>
        </div>

        <div class="filter-box">
            <form method="GET" class="row g-2 align-items-end">
                
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-primary"><i class="fa-solid fa-eye"></i> View Mode</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="view" id="v1" value="group" <?php echo ($view_mode=='group')?'checked':''; ?>>
                        <label class="btn btn-outline-primary" for="v1"><i class="fa-solid fa-layer-group"></i> Group</label>

                        <input type="radio" class="btn-check" name="view" id="v2" value="list" <?php echo ($view_mode=='list')?'checked':''; ?>>
                        <label class="btn btn-outline-primary" for="v2"><i class="fa-solid fa-list"></i> Full List</label>
                    </div>
                </div>

                <?php if ($isAdmin): ?>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-danger">Branch</label>
                    <select name="filter_branch" class="form-select bg-light border-danger">
                        <option value="">-- All --</option>
                        <option value="Laem Chabang" <?php if(isset($_GET['filter_branch']) && $_GET['filter_branch'] == 'Laem Chabang') echo 'selected'; ?>>Laem Chabang</option>
                        <option value="Songkhla" <?php if(isset($_GET['filter_branch']) && $_GET['filter_branch'] == 'Songkhla') echo 'selected'; ?>>Songkhla</option>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Asset Type</label>
                    <select name="filter_name" class="form-select">
                        <option value="">-- All --</option>
                        <?php foreach ($opt_assets as $name): ?>
                            <option value="<?php echo htmlspecialchars($name); ?>" <?php if(isset($_GET['filter_name']) && $_GET['filter_name'] == $name) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($role != 'technician'): ?>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Owner</label>
                    <select name="filter_owner" class="form-select">
                        <option value="">-- All --</option>
                        <?php foreach ($opt_users as $u): ?>
                            <option value="<?php echo $u['id']; ?>" <?php if(isset($_GET['filter_owner']) && $_GET['filter_owner'] == $u['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($u['fullname']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i> Apply</button>
                </div>
            </form>
        </div>

        <?php if ($view_mode == 'list'): ?>
            <div class="card shadow border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 bg-white">
                            <thead class="table-light">
                                <tr>
                                    <th width="60">Img</th>
                                    <th>Asset Code / Info</th>
                                    <th>Brand / Model</th>
                                    <th>Docs</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($all_assets) == 0) echo "<tr><td colspan='5' class='text-center py-5'>No Data</td></tr>"; ?>
                                <?php foreach ($all_assets as $row): 
                                    render_asset_row($row, $isAdmin, $canEdit); 
                                endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="accordion" id="assetAccordion">
                <?php 
                if (count($grouped_assets) == 0) echo "<div class='text-center py-5 text-muted'>No Data Found</div>";
                $index = 0; 
                foreach ($grouped_assets as $group_name => $items): $index++;
                    $has_high_risk = false; foreach($items as $i) { if($i['is_high_risk']) $has_high_risk = true; }
                    $is_filtered = (!empty($_GET['filter_name']) || !empty($_GET['filter_owner']) || !empty($_GET['filter_branch']));
                ?>
                <div class="accordion-item shadow-sm mb-2 border-0 <?php echo $has_high_risk ? 'group-high-risk' : ''; ?>">
                    <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                        <button class="accordion-button <?php echo $is_filtered?'':'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>">
                            <div class="me-3"><?php echo $has_high_risk ? '<i class="fa-solid fa-triangle-exclamation text-danger"></i>' : '<i class="fa-solid fa-box text-success"></i>'; ?></div>
                            <div class="flex-grow-1"><strong><?php echo htmlspecialchars($group_name); ?></strong> <span class="badge bg-secondary ms-2 rounded-pill"><?php echo count($items); ?></span></div>
                        </button>
                    </h2>
                    <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse <?php echo $is_filtered?'show':''; ?>" data-bs-parent="#assetAccordion">
                        <div class="accordion-body p-0">
                            <table class="table table-hover align-middle mb-0 bg-white">
                                <thead class="table-light small"><tr><th width="60">Img</th><th>Code / Info</th><th>Brand / Model</th><th>Docs</th><th class="text-end">Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach ($items as $row): 
                                        render_asset_row($row, $isAdmin, $canEdit);
                                    endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>