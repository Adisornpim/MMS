<?php
// edit_asset.php - V.Final (With Training ID Field)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$role = $_SESSION['role'];
if ($role !== 'manager' && $role !== 'admin' && $role !== 'supervisor') { die("&#9940; Access Denied"); }

if (!isset($_GET['id'])) { header("Location: assets.php"); exit(); }
$id = $_GET['id'];

if (!isset($_SESSION['capt_a_q'])) { $n1=rand(1,9); $n2=rand(1,9); $_SESSION['capt_a_q']="$n1 + $n2 = ?"; $_SESSION['capt_a_ans']=$n1+$n2; }
$captcha_q = $_SESSION['capt_a_q'];
function resetCaptcha() { $n1=rand(1,9); $n2=rand(1,9); $_SESSION['capt_a_q']="$n1 + $n2 = ?"; $_SESSION['capt_a_ans']=$n1+$n2; }

$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$data) die("Asset not found");

if (!array_key_exists('risk_level', $data)) { $data['risk_level'] = ($data['is_high_risk'] == 1) ? 'High' : 'Low'; }

$stmt_c = $conn->prepare("SELECT course_id FROM asset_courses WHERE asset_id = ?");
$stmt_c->execute([$id]);
$current_courses = $stmt_c->fetchAll(PDO::FETCH_COLUMN);

$users = $conn->query("SELECT id, fullname FROM users ORDER BY fullname ASC")->fetchAll();
$courses = $conn->query("SELECT * FROM training_courses ORDER BY course_code ASC")->fetchAll();
$specs = $conn->query("SELECT * FROM opito_specs ORDER BY spec_name ASC")->fetchAll();

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_ans = isset($_POST['captcha_ans']) ? intval($_POST['captcha_ans']) : 0;
    $real_ans = isset($_SESSION['capt_a_ans']) ? intval($_SESSION['capt_a_ans']) : -999;

    if ($user_ans !== $real_ans) {
        $msg = "<div class='alert alert-danger'>&#10060; Security Check Failed</div>";
    } else {
        if (isset($_POST['action']) && $_POST['action'] == 'delete') {
            try {
                $conn->prepare("DELETE FROM assets WHERE id = ?")->execute([$id]);
                $conn->prepare("DELETE FROM asset_courses WHERE asset_id = ?")->execute([$id]);
                header("Location: assets.php"); exit();
            } catch (PDOException $e) { $msg = "Error: " . $e->getMessage(); }
        } else {
            try {
                $code = $_POST['asset_code'];
                $train_id = $_POST['training_id']; // &#3619;&#3633;&#3610;&#3588;&#3656;&#3634; Training ID
                $serial = $_POST['serial_number'];
                $en = $_POST['name_en'];
                $th = $_POST['name_th'];
                $spec_id = !empty($_POST['opito_spec_id']) ? $_POST['opito_spec_id'] : NULL;
                $brand = $_POST['brand'];
                $model = $_POST['model'];
                $vendor = $_POST['vendor_name'];
                $contact = $_POST['vendor_contact'];
                $comm_date = !empty($_POST['commissioning_date']) ? $_POST['commissioning_date'] : NULL;
                $loc = $_POST['location'];
                
                $r_level = $_POST['risk_level'];
                $is_high = ($r_level == 'High') ? 1 : 0;
                $cat = ($r_level == 'High' || $r_level == 'Medium') ? $_POST['risk_category'] : NULL;
                
                $resp = $_POST['responsible_person_id'];
                $status = $_POST['status'];
                $branch = isset($_POST['branch']) ? $_POST['branch'] : $data['branch'];
                
                $training_ids = isset($_POST['training_ids']) ? $_POST['training_ids'] : [];

                $target_dir = "uploads/";
                
                $img_name = $data['asset_image']; 
                if(!empty($_FILES['asset_image']['name'])) { $ext = pathinfo($_FILES['asset_image']['name'], PATHINFO_EXTENSION); $new_name = "asset_".time()."_".rand(100,999).".".$ext; move_uploaded_file($_FILES['asset_image']['tmp_name'], $target_dir.$new_name); $img_name = $new_name; }
                
                $manual_name = $data['manual_file']; 
                if(!empty($_FILES['manual_file']['name'])) { $ext = pathinfo($_FILES['manual_file']['name'], PATHINFO_EXTENSION); $new_name = "man_".time().".".$ext; move_uploaded_file($_FILES['manual_file']['tmp_name'], $target_dir.$new_name); $manual_name = $new_name; }
                
                $wi_name = $data['wi_file']; 
                if(!empty($_FILES['wi_file']['name'])) { $ext = pathinfo($_FILES['wi_file']['name'], PATHINFO_EXTENSION); $new_name = "wi_".time().".".$ext; move_uploaded_file($_FILES['wi_file']['tmp_name'], $target_dir.$new_name); $wi_name = $new_name; }
                
                $receipt_name = $data['receipt_file']; 
                if(!empty($_FILES['receipt_file']['name'])) { $ext = pathinfo($_FILES['receipt_file']['name'], PATHINFO_EXTENSION); $new_name = "receipt_".time().".".$ext; move_uploaded_file($_FILES['receipt_file']['tmp_name'], $target_dir.$new_name); $receipt_name = $new_name; }

                $forms_json = $data['inspection_forms'];
                if (!empty($_FILES['inspection_forms']['name'][0])) {
                    $uploaded_forms = [];
                    foreach($_FILES['inspection_forms']['name'] as $key => $val) {
                        $ext = pathinfo($_FILES['inspection_forms']['name'][$key], PATHINFO_EXTENSION);
                        $new_name = "form_" . time() . "_" . $key . "_" . rand(100,999) . "." . $ext;
                        if(move_uploaded_file($_FILES['inspection_forms']['tmp_name'][$key], $target_dir . $new_name)) $uploaded_forms[] = $new_name;
                    }
                    if(count($uploaded_forms) > 0) $forms_json = json_encode($uploaded_forms);
                }

                $sql = "UPDATE assets SET 
                        asset_code=:code, training_id=:tid, serial_number=:serial,
                        name_en=:en, name_th=:th, opito_spec_id=:spec, 
                        brand=:br, model=:mo,
                        vendor_name=:ven, vendor_contact=:con, commissioning_date=:date,
                        location=:loc, asset_image=:img, 
                        is_high_risk=:risk, risk_level=:r_level, risk_category=:cat, 
                        responsible_person_id=:resp, status=:st, branch=:branch,
                        manual_file=:manual, wi_file=:wi, receipt_file=:receipt, inspection_forms=:forms
                        WHERE id=:id";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':code'=>$code, ':tid'=>$train_id, ':serial'=>$serial,
                    ':en'=>$en, ':th'=>$th, ':spec'=>$spec_id,
                    ':br'=>$brand, ':mo'=>$model,
                    ':ven'=>$vendor, ':con'=>$contact, ':date'=>$comm_date,
                    ':loc'=>$loc, ':img'=>$img_name, 
                    ':risk'=>$is_high, ':r_level'=>$r_level, ':cat'=>$cat, 
                    ':resp'=>$resp, ':st'=>$status, ':branch'=>$branch, 
                    ':manual'=>$manual_name, ':wi'=>$wi_name, ':receipt'=>$receipt_name, ':forms'=>$forms_json,
                    ':id'=>$id
                ]);

                $conn->prepare("DELETE FROM asset_courses WHERE asset_id = ?")->execute([$id]);
                if (!empty($training_ids)) {
                    $stmt_ins = $conn->prepare("INSERT INTO asset_courses (asset_id, course_id) VALUES (?, ?)");
                    foreach ($training_ids as $cid) $stmt_ins->execute([$id, $cid]);
                }

                $msg = "<div class='alert alert-success'>&#9989; Update Complete!</div>";
                resetCaptcha();
                header("Refresh:0"); exit();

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
    <style> .captcha-box { background: #fff3cd; border: 1px solid #ffeeba; padding: 15px; border-radius: 8px; margin-top: 20px; } .course-select { height: 120px; } </style>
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
                            <select name="branch" class="form-select"><option value="Laem Chabang" <?php if($data['branch']=='Laem Chabang') echo 'selected'; ?>>Laem Chabang</option><option value="Songkhla" <?php if($data['branch']=='Songkhla') echo 'selected'; ?>>Songkhla</option></select>
                        <?php else: ?>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($data['branch']); ?>" readonly>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                         <label class="fw-bold text-danger">Risk Level</label>
                         <select name="risk_level" id="risk_level" class="form-select" onchange="toggleRisk()">
                            <option value="Low" <?php if($data['risk_level']=='Low') echo 'selected'; ?>>&#128994; Low Risk</option>
                            <option value="Medium" <?php if($data['risk_level']=='Medium') echo 'selected'; ?>>&#128993; Medium Risk</option>
                            <option value="High" <?php if($data['risk_level']=='High') echo 'selected'; ?>>&#128308; High Risk</option>
                        </select>
                        <div id="risk_box" style="display:none;" class="mt-2">
                             <select name="risk_category" class="form-select text-danger form-select-sm">
                                 <option value="">-- Category --</option>
                                 <?php 
                                 $cats = ['Breathing Apparatus', 'Confined Space', 'On-Water', 'Swimming Pool', 'Live Fire', 'Working at Height', 'Lifting Operations', 'Hazardous Materials', 'Simulator'];
                                 foreach($cats as $c) { $sel = ($data['risk_category'] == $c) ? 'selected' : ''; echo "<option value='$c' $sel>$c</option>"; } 
                                 ?>
                             </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="mb-2">
                            <label>Asset Code</label>
                            <input type="text" name="asset_code" class="form-control" value="<?php echo htmlspecialchars($data['asset_code']); ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="fw-bold text-info">Training Dept. No.</label>
                            <input type="text" name="training_id" class="form-control" value="<?php echo htmlspecialchars($data['training_id']); ?>">
                        </div>
                        <div class="mb-2">
                            <label>Serial No.</label>
                            <input type="text" name="serial_number" class="form-control" value="<?php echo htmlspecialchars($data['serial_number']); ?>">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <label class="fw-bold text-success"><i class="fa-solid fa-graduation-cap"></i> Used in Courses</label>
                        <div class="text-muted small mb-1">* &#3585;&#3604; Ctrl &#3588;&#3657;&#3634;&#3591;&#3648;&#3614;&#3639;&#3656;&#3629;&#3648;&#3621;&#3639;&#3629;&#3585;&#3627;&#3621;&#3634;&#3618;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;</div>
                        <select name="training_ids[]" class="form-select course-select" multiple>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php if(in_array($c['id'], $current_courses)) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($c['course_code'] . " : " . $c['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12 mb-2">
                        <label class="fw-bold text-primary">OPITO Product Spec Name</label>
                        <div class="input-group">
                            <select name="opito_spec_id" class="form-select border-primary">
                                <option value="">-- &#3619;&#3632;&#3610;&#3640; OPITO Spec --</option>
                                <?php foreach ($specs as $s): ?>
                                    <option value="<?php echo $s['id']; ?>" <?php if($data['opito_spec_id'] == $s['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($s['spec_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <a href="manage_opito_specs.php" target="_blank" class="btn btn-outline-secondary" type="button"><i class="fa-solid fa-gear"></i> &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;</a>
                        </div>
                    </div>
                </div>

                <div class="row mb-3"><div class="col-md-6"><label>Name (EN)</label><input type="text" name="name_en" class="form-control" value="<?php echo htmlspecialchars($data['name_en']); ?>" required></div><div class="col-md-6"><label>Name (TH)</label><input type="text" name="name_th" class="form-control" value="<?php echo htmlspecialchars($data['name_th']); ?>"></div></div>
                <div class="row mb-3"><div class="col-md-6"><label>Brand</label><input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($data['brand']); ?>"></div><div class="col-md-6"><label>Model</label><input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($data['model']); ?>"></div></div>
                <div class="row mb-3 bg-white p-2 border rounded mx-0"><div class="col-md-4"><label>Vendor</label><input type="text" name="vendor_name" class="form-control" value="<?php echo htmlspecialchars($data['vendor_name']); ?>"></div><div class="col-md-4"><label>Contact</label><input type="text" name="vendor_contact" class="form-control" value="<?php echo htmlspecialchars($data['vendor_contact']); ?>"></div><div class="col-md-4"><label>Comm. Date</label><input type="date" name="commissioning_date" class="form-control" value="<?php echo htmlspecialchars($data['commissioning_date']); ?>"></div></div>
                
                <div class="row mb-3">
                    <div class="col-md-6"><label>Location</label><input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($data['location']); ?>"></div>
                    <div class="col-md-6"><label>Asset Image</label><input type="file" name="asset_image" class="form-control"></div>
                </div>

                <h6 class="text-success border-bottom pb-2 mt-4">Documents (Re-upload to replace)</h6>
                <div class="row mb-3 p-3 bg-white border rounded mx-0">
                    <div class="col-md-3 mb-3">
                        <label>User Manual</label><input type="file" name="manual_file" class="form-control">
                        <?php if($data['manual_file']) echo "<small><a href='uploads/{$data['manual_file']}' target='_blank'>View</a></small>"; ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>WI</label><input type="file" name="wi_file" class="form-control">
                        <?php if($data['wi_file']) echo "<small><a href='uploads/{$data['wi_file']}' target='_blank'>View</a></small>"; ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Forms</label><input type="file" name="inspection_forms[]" class="form-control" multiple>
                        <?php if($data['inspection_forms']) echo "<small>Has Forms</small>"; ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="fw-bold text-success">Receipt</label><input type="file" name="receipt_file" class="form-control">
                        <?php if($data['receipt_file']) echo "<small><a href='uploads/{$data['receipt_file']}' target='_blank'>View Receipt</a></small>"; ?>
                    </div>
                </div>

                <div class="mb-4"><label>Responsible</label><select name="responsible_person_id" class="form-select"><?php foreach ($users as $u) { echo "<option value='{$u['id']}' ".($data['responsible_person_id']==$u['id']?'selected':'').">".htmlspecialchars($u['fullname'])."</option>"; } ?></select></div>

                <div class="captcha-box text-center">
                    <label class="fw-bold text-primary mb-2">&#128274; Security Check: <?php echo $captcha_q; ?></label>
                    <input type="number" name="captcha_ans" class="form-control mx-auto text-center" style="width: 150px;" required>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">Delete</button>
                    <button type="submit" name="action" value="update" class="btn btn-warning px-5 shadow fw-bold">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white"><h5 class="modal-title">Confirm Delete</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><p>Are you sure?</p></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="submitDelete()">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRisk() {
    var level = document.getElementById('risk_level').value;
    document.getElementById('risk_box').style.display = (level === 'High' || level === 'Medium') ? 'block' : 'none';
}
window.onload = toggleRisk;
function submitDelete() {
    var form = document.querySelector('form');
    var input = document.createElement('input'); input.type = 'hidden'; input.name = 'action'; input.value = 'delete';
    form.appendChild(input); form.submit();
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>