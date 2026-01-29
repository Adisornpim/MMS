<?php
// add_machine.php - V.Final (With Training ID Field)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// Check Permissions
$role = $_SESSION['role'] ?? '';
$my_branch = $_SESSION['branch'] ?? 'Laem Chabang';
if ($role !== 'manager' && $role !== 'admin' && $role !== 'supervisor') {
    die("&#9940; Access Denied");
}

$defaults = [
    'asset_code' => '', 'training_id' => '', 'serial_number' => '', // training_id &#3585;&#3621;&#3633;&#3610;&#3617;&#3634;&#3649;&#3621;&#3657;&#3623;
    'name_en' => '', 'name_th' => '', 
    'opito_spec_id' => '', 
    'brand' => '', 'model' => '', 
    'vendor_name' => '', 'vendor_contact' => '', 'commissioning_date' => '',
    'location' => '', 'risk_level' => 'Low', 'risk_category' => '', 
    'responsible_person_id' => '', 'asset_image' => '', 'branch' => $my_branch,
    'manual_file' => '', 'wi_file' => '', 'inspection_forms' => '', 'receipt_file' => '',
    'selected_courses' => []
];
$mode_title = "&#3648;&#3614;&#3636;&#3656;&#3617;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;&#3651;&#3627;&#3617;&#3656;";

// Copy Logic
if (isset($_GET['copy_id'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
        $stmt->execute([':id' => $_GET['copy_id']]);
        $fetched = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($fetched) {
            $defaults = $fetched;
            $defaults['asset_code'] = '';
            $defaults['training_id'] = ''; // &#3648;&#3588;&#3621;&#3637;&#3618;&#3619;&#3660;&#3588;&#3656;&#3634; ID &#3605;&#3629;&#3609; copy
            $defaults['serial_number'] = '';
            $defaults['commissioning_date'] = '';
            $defaults['manual_file'] = ''; 
            $defaults['wi_file'] = '';
            $defaults['inspection_forms'] = '';
            $defaults['receipt_file'] = '';
            $defaults['risk_level'] = $fetched['risk_level'] ?? 'Low';
            
            $stmt_c = $conn->prepare("SELECT course_id FROM asset_courses WHERE asset_id = ?");
            $stmt_c->execute([$_GET['copy_id']]);
            $defaults['selected_courses'] = $stmt_c->fetchAll(PDO::FETCH_COLUMN);
            
            $mode_title = "&#3588;&#3633;&#3604;&#3621;&#3629;&#3585;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3592;&#3634;&#3585;: " . htmlspecialchars($fetched['name_en']);
        }
    } catch (PDOException $e) { }
}

$users = $conn->query("SELECT id, fullname FROM users ORDER BY fullname ASC")->fetchAll();
$courses = $conn->query("SELECT * FROM training_courses ORDER BY course_code ASC")->fetchAll();
$specs = $conn->query("SELECT * FROM opito_specs ORDER BY spec_name ASC")->fetchAll();

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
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
        
        if ($role == 'manager' || $role == 'admin') {
            $branch = $_POST['branch']; 
        } else {
            $branch = $my_branch;
        }

        $training_ids = isset($_POST['training_ids']) ? $_POST['training_ids'] : [];

        $target_dir = "uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

        // Files Handling
        $img_name = $_POST['existing_image'];
        if (!empty($_FILES['asset_image']['name'])) {
            $ext = pathinfo($_FILES['asset_image']['name'], PATHINFO_EXTENSION);
            $new_name = "asset_" . time() . "_" . rand(100,999) . "." . $ext;
            move_uploaded_file($_FILES['asset_image']['tmp_name'], $target_dir . $new_name); $img_name = $new_name;
        }
        $manual_name = NULL; if(!empty($_FILES['manual_file']['name'])) { $ext = pathinfo($_FILES['manual_file']['name'], PATHINFO_EXTENSION); $new_name = "man_".time().".".$ext; move_uploaded_file($_FILES['manual_file']['tmp_name'], $target_dir.$new_name); $manual_name=$new_name; }
        $wi_name = NULL; if(!empty($_FILES['wi_file']['name'])) { $ext = pathinfo($_FILES['wi_file']['name'], PATHINFO_EXTENSION); $new_name = "wi_".time().".".$ext; move_uploaded_file($_FILES['wi_file']['tmp_name'], $target_dir.$new_name); $wi_name=$new_name; }
        $receipt_name = NULL; if(!empty($_FILES['receipt_file']['name'])) { $ext = pathinfo($_FILES['receipt_file']['name'], PATHINFO_EXTENSION); $new_name = "receipt_".time().".".$ext; move_uploaded_file($_FILES['receipt_file']['tmp_name'], $target_dir.$new_name); $receipt_name=$new_name; }

        $forms_json = NULL; 
        if (!empty($_FILES['inspection_forms']['name'][0])) {
            $uploaded_forms = [];
            foreach($_FILES['inspection_forms']['name'] as $key => $val) {
                $ext = pathinfo($_FILES['inspection_forms']['name'][$key], PATHINFO_EXTENSION);
                $new_name = "form_" . time() . "_" . $key . "_" . rand(100,999) . "." . $ext;
                if(move_uploaded_file($_FILES['inspection_forms']['tmp_name'][$key], $target_dir . $new_name)) $uploaded_forms[] = $new_name;
            }
            if(count($uploaded_forms) > 0) $forms_json = json_encode($uploaded_forms);
        }

        $sql = "INSERT INTO assets (asset_code, training_id, serial_number, name_en, name_th, opito_spec_id, brand, model, vendor_name, vendor_contact, commissioning_date, location, asset_image, is_high_risk, risk_level, risk_category, responsible_person_id, status, branch, manual_file, wi_file, receipt_file, inspection_forms) 
                VALUES (:code, :tid, :serial, :en, :th, :spec, :br, :mo, :ven, :con, :date, :loc, :img, :risk, :r_level, :cat, :resp, 'Active', :branch, :manual, :wi, :receipt, :forms)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':code' => $code, ':tid' => $train_id, ':serial' => $serial,
            ':en' => $en, ':th' => $th, ':spec' => $spec_id,
            ':br' => $brand, ':mo' => $model,
            ':ven' => $vendor, ':con' => $contact, ':date' => $comm_date,
            ':loc' => $loc, ':img' => $img_name,
            ':risk' => $is_high, ':r_level' => $r_level, ':cat' => $cat,
            ':resp' => $resp, ':branch' => $branch,
            ':manual' => $manual_name, ':wi' => $wi_name, ':receipt' => $receipt_name, ':forms' => $forms_json
        ]);
        
        $new_asset_id = $conn->lastInsertId();

        if (!empty($training_ids)) {
            $stmt_course = $conn->prepare("INSERT INTO asset_courses (asset_id, course_id) VALUES (?, ?)");
            foreach ($training_ids as $cid) $stmt_course->execute([$new_asset_id, $cid]);
        }

        $msg = "<div class='alert alert-success'>&#9989; &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3626;&#3635;&#3648;&#3619;&#3655;&#3592;!</div>";
        $defaults['asset_code'] = ''; 

    } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Add Asset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>.course-select { height: 120px; }</style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark shadow-sm">
    <div class="container"><a class="navbar-brand" href="index.php">&#128295; MMS System</a> <a href="assets.php" class="btn btn-outline-light btn-sm">Back</a></div>
</nav>

<div class="container mt-4 mb-5">
    <div class="card shadow border-0">
        <div class="card-header bg-primary text-white py-3"><h5 class="mb-0"><?php echo $mode_title; ?></h5></div>
        <div class="card-body p-4">
            <?php echo $msg; ?>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="existing_image" value="<?php echo $defaults['asset_image']; ?>">

                <h6 class="text-primary border-bottom pb-2">1. Identification & Courses</h6>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="mb-2">
                            <label class="fw-bold">Asset Code *</label>
                            <input type="text" name="asset_code" class="form-control" required value="<?php echo htmlspecialchars($defaults['asset_code']); ?>">
                        </div>
                        <div class="mb-2">
                            <label class="fw-bold text-info">Training Dept. No.</label>
                            <input type="text" name="training_id" class="form-control" placeholder="&#3619;&#3632;&#3610;&#3640;&#3627;&#3617;&#3634;&#3618;&#3648;&#3621;&#3586;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591; (&#3606;&#3657;&#3634;&#3617;&#3637;)" value="<?php echo htmlspecialchars($defaults['training_id']); ?>">
                        </div>
                        <div class="mb-2">
                            <label>Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" value="<?php echo htmlspecialchars($defaults['serial_number']); ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <label class="fw-bold text-success"><i class="fa-solid fa-graduation-cap"></i> Used in Courses (&#3648;&#3621;&#3639;&#3629;&#3585;&#3627;&#3621;&#3633;&#3585;&#3626;&#3641;&#3605;&#3619;&#3607;&#3637;&#3656;&#3651;&#3594;&#3657;)</label>
                        <div class="text-muted small mb-1">* &#3585;&#3604; Ctrl &#3588;&#3657;&#3634;&#3591;&#3648;&#3614;&#3639;&#3656;&#3629;&#3648;&#3621;&#3639;&#3629;&#3585;&#3627;&#3621;&#3634;&#3618;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;</div>
                        <select name="training_ids[]" class="form-select course-select" multiple>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php if(in_array($c['id'], $defaults['selected_courses'])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($c['course_code'] . " : " . $c['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <h6 class="text-primary border-bottom pb-2 mt-4">2. Specs (OPITO & Technical)</h6>
                <div class="row mb-3">
                    <div class="col-md-12 mb-2">
                        <label class="fw-bold text-primary">OPITO Product Spec Name</label>
                        <div class="input-group">
                            <select name="opito_spec_id" class="form-select border-primary">
                                <option value="">-- &#3619;&#3632;&#3610;&#3640; OPITO Spec --</option>
                                <?php foreach ($specs as $s): ?>
                                    <option value="<?php echo $s['id']; ?>" <?php if($defaults['opito_spec_id'] == $s['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($s['spec_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <a href="manage_opito_specs.php" target="_blank" class="btn btn-outline-secondary" type="button"><i class="fa-solid fa-gear"></i> &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;</a>
                        </div>
                    </div>
                </div>
                <div class="row mb-3"><div class="col-md-6"><label>Name (EN) *</label><input type="text" name="name_en" class="form-control" required value="<?php echo htmlspecialchars($defaults['name_en']); ?>"></div><div class="col-md-6"><label>Name (TH)</label><input type="text" name="name_th" class="form-control" value="<?php echo htmlspecialchars($defaults['name_th']); ?>"></div></div>
                <div class="row mb-3"><div class="col-md-6"><label>Brand</label><input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($defaults['brand']); ?>"></div><div class="col-md-6"><label>Model</label><input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($defaults['model']); ?>"></div></div>

                <h6 class="text-primary border-bottom pb-2 mt-4">3. Vendor Info</h6>
                <div class="row mb-3">
                    <div class="col-md-4"><label>Vendor Name</label><input type="text" name="vendor_name" class="form-control" value="<?php echo htmlspecialchars($defaults['vendor_name']); ?>"></div>
                    <div class="col-md-4"><label>Contact</label><input type="text" name="vendor_contact" class="form-control" value="<?php echo htmlspecialchars($defaults['vendor_contact']); ?>"></div>
                    <div class="col-md-4"><label>Comm. Date</label><input type="date" name="commissioning_date" class="form-control" value="<?php echo htmlspecialchars($defaults['commissioning_date']); ?>"></div>
                </div>

                <h6 class="text-primary border-bottom pb-2 mt-4">4. Location & Branch</h6>
                <div class="row mb-3">
                    <div class="col-md-4"><label>Location</label><input type="text" name="location" class="form-control" required value="<?php echo htmlspecialchars($defaults['location']); ?>"></div>
                    <div class="col-md-4"><label>Image</label><input type="file" name="asset_image" class="form-control" accept="image/*"></div>
                    <div class="col-md-4">
                        <label class="fw-bold">Branch</label>
                        <?php if ($role == 'manager' || $role == 'admin'): ?>
                            <select name="branch" class="form-select"><option value="Laem Chabang">Laem Chabang</option><option value="Songkhla">Songkhla</option></select>
                        <?php else: ?>
                            <input type="text" class="form-control bg-light" value="<?php echo $my_branch; ?>" readonly><input type="hidden" name="branch" value="<?php echo $my_branch; ?>">
                        <?php endif; ?>
                    </div>
                </div>

                <h6 class="text-danger border-bottom pb-2 mt-4">5. Risk & Owner (OPITO)</h6>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="fw-bold">Risk Level *</label>
                        <select name="risk_level" id="risk_level" class="form-select" onchange="toggleRisk()" required>
                            <option value="Low" <?php if($defaults['risk_level']=='Low') echo 'selected'; ?>>&#128994; Low Risk</option>
                            <option value="Medium" <?php if($defaults['risk_level']=='Medium') echo 'selected'; ?>>&#128993; Medium Risk</option>
                            <option value="High" <?php if($defaults['risk_level']=='High') echo 'selected'; ?>>&#128308; High Risk</option>
                        </select>
                        <div id="risk_box" style="display:none;" class="mt-2 p-2 bg-light border border-danger rounded">
                            <label class="small text-danger fw-bold">&#3619;&#3632;&#3610;&#3640;&#3627;&#3617;&#3623;&#3604;&#3627;&#3617;&#3641;&#3656;&#3588;&#3623;&#3634;&#3617;&#3648;&#3626;&#3637;&#3656;&#3618;&#3591;</label>
                            <select name="risk_category" class="form-select text-danger mt-1">
                                <option value="">-- Select Category --</option>
                                <option value="Breathing Apparatus">1. Breathing Apparatus</option>
                                <option value="Confined Space">2. Confined Space Equipment</option>
                                <option value="On-Water">3. On-Water Training</option>
                                <option value="Swimming Pool">4. Swimming Pool Activities</option>
                                <option value="Live Fire">5. Live Fire</option>
                                <option value="Working at Height">6. Working at Height</option>
                                <option value="Lifting Operations">7. Lifting Operations</option>
                                <option value="Hazardous Materials">8. Hazardous Materials</option>
                                <option value="Simulator">9. Simulator</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label>Responsible Person *</label>
                        <select name="responsible_person_id" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($users as $u): ?><option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['fullname']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <h6 class="text-success border-bottom pb-2 mt-4">6. Documentation</h6>
                <div class="row mb-3 p-3 bg-white border rounded mx-0">
                    <div class="col-md-3 mb-3"><label>User Manual</label><input type="file" name="manual_file" class="form-control"></div>
                    <div class="col-md-3 mb-3"><label>WI</label><input type="file" name="wi_file" class="form-control"></div>
                    <div class="col-md-3 mb-3"><label>Forms</label><input type="file" name="inspection_forms[]" class="form-control" multiple></div>
                    <div class="col-md-3 mb-3"><label class="fw-bold text-success"><i class="fa-solid fa-receipt"></i> Receipt</label><input type="file" name="receipt_file" class="form-control"></div>
                </div>

                <div class="d-grid mt-4"><button type="submit" class="btn btn-primary btn-lg shadow">Save Asset</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function toggleRisk() {
    var level = document.getElementById('risk_level').value;
    document.getElementById('risk_box').style.display = (level === 'High' || level === 'Medium') ? 'block' : 'none';
}
window.onload = toggleRisk;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>