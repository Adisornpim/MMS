<?php
// repair_requests.php - V.Final (With Tracking History)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$canManage = ($role == 'manager' || $role == 'admin' || $role == 'supervisor' || $role == 'technician');

// CAPTCHA
if (!isset($_SESSION['capt_job_q'])) {
    $n1 = rand(1, 9); $n2 = rand(1, 9);
    $_SESSION['capt_job_q'] = "$n1 + $n2 = ?";
    $_SESSION['capt_job_ans'] = $n1 + $n2;
}
$captcha_q = $_SESSION['capt_job_q'];
function resetCaptcha() {
    $n1 = rand(1, 9); $n2 = rand(1, 9);
    $_SESSION['capt_job_q'] = "$n1 + $n2 = ?";
    $_SESSION['capt_job_ans'] = $n1 + $n2;
}

$msg = "";

// --- Handle Form Submit (PHP) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Update Progress
    if (isset($_POST['action']) && $_POST['action'] == 'update_progress') {
        $insp_id = $_POST['inspection_id'];
        $status_label = $_POST['status_label'];
        $comment = $_POST['comment'];
        
        if (!empty($insp_id) && !empty($status_label)) {
            try {
                $stmt = $conn->prepare("INSERT INTO repair_updates (inspection_id, updated_by, status_label, comment) VALUES (:id, :uid, :lbl, :cmt)");
                $stmt->execute([':id'=>$insp_id, ':uid'=>$user_id, ':lbl'=>$status_label, ':cmt'=>$comment]);
                header("Location: repair_requests.php?msg=updated");
                exit();
            } catch (PDOException $e) { 
                $msg = "<div class='alert alert-danger'>Save Error: " . $e->getMessage() . "</div>"; 
            }
        }
    }

    // 2. Close Job / Write Off
    elseif (isset($_POST['action']) && ($_POST['action'] == 'close_job' || $_POST['action'] == 'write_off')) {
        $user_ans = isset($_POST['captcha_ans']) ? intval($_POST['captcha_ans']) : 0;
        $real_ans = isset($_SESSION['capt_job_ans']) ? intval($_SESSION['capt_job_ans']) : -999;
        
        if ($user_ans !== $real_ans) {
            $msg = "<div class='alert alert-danger'>&#10060; &#3610;&#3623;&#3585;&#3648;&#3621;&#3586;&#3612;&#3636;&#3604;&#3588;&#3619;&#3633;&#3610;</div>";
        } else {
            $insp_id = $_POST['inspection_id']; 
            $asset_id = $_POST['asset_id']; 
            $repair_note = $_POST['repair_details'];
            $repair_by = $_POST['repair_by_id']; 
            $repair_cost = !empty($_POST['repair_cost']) ? $_POST['repair_cost'] : 0.00;
            $finish_date = date('Y-m-d H:i:s'); 
            $action_type = $_POST['action'];
            
            $repair_filename = NULL;
            if (!empty($_FILES['repair_file']['name'])) {
                $ext = pathinfo($_FILES['repair_file']['name'], PATHINFO_EXTENSION);
                $new_name = "closed_" . time() . "_" . rand(100,999) . "." . $ext;
                if(move_uploaded_file($_FILES['repair_file']['tmp_name'], "uploads/$new_name")) $repair_filename = $new_name;
            }

            try {
                $sql_upd = "UPDATE inspections SET repair_details=:note, repair_date=:date, repair_by_id=:who, repair_cost=:cost, repair_file=:file WHERE id=:id";
                $conn->prepare($sql_upd)->execute([':note'=>$repair_note, ':date'=>$finish_date, ':who'=>$repair_by, ':cost'=>$repair_cost, ':file'=>$repair_filename, ':id'=>$insp_id]);
                
                $log_msg = ($action_type == 'close_job') ? 'Job Closed' : 'Write Off';
                $new_status = ($action_type == 'close_job') ? 'Active' : 'Out of Service';

                $conn->prepare("UPDATE assets SET status = ? WHERE id = ?")->execute([$new_status, $asset_id]);
                $conn->prepare("INSERT INTO repair_updates (inspection_id, updated_by, status_label, comment) VALUES (?,?,?,?)")->execute([$insp_id, $user_id, $log_msg, $repair_note]);

                resetCaptcha();
                header("Location: repair_requests.php?msg=closed");
                exit();
            } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'updated') $msg = "<div class='alert alert-success'>&#9989; &#3629;&#3633;&#3611;&#3648;&#3604;&#3605;&#3626;&#3606;&#3634;&#3609;&#3632;&#3648;&#3619;&#3637;&#3618;&#3610;&#3619;&#3657;&#3629;&#3618;</div>";
    if ($_GET['msg'] == 'closed') $msg = "<div class='alert alert-success'>&#9989; &#3611;&#3636;&#3604;&#3591;&#3634;&#3609;&#3595;&#3656;&#3629;&#3617;&#3648;&#3619;&#3637;&#3618;&#3610;&#3619;&#3657;&#3629;&#3618;</div>";
}

$technicians = $conn->query("SELECT id, fullname FROM users ORDER BY fullname ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Repair Center</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; }
        /* Kanban Styles */
        .repair-card { border: none; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); background: white; margin-bottom: 15px; animation: fadeIn 0.5s; transition: transform 0.2s; }
        .repair-card:hover { transform: translateY(-3px); }
        .card-status-strip { height: 6px; border-radius: 12px 12px 0 0; }
        .strip-new { background: #dc3545; }      
        .strip-progress { background: #0d6efd; } 
        .strip-done { background: #198754; }     
        .kanban-col { background: #e9ecef; border-radius: 10px; padding: 15px; min-height: 70vh; }
        .kanban-header { font-weight: bold; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; }
        .badge-count { background: #fff; color: #333; border-radius: 50%; width: 25px; height: 25px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.8rem; }
        .asset-thumb { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
        
        /* Table Styles */
        .thumb-sm { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; cursor: zoom-in; }
        
        /* Timeline Styles for History */
        .history-timeline { border-left: 2px solid #dee2e6; margin-left: 10px; padding-left: 20px; position: relative; }
        .history-item { margin-bottom: 20px; position: relative; }
        .history-item::before { content: ''; position: absolute; left: -26px; top: 5px; width: 12px; height: 12px; background: #0d6efd; border-radius: 50%; border: 2px solid #fff; }
        .history-time { font-size: 0.75rem; color: #6c757d; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="index.php"><i class="fa-solid fa-toolbox text-warning"></i> Repair Center</a>
            <div class="d-flex">
                <a href="index.php" class="btn btn-outline-secondary btn-sm me-2">Dashboard</a>
                <a href="assets.php" class="btn btn-outline-light btn-sm">Assets</a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid px-4 mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="fw-bold m-0"><i class="fa-solid fa-screwdriver-wrench"></i> &#3591;&#3634;&#3609;&#3595;&#3656;&#3629;&#3617; (Live Update)</h3>
                <small class="text-muted" id="last-update"></small>
            </div>
            
            <div class="btn-group shadow-sm">
                <input type="radio" class="btn-check" name="viewMode" id="vKanban" autocomplete="off" checked onchange="switchView('kanban')">
                <label class="btn btn-outline-dark" for="vKanban"><i class="fa-solid fa-columns"></i> Kanban</label>

                <input type="radio" class="btn-check" name="viewMode" id="vList" autocomplete="off" onchange="switchView('list')">
                <label class="btn btn-outline-dark" for="vList"><i class="fa-solid fa-list"></i> List View</label>
            </div>
        </div>

        <?php echo $msg; ?>
        
        <div id="view-kanban">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="kanban-col">
                        <div class="kanban-header text-danger">
                            <span><i class="fa-solid fa-bell"></i> New Request</span>
                            <span class="badge-count shadow-sm" id="count-new">0</span>
                        </div>
                        <div id="col-new"></div> 
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="kanban-col">
                        <div class="kanban-header text-primary">
                            <span><i class="fa-solid fa-person-digging"></i> In Progress</span>
                            <span class="badge-count shadow-sm" id="count-progress">0</span>
                        </div>
                        <div id="col-progress"></div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="kanban-col" style="background: #d1e7dd;">
                        <div class="kanban-header text-success">
                            <span><i class="fa-solid fa-circle-check"></i> Recently Done (24h)</span>
                            <span class="badge-count shadow-sm" id="count-done">0</span>
                        </div>
                        <div id="col-done"></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="view-list" style="display: none;">
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-3">Img</th>
                                    <th>Date</th>
                                    <th>Asset Info</th>
                                    <th>Issue / Problem</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="list-tbody">
                                </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">&#128221; Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row">
                    <div class="col-md-6 border-end">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_progress">
                            <input type="hidden" name="inspection_id" id="upd_id">
                            <h5 id="upd_code" class="text-center text-primary mb-3"></h5>
                            
                            <label class="fw-bold">&#3626;&#3606;&#3634;&#3609;&#3632;&#3651;&#3627;&#3617;&#3656;:</label>
                            <select name="status_label" class="form-select mb-3" required>
                                <option value="Acknowledged">&#3619;&#3633;&#3610;&#3607;&#3619;&#3634;&#3610;&#3591;&#3634;&#3609; (Acknowledged)</option>
                                <option value="Work In Progress">&#3585;&#3635;&#3621;&#3633;&#3591;&#3595;&#3656;&#3629;&#3617; (Work In Progress)</option>
                                <option value="Waiting Parts">&#3619;&#3629;&#3629;&#3632;&#3652;&#3627;&#3621;&#3656; (Waiting Parts)</option>
                                <option value="Sent for Repair">&#3626;&#3656;&#3591;&#3595;&#3656;&#3629;&#3617;&#3616;&#3634;&#3618;&#3609;&#3629;&#3585;</option>
                                <option value="Other">&#3629;&#3639;&#3656;&#3609;&#3654;</option>
                            </select>
                            
                            <label class="fw-bold">&#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3648;&#3614;&#3636;&#3656;&#3617;&#3648;&#3605;&#3636;&#3617;:</label>
                            <textarea name="comment" class="form-control mb-3" placeholder="&#3619;&#3634;&#3618;&#3621;&#3632;&#3648;&#3629;&#3637;&#3618;&#3604;..." rows="3" required></textarea>
                            
                            <button class="btn btn-warning w-100">&#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3585;&#3634;&#3619;&#3629;&#3633;&#3611;&#3648;&#3604;&#3605;</button>
                        </form>
                    </div>
                    
                    <div class="col-md-6">
                        <h6 class="fw-bold border-bottom pb-2"><i class="fa-solid fa-clock-rotate-left"></i> Tracking History</h6>
                        <div id="history-loading" class="text-center text-muted py-3">&#3585;&#3635;&#3621;&#3633;&#3591;&#3650;&#3627;&#3621;&#3604;&#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;...</div>
                        <div id="history-content" class="history-timeline mt-3" style="max-height: 300px; overflow-y: auto;">
                            </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="closeModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" enctype="multipart/form-data"><div class="modal-header bg-success text-white"><h5 class="modal-title">&#9989; Finish Job</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="close_job"><input type="hidden" name="inspection_id" id="cls_id"><input type="hidden" name="asset_id" id="cls_asset_id"><p>Code: <strong id="cls_code"></strong></p><textarea name="repair_details" class="form-control mb-2" placeholder="&#3619;&#3634;&#3618;&#3621;&#3632;&#3648;&#3629;&#3637;&#3618;&#3604;&#3585;&#3634;&#3619;&#3595;&#3656;&#3629;&#3617;..." required></textarea><div class="row mb-2"><div class="col-6"><input type="number" name="repair_cost" class="form-control" placeholder="Cost"></div><div class="col-6"><select name="repair_by_id" class="form-select"><?php foreach($technicians as $t) echo "<option value='{$t['id']}'>{$t['fullname']}</option>"; ?></select></div></div><input type="file" name="repair_file" class="form-control mb-2"><div class="bg-light p-2 text-center border rounded">Security: <b><?php echo $captcha_q; ?></b> <input type="number" name="captcha_ans" class="form-control d-inline w-25 text-center" required></div></div><div class="modal-footer"><button class="btn btn-success">Confirm</button></div></form></div></div></div>

    <div class="modal fade" id="writeOffModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" enctype="multipart/form-data"><div class="modal-header bg-dark text-white"><h5 class="modal-title">&#9899; Write Off</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="action" value="write_off"><input type="hidden" name="inspection_id" id="wo_id"><input type="hidden" name="asset_id" id="wo_asset_id"><div class="alert alert-danger p-2">Change status to Out of Service</div><textarea name="repair_details" class="form-control mb-2" required></textarea><div class="row mb-2"><div class="col-6"><input type="number" name="repair_cost" class="form-control" placeholder="Scrap Value"></div><div class="col-6"><select name="repair_by_id" class="form-select"><?php foreach($technicians as $t) echo "<option value='{$t['id']}'>{$t['fullname']}</option>"; ?></select></div></div><input type="file" name="repair_file" class="form-control mb-2"><div class="bg-light p-2 text-center border rounded">Security: <b><?php echo $captcha_q; ?></b> <input type="number" name="captcha_ans" class="form-control d-inline w-25 text-center" required></div></div><div class="modal-footer"><button class="btn btn-dark">Confirm</button></div></form></div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        const canManage = <?php echo $canManage ? 'true' : 'false'; ?>;
        let currentData = { new: [], progress: [], done: [] };
        let viewMode = 'kanban';

        function switchView(mode) {
            viewMode = mode;
            if(mode === 'kanban') {
                document.getElementById('view-kanban').style.display = 'block';
                document.getElementById('view-list').style.display = 'none';
            } else {
                document.getElementById('view-kanban').style.display = 'none';
                document.getElementById('view-list').style.display = 'block';
            }
            renderAll();
        }

        function loadKanban() {
            fetch('api_kanban.php')
                .then(response => response.json())
                .then(data => {
                    currentData = data;
                    renderAll();
                    document.getElementById('last-update').innerText = 'Last sync: ' + new Date().toLocaleTimeString();
                })
                .catch(err => console.error('Error loading data'));
        }

        function renderAll() {
            document.getElementById('count-new').innerText = currentData.new.length;
            document.getElementById('count-progress').innerText = currentData.progress.length;
            document.getElementById('count-done').innerText = currentData.done.length;

            if (viewMode === 'kanban') {
                renderColumn('col-new', currentData.new, 'strip-new');
                renderColumn('col-progress', currentData.progress, 'strip-progress');
                renderColumn('col-done', currentData.done, 'strip-done');
            } else {
                renderListView();
            }
        }

        function renderColumn(colId, items, stripClass) {
            const container = document.getElementById(colId);
            let html = '';
            items.forEach(r => {
                let imgHtml = r.asset_image ? `<img src="uploads/${r.asset_image}" class="asset-thumb">` : '';
                let actionBtns = getActionButtons(r);
                
                html += `
                <div class="repair-card">
                    <div class="card-status-strip ${stripClass}"></div>
                    <div class="p-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold text-dark">${r.asset_code}</span>
                            <span class="badge bg-light text-dark border">${r.last_status}</span>
                        </div>
                        <h6 class="mb-2 text-secondary small">${r.name_en}</h6>
                        ${imgHtml}
                        <div class="bg-light p-2 rounded mb-2 text-muted small">
                            ${r.is_done ? '<i class="fa-solid fa-check"></i> ' + r.repair_details : '<i class="fa-solid fa-triangle-exclamation"></i> ' + (r.notes || '')}
                        </div>
                        <div class="small text-end text-muted mb-2">${r.inspection_date}</div>
                        ${actionBtns}
                    </div>
                </div>`;
            });
            container.innerHTML = html;
        }

        function renderListView() {
            const tbody = document.getElementById('list-tbody');
            let html = '';
            const allItems = [...currentData.new, ...currentData.progress, ...currentData.done];
            allItems.sort((a, b) => new Date(b.inspection_date) - new Date(a.inspection_date));

            if(allItems.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No records found</td></tr>';
                return;
            }

            allItems.forEach(r => {
                let imgHtml = r.asset_image ? `<img src="uploads/${r.asset_image}" class="thumb-sm">` : '-';
                let statusBadge = '';
                if(r.is_done) statusBadge = '<span class="badge bg-success">Done</span>';
                else if(r.last_status === 'New Request') statusBadge = '<span class="badge bg-danger">New</span>';
                else statusBadge = `<span class="badge bg-primary">${r.last_status}</span>`;

                let btns = getActionButtons(r, true);

                html += `
                <tr>
                    <td class="ps-3">${imgHtml}</td>
                    <td><small>${r.inspection_date}</small></td>
                    <td>
                        <div class="fw-bold text-primary">${r.asset_code}</div>
                        <div class="small text-muted">${r.name_en}</div>
                    </td>
                    <td><div class="small text-muted" style="max-width:300px;">${r.is_done ? r.repair_details : r.notes}</div></td>
                    <td>${statusBadge}</td>
                    <td>${btns}</td>
                </tr>`;
            });
            tbody.innerHTML = html;
        }

        function getActionButtons(r, isTable = false) {
            if (!canManage || r.is_done) return '';
            
            let btnClass = isTable ? 'btn-sm py-0 px-2' : 'btn-sm w-50';
            let groupClass = isTable ? 'btn-group btn-group-sm' : 'btn-group w-50';
            
            if(isTable) {
                return `
                <div class="btn-group" role="group">
                    <button class="btn btn-outline-warning btn-sm" title="Update" onclick="openUpdate('${r.id}','${r.asset_code}')"><i class="fa-solid fa-pen"></i></button>
                    <button class="btn btn-success btn-sm" title="Finish" onclick="openClose('${r.id}','${r.asset_id}','${r.asset_code}')"><i class="fa-solid fa-check"></i></button>
                    <button class="btn btn-dark btn-sm" title="Write Off" onclick="openWriteOff('${r.id}','${r.asset_id}','${r.asset_code}')"><i class="fa-solid fa-ban"></i></button>
                </div>`;
            } else {
                return `
                <div class="d-flex justify-content-between mt-2">
                    <button class="btn btn-outline-warning ${btnClass} me-1" onclick="openUpdate('${r.id}','${r.asset_code}')">Update</button>
                    <div class="${groupClass}">
                        <button class="btn btn-success" onclick="openClose('${r.id}','${r.asset_id}','${r.asset_code}')">Finish</button>
                        <button class="btn btn-success dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"></button>
                        <ul class="dropdown-menu"><li><a class="dropdown-item" href="#" onclick="openWriteOff('${r.id}','${r.asset_id}','${r.asset_code}')">Write Off</a></li></ul>
                    </div>
                </div>`;
            }
        }

        // --- Fetch & Show History Logic ---
        function openUpdate(id, code) { 
            document.getElementById('upd_id').value=id; 
            document.getElementById('upd_code').innerText=code;
            
            // Clear old history
            const historyDiv = document.getElementById('history-content');
            const loadingDiv = document.getElementById('history-loading');
            historyDiv.innerHTML = '';
            loadingDiv.style.display = 'block';

            new bootstrap.Modal(document.getElementById('updateModal')).show();

            // Fetch Data
            fetch('api_get_history.php?id=' + id)
                .then(res => res.json())
                .then(data => {
                    loadingDiv.style.display = 'none';
                    if (data.length === 0) {
                        historyDiv.innerHTML = '<div class="text-muted small">&#3618;&#3633;&#3591;&#3652;&#3617;&#3656;&#3617;&#3637;&#3585;&#3634;&#3619;&#3629;&#3633;&#3611;&#3648;&#3604;&#3605;&#3626;&#3606;&#3634;&#3609;&#3632;</div>';
                    } else {
                        let html = '';
                        data.forEach(log => {
                            html += `
                            <div class="history-item">
                                <div class="fw-bold">${log.status_label}</div>
                                <div class="small">${log.comment}</div>
                                <div class="history-time"><i class="fa-solid fa-user"></i> ${log.fullname} • ${log.update_date}</div>
                            </div>`;
                        });
                        historyDiv.innerHTML = html;
                    }
                })
                .catch(err => {
                    loadingDiv.style.display = 'none';
                    historyDiv.innerHTML = '<div class="text-danger small">Error loading history</div>';
                });
        }

        loadKanban();
        setInterval(loadKanban, 10000); 

        function openClose(id, aid, code) { document.getElementById('cls_id').value=id; document.getElementById('cls_asset_id').value=aid; document.getElementById('cls_code').innerText=code; new bootstrap.Modal(document.getElementById('closeModal')).show(); }
        function openWriteOff(id, aid, code) { document.getElementById('wo_id').value=id; document.getElementById('wo_asset_id').value=aid; document.getElementById('wo_code').innerText=code; new bootstrap.Modal(document.getElementById('writeOffModal')).show(); }
    </script>
</body>
</html>