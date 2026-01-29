<?php
// edit_asset.php - V.Final (Secure Edit + Documents)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// Check Permissions
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$role = $_SESSION['role'];
if ($role !== 'manager' && $role !== 'admin' && $role !== 'supervisor') { die("&#9940; Access Denied"); }

if (!isset($_GET['id'])) { header("Location: assets.php"); exit(); }
$id = $_GET['id'];

// CAPTCHA Logic (&#3588;&#3591;&#3648;&#3604;&#3636;&#3617;)
if (!isset($_SESSION['capt_a_q'])) {
    $n1 = rand(1, 9); $n2 = rand(1, 9);
    $_SESSION['capt_a_q'] = "$n1 + $n2 = ?";
    $_SESSION['capt_a_ans'] = $n1 + $n2;
}
$captcha_q = $_SESSION['capt_a_q'];
function resetCaptcha() {
    $n1 = rand(1, 9); $n2 = rand(1, 9);
    $_SESSION['capt_a_q'] = "$n1 + $n2 = ?";
    $_SESSION['capt_a_ans'] = $n1 + $n2;
}

// Fetch Data
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$data) die("Asset not found");

$users = $conn->query("SELECT id, fullname FROM users ORDER BY fullname ASC")->fetchAll();
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CAPTCHA Check
    $user_ans = isset($_POST['captcha_ans']) ? intval($_POST['captcha_ans']) : 0;
    $real_ans = isset($_SESSION['capt_a_ans']) ? intval($_SESSION['capt_a_ans']) : -999;

    if ($user_ans !== $real_ans) {
        $msg = "<div class='alert alert-danger'>&#10060; Security Check Failed</div>";
    } else {
        
        // --- DELETE ---
        if (isset($_POST['action']) && $_POST['action'] == 'delete') {
            try {
                // &#3621;&#3610;&#3652;&#3615;&#3621;&#3660;&#3605;&#3656;&#3634;&#3591;&#3654;
                $files_to_delete = [];
                if($data['asset_image']) $files_to_delete[] = $data['asset_image'];
                if($data['manual_file']) $files_to_delete[] = $data['manual_file'];
                if($data['wi_file']) $files_to_delete[] = $data['wi_file'];
                if($data['inspection_forms']) {
                    $forms = json_decode($data['inspection_forms'], true);
                    if(is_array($forms)) $files_to_delete = array_merge($files_to_delete, $forms);
                }
                foreach($files_to_delete as $f) {
                    if(file_exists("uploads/$f")) unlink("uploads/$f");
                }
                
                $conn->prepare("DELETE FROM assets WHERE id = ?")->execute([$id]);
                header("Location: assets.php"); exit();
            } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
        }
        
        // --- UPDATE ---
        else {
            try {
                // &#3619;&#3633;&#3610;&#3588;&#3656;&#3634;&#3607;&#3633;&#3656;&#3623;&#3652;&#3611;
                $code = $_POST['asset_code'];
                $serial = $_POST['serial_number'];
                $train_id = $_POST['training_id'];
                $en = $_POST['name_en'];
                $th = $_POST['name_th'];
                $brand = $_POST['brand'];
                $model = $_POST['model'];
                $vendor = $_POST['vendor_name'];
                $contact = $_POST['vendor_contact'];
                $comm_date = !empty($_POST['commissioning_date']) ? $_POST['commissioning_date'] : NULL;
                $loc = $_POST['location'];
                $risk = isset($_POST['is_high_risk']) ? 1 : 0;
                $cat = ($risk == 1) ? $_POST['risk_category'] : NULL;
                $resp = $_POST['responsible_person_id'];
                $status = $_POST['status'];
                $branch = isset($_POST['branch']) ? $_POST['branch'] : $data['branch'];

                $target_dir = "uploads/";

                // 1. Asset Image
                $img_name = $data['asset_image'];
                if (!empty($_FILES['asset_image']['name'])) {
                    $ext = pathinfo($_FILES['asset_image']['name'], PATHINFO_EXTENSION);
                    $new_name = "asset_" . time() . "_" . rand(100,999) . "." . $ext;
                    if (move_uploaded_file($_FILES['asset_image']['tmp_name'], $target_dir . $new_name)) $img_name = $new_name;
                }

                // 2. Manual
                $manual_name = $data['manual_file'];
                if (!empty($_FILES['manual_file']['name'])) {
                    $ext = pathinfo($_FILES['manual_file']['name'], PATHINFO_EXTENSION);
                    $new_name = "manual_" . time() . "_" . rand(100,999) . "." . $ext;
                    if (move_uploaded_file($_FILES['manual_file']['tmp_name'], $target_dir . $new_name)) $manual_name = $new_name;
                }

                // 3. WI
                $wi_name = $data['wi_file'];
                if (!empty($_FILES['wi_file']['name'])) {
                    $ext = pathinfo($_FILES['wi_file']['name'], PATHINFO_EXTENSION);
                    $new_name = "wi_" . time() . "_" . rand(100,999) . "." . $ext;
                    if (move_uploaded_file($_FILES['wi_file']['tmp_name'], $target_dir . $new_name)) $wi_name = $new_name;
                }

                // 4. Inspection Forms (Multiple - Replace All Logic)
                $forms_json = $data['inspection_forms'];
                if (!empty($_FILES['inspection_forms']['name'][0])) {
                    $uploaded_forms = [];
                    foreach($_FILES['inspection_forms']['name'] as $key => $val) {
                        $ext = pathinfo($_FILES['inspection_forms']['name'][$key], PATHINFO_EXTENSION);
                        $new_name = "form_" . time() . "_" . $key . "_" . rand(100,999) . "." . $ext;
                        if(move_uploaded_file($_FILES['inspection_forms']['tmp_name'][$key], $target_dir . $new_name)) {
                            $uploaded_forms[] = $new_name;
                        }
                    }
                    if(count($uploaded_forms) > 0) {
                        $forms_json = json_encode($uploaded_forms);
                    }
                }

                $sql = "UPDATE assets SET 
                        asset_code=:code, serial_number=:serial, training_id=:tid,
                        name_en=:en, name_th=:th, brand=:br, model=:mo,
                        vendor_name=:ven, vendor_contact=:con, commissioning_date=:date,
                        location=:loc, asset_image=:img, is_high_risk=:risk, risk_category=:cat, 
                        responsible_person_id=:resp, status=:st, branch=:branch,
                        manual_file=:manual, wi_file=:wi, inspection_forms=:forms
                        WHERE id=:id";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':code'=>$code, ':serial'=>$serial, ':tid'=>$train_id,
                    ':en'=>$en, ':th'=>$th, ':br'=>$brand, ':mo'=>$model,
                    ':ven'=>$vendor, ':con'=>$contact, ':date'=>$comm_date,
                    ':loc'=>$loc, ':img'=>$img_name, ':risk'=>$risk, ':cat'=>$cat, 
                    ':resp'=>$resp, ':st'=>$status, ':branch'=>$branch, 
                    ':manual'=>$manual_name, ':wi'=>$wi_name, ':forms'=>$forms_json,
                    ':id'=>$id
                ]);

                $msg = "<div class='alert alert-success'>&#9989; Update Complete!</div>";
                resetCaptcha();
                // Refetch Data
                $stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $data = $stmt->fetch(PDO::FETCH_ASSOC);
                $captcha_q = $_SESSION['capt_a_q'];

            } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Edit Asset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style> .captcha-box { background: #fff3cd; border: 1px solid #ffeeba; padding: 15px; border-radius: 8px; margin-top: 20px; } </style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="card shadow border-0">
        <div class="card-header bg-warning text-dark py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fa-solid fa-pen"></i> Edit Asset</h5>
            <a href="assets.php" class="btn btn-sm btn-outline-dark">Back</a>
        </div>
        <div class="card-body p-4">
            
            <?php echo $msg; ?>

            <form method="POST" enctype="multipart/form-data">
                
                <div class="row mb-4 p-3 border rounded bg-white">
                    <div class="col-md-4">
                        <label class="fw-bold">Status</label>
                        <select name="status" class="form-select">
                            <option value="Active" <?php if($data['status']=='Active') echo 'selected'; ?>>Active</option>
                            <option value="Under Repair" <?php if($data['status']=='Under Repair') echo 'selected'; ?>>Under Repair</option>
                            <option value="Out of Service" <?php if($data['status']=='Out of Service') echo 'selected'; ?>>Out of Service</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="fw-bold">Branch</label>
                        <?php if($_SESSION['role']=='manager' || $_SESSION['role']=='admin'): ?>
                            <select name="branch" class="form-select">
                                <option value="Laem Chabang" <?php if($data['branch']=='Laem Chabang') echo 'selected'; ?>>Laem Chabang</option>
                                <option value="Songkhla" <?php if($data['branch']=='Songkhla') echo 'selected'; ?>>Songkhla</option>
                            </select>
                        <?php else: ?>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($data['branch']); ?>" readonly>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                         <label class="fw-bold text-danger">Risk</label>
                         <div class="form-check form-switch mt-1">
                             <input class="form-check-input" type="checkbox" id="is_high_risk" name="is_high_risk" value="1" onchange="toggleRisk()" <?php if($data['is_high_risk']) echo 'checked'; ?>>
                             <label class="form-check-label">High Risk</label>
                         </div>
                    </div>
                    <div class="col-12 mt-2" id="risk_box" style="display: <?php echo ($data['is_high_risk']? 'block':'none'); ?>;">
                         <select name="risk_category" class="form-select form-select-sm text-danger"><option value="">-- Category --</option>
                         <?php $cats=['Lifting','Confined Space','On-Water','HUET','Fire Safety','Pressurized Systems','Electrical HV'];
                         foreach($cats as $c) { echo "<option value='$c' ".($data['risk_category']==$c?'selected':'').">$c</option>"; } ?>
                         </select>
                    </div>
                </div>

                <div class="row mb-3"><div class="col-md-4"><label>Asset Code</label><input type="text" name="asset_code" class="form-control" value="<?php echo htmlspecialchars($data['asset_code']); ?>" required></div><div class="col-md-4"><label>Serial No.</label><input type="text" name="serial_number" class="form-control" value="<?php echo htmlspecialchars($data['serial_number']); ?>"></div><div class="col-md-4"><label>Training ID</label><input type="text" name="training_id" class="form-control" value="<?php echo htmlspecialchars($data['training_id']); ?>"></div></div>
                <div class="row mb-3"><div class="col-md-6"><label>Name (EN)</label><input type="text" name="name_en" class="form-control" value="<?php echo htmlspecialchars($data['name_en']); ?>" required></div><div class="col-md-6"><label>Name (TH)</label><input type="text" name="name_th" class="form-control" value="<?php echo htmlspecialchars($data['name_th']); ?>"></div></div>
                <div class="row mb-3"><div class="col-md-6"><label>Brand</label><input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($data['brand']); ?>"></div><div class="col-md-6"><label>Model</label><input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($data['model']); ?>"></div></div>
                <div class="row mb-3 bg-white p-2 border rounded mx-0"><div class="col-md-4"><label>Vendor</label><input type="text" name="vendor_name" class="form-control" value="<?php echo htmlspecialchars($data['vendor_name']); ?>"></div><div class="col-md-4"><label>Contact</label><input type="text" name="vendor_contact" class="form-control" value="<?php echo htmlspecialchars($data['vendor_contact']); ?>"></div><div class="col-md-4"><label>Comm. Date</label><input type="date" name="commissioning_date" class="form-control" value="<?php echo htmlspecialchars($data['commissioning_date']); ?>"></div></div>
                
                <div class="row mb-3">
                    <div class="col-md-6"><label>Location</label><input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($data['location']); ?>"></div>
                    <div class="col-md-6"><label>Asset Image</label><input type="file" name="asset_image" class="form-control"></div>
                </div>

                <h6 class="text-success border-bottom pb-2 mt-4"><i class="fa-solid fa-folder-open"></i> Documents (Upload to Replace)</h6>
                <div class="row mb-3 p-3 bg-white border rounded mx-0">
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold">User Manual</label>
                        <input type="file" name="manual_file" class="form-control mb-1" accept=".pdf,.doc,.docx">
                        <?php if($data['manual_file']): ?>
                            <small><a href="uploads/<?php echo $data['manual_file']; ?>" target="_blank" class="text-decoration-none"><i class="fa-solid fa-file-pdf"></i> View Current File</a></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold">Work Instruction (WI)</label>
                        <input type="file" name="wi_file" class="form-control mb-1" accept=".pdf,.doc,.docx">
                        <?php if($data['wi_file']): ?>
                            <small><a href="uploads/<?php echo $data['wi_file']; ?>" target="_blank" class="text-decoration-none"><i class="fa-solid fa-file-pdf"></i> View Current File</a></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold">Inspection Forms (Multiple)</label>
                        <input type="file" name="inspection_forms[]" class="form-control mb-1" accept=".pdf,.doc,.docx" multiple>
                        <?php 
                            if($data['inspection_forms']) {
                                $forms = json_decode($data['inspection_forms'], true);
                                if(is_array($forms)) {
                                    echo "<div class='small mt-1'>";
                                    foreach($forms as $k => $f) {
                                        echo "<a href='uploads/$f' target='_blank' class='d-block text-decoration-none'><i class='fa-solid fa-file-lines'></i> File ".($k+1)."</a>";
                                    }
                                    echo "</div>";
                                }
                            }
                        ?>
                    </div>
                </div>

                <div class="mb-4"><label>Responsible</label><select name="responsible_person_id" class="form-select"><?php foreach ($users as $u) { echo "<option value='{$u['id']}' ".($data['responsible_person_id']==$u['id']?'selected':'').">".htmlspecialchars($u['fullname'])."</option>"; } ?></select></div>

                <div class="captcha-box text-center">
                    <label class="fw-bold text-primary mb-2">&#128274; Security Check: <?php echo $captcha_q; ?></label>
                    <input type="number" name="captcha_ans" class="form-control mx-auto text-center" style="width: 150px;" placeholder="Answer..." required autocomplete="off">
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"><i class="fa-solid fa-trash"></i> Delete</button>
                    <button type="submit" name="action" value="update" class="btn btn-warning px-5 shadow fw-bold"><i class="fa-solid fa-save"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white"><h5 class="modal-title">Confirm Delete</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p>Are you sure you want to delete <b><?php echo htmlspecialchars($data['name_en']); ?></b>?</p>
                <div class="alert alert-warning">&#9888;&#65039; Please complete the CAPTCHA check before confirming.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="submitDelete()">Confirm Delete</button>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRisk() { var check = document.getElementById('is_high_risk'); document.getElementById('risk_box').style.display = check.checked ? 'block' : 'none'; }
function submitDelete() {
    var form = document.querySelector('form');
    var input = document.createElement('input'); input.type = 'hidden'; input.name = 'action'; input.value = 'delete';
    form.appendChild(input); form.submit();
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>