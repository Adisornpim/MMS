<?php
// add_machine.php - V.7 (With Documents & Multi-Upload)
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
    'asset_code' => '', 'serial_number' => '', 'training_id' => '',
    'name_en' => '', 'name_th' => '', 'brand' => '', 'model' => '', 
    'vendor_name' => '', 'vendor_contact' => '', 'commissioning_date' => '',
    'location' => '', 'is_high_risk' => 0, 'risk_category' => '', 
    'responsible_person_id' => '', 'asset_image' => '', 'branch' => $my_branch,
    'manual_file' => '', 'wi_file' => '', 'inspection_forms' => ''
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
            $defaults['serial_number'] = '';
            $defaults['commissioning_date'] = '';
            // &#3652;&#3617;&#3656; Copy &#3652;&#3615;&#3621;&#3660;&#3648;&#3629;&#3585;&#3626;&#3634;&#3619; (&#3651;&#3627;&#3657;&#3648;&#3619;&#3636;&#3656;&#3617;&#3651;&#3627;&#3617;&#3656;)
            $defaults['manual_file'] = ''; 
            $defaults['wi_file'] = '';
            $defaults['inspection_forms'] = '';
            $mode_title = "&#3588;&#3633;&#3604;&#3621;&#3629;&#3585;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3592;&#3634;&#3585;: " . htmlspecialchars($fetched['name_en']);
        }
    } catch (PDOException $e) { }
}

$users = $conn->query("SELECT id, fullname FROM users ORDER BY fullname ASC")->fetchAll();
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // &#3619;&#3633;&#3610;&#3588;&#3656;&#3634; Form &#3611;&#3585;&#3605;&#3636;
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
        
        // &#3592;&#3633;&#3604;&#3585;&#3634;&#3619; Branch
        if ($role == 'manager' || $role == 'admin') {
            $branch = $_POST['branch']; 
        } else {
            $branch = $my_branch;
        }

        $target_dir = "uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

        // 1. Asset Image
        $img_name = $_POST['existing_image'];
        if (!empty($_FILES['asset_image']['name'])) {
            $ext = pathinfo($_FILES['asset_image']['name'], PATHINFO_EXTENSION);
            $new_name = "asset_" . time() . "_" . rand(100,999) . "." . $ext;
            if (move_uploaded_file($_FILES['asset_image']['tmp_name'], $target_dir . $new_name)) $img_name = $new_name;
        }

        // 2. Manual File (Single)
        $manual_name = NULL;
        if (!empty($_FILES['manual_file']['name'])) {
            $ext = pathinfo($_FILES['manual_file']['name'], PATHINFO_EXTENSION);
            $new_name = "manual_" . time() . "_" . rand(100,999) . "." . $ext;
            if (move_uploaded_file($_FILES['manual_file']['tmp_name'], $target_dir . $new_name)) $manual_name = $new_name;
        }

        // 3. WI File (Single)
        $wi_name = NULL;
        if (!empty($_FILES['wi_file']['name'])) {
            $ext = pathinfo($_FILES['wi_file']['name'], PATHINFO_EXTENSION);
            $new_name = "wi_" . time() . "_" . rand(100,999) . "." . $ext;
            if (move_uploaded_file($_FILES['wi_file']['tmp_name'], $target_dir . $new_name)) $wi_name = $new_name;
        }

        // 4. Inspection Forms (Multiple)
        $forms_json = NULL;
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
                $forms_json = json_encode($uploaded_forms); // &#3649;&#3611;&#3621;&#3591;&#3648;&#3611;&#3655;&#3609; JSON String
            }
        }

        $sql = "INSERT INTO assets (asset_code, serial_number, training_id, name_en, name_th, brand, model, vendor_name, vendor_contact, commissioning_date, location, asset_image, is_high_risk, risk_category, responsible_person_id, status, branch, manual_file, wi_file, inspection_forms) 
                VALUES (:code, :serial, :tid, :en, :th, :br, :mo, :ven, :con, :date, :loc, :img, :risk, :cat, :resp, 'Active', :branch, :manual, :wi, :forms)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':code' => $code, ':serial' => $serial, ':tid' => $train_id,
            ':en' => $en, ':th' => $th, ':br' => $brand, ':mo' => $model,
            ':ven' => $vendor, ':con' => $contact, ':date' => $comm_date,
            ':loc' => $loc, ':img' => $img_name,
            ':risk' => $risk, ':cat' => $cat, ':resp' => $resp, ':branch' => $branch,
            ':manual' => $manual_name, ':wi' => $wi_name, ':forms' => $forms_json
        ]);

        $msg = "<div class='alert alert-success'>&#9989; &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3626;&#3635;&#3648;&#3619;&#3655;&#3592;&#3614;&#3619;&#3657;&#3629;&#3617;&#3648;&#3629;&#3585;&#3626;&#3634;&#3619;!</div>";
        $defaults['asset_code'] = ''; // Clear form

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

                <h6 class="text-primary border-bottom pb-2">1. Identification</h6>
                <div class="row mb-3">
                    <div class="col-md-4"><label class="fw-bold">Asset Code *</label><input type="text" name="asset_code" class="form-control" required value="<?php echo htmlspecialchars($defaults['asset_code']); ?>"></div>
                    <div class="col-md-4"><label>Serial Number</label><input type="text" name="serial_number" class="form-control" value="<?php echo htmlspecialchars($defaults['serial_number']); ?>"></div>
                    <div class="col-md-4"><label>Training ID</label><input type="text" name="training_id" class="form-control" value="<?php echo htmlspecialchars($defaults['training_id']); ?>"></div>
                </div>

                <h6 class="text-primary border-bottom pb-2 mt-4">2. Specs</h6>
                <div class="row mb-3">
                    <div class="col-md-6"><label>Name (EN) *</label><input type="text" name="name_en" class="form-control" required value="<?php echo htmlspecialchars($defaults['name_en']); ?>"></div>
                    <div class="col-md-6"><label>Name (TH)</label><input type="text" name="name_th" class="form-control" value="<?php echo htmlspecialchars($defaults['name_th']); ?>"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><label>Brand</label><input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($defaults['brand']); ?>"></div>
                    <div class="col-md-6"><label>Model</label><input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($defaults['model']); ?>"></div>
                </div>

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
                            <select name="branch" class="form-select">
                                <option value="Laem Chabang">Laem Chabang</option>
                                <option value="Songkhla">Songkhla</option>
                            </select>
                        <?php else: ?>
                            <input type="text" class="form-control bg-light" value="<?php echo $my_branch; ?>" readonly>
                            <input type="hidden" name="branch" value="<?php echo $my_branch; ?>">
                        <?php endif; ?>
                    </div>
                </div>

                <h6 class="text-danger border-bottom pb-2 mt-4">5. Risk & Owner</h6>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-check form-switch pt-2">
                            <input class="form-check-input" type="checkbox" id="is_high_risk" name="is_high_risk" value="1" onchange="toggleRisk()">
                            <label class="form-check-label text-danger fw-bold">High Risk Asset</label>
                        </div>
                        <div id="risk_box" style="display:none;" class="mt-2">
                            <select name="risk_category" class="form-select text-danger"><option value="">-- Select Category --</option><option value="Lifting">Lifting</option><option value="Confined Space">Confined Space</option><option value="On-Water">On-Water</option><option value="HUET">HUET</option><option value="Fire Safety">Fire Safety</option><option value="Pressurized Systems">Pressurized Systems</option><option value="Electrical HV">Electrical HV</option></select>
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

                <h6 class="text-success border-bottom pb-2 mt-4"><i class="fa-solid fa-folder-open"></i> 6. Documentation (&#3648;&#3629;&#3585;&#3626;&#3634;&#3619;&#3649;&#3609;&#3610;)</h6>
                <div class="row mb-3 p-3 bg-white border rounded mx-0">
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold text-secondary"><i class="fa-solid fa-book"></i> User Manual</label>
                        <input type="file" name="manual_file" class="form-control" accept=".pdf,.doc,.docx">
                        <div class="form-text small">&#3588;&#3641;&#3656;&#3617;&#3639;&#3629;&#3585;&#3634;&#3619;&#3651;&#3594;&#3657;&#3591;&#3634;&#3609; (PDF/Doc)</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold text-secondary"><i class="fa-solid fa-clipboard-list"></i> Work Instruction (WI)</label>
                        <input type="file" name="wi_file" class="form-control" accept=".pdf,.doc,.docx">
                        <div class="form-text small">&#3586;&#3633;&#3657;&#3609;&#3605;&#3629;&#3609;&#3585;&#3634;&#3619;&#3607;&#3635;&#3591;&#3634;&#3609; (WI)</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="fw-bold text-secondary"><i class="fa-solid fa-check-double"></i> Visual Inspection Forms</label>
                        <input type="file" name="inspection_forms[]" class="form-control" accept=".pdf,.doc,.docx" multiple>
                        <div class="form-text small text-primary fw-bold">* &#3648;&#3621;&#3639;&#3629;&#3585;&#3652;&#3604;&#3657;&#3627;&#3621;&#3634;&#3618;&#3652;&#3615;&#3621;&#3660; (Multiple)</div>
                    </div>
                </div>

                <div class="d-grid mt-4"><button type="submit" class="btn btn-primary btn-lg shadow">Save Asset</button></div>
            </form>
        </div>
    </div>
</div>
<script>
function toggleRisk() {
    var check = document.getElementById('is_high_risk');
    document.getElementById('risk_box').style.display = check.checked ? 'block' : 'none';
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>