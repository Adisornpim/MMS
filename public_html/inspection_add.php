<?php
// inspection_add.php - V.Final Synced (Options match Schedule)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// 1. Check Permissions
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$role = $_SESSION['role'];
if ($role !== 'manager' && $role !== 'admin' && $role !== 'supervisor' && $role !== 'technician') {
    die("<div class='alert alert-danger'>&#9940; Access Denied</div>");
}

if (!isset($_GET['asset_id'])) { 
    header("Location: assets.php"); 
    exit(); 
}

$asset_id = $_GET['asset_id'];
$user_id = $_SESSION['user_id'];

// Get Asset Info
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) { die("Asset not found"); }

$msg = "";

// 2. Handle POST Request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Handle Inspection Type
    $type = $_POST['inspection_type'];
    if ($type == 'Other') {
        $type = trim($_POST['inspection_type_other']);
    }

    // Handle Result
    $result = $_POST['result'];
    if ($result == 'Other') {
        $result = trim($_POST['result_other']); 
        if(empty($result)) $result = "Other";
    }

    $notes = $_POST['notes'];
    $inspector = $user_id;

    // Handle File Uploads
    $photo_name = NULL; $doc_name = NULL;
    $target_dir = "uploads/";

    if (!empty($_FILES['photo_evidence']['name'])) {
        $ext = pathinfo($_FILES['photo_evidence']['name'], PATHINFO_EXTENSION);
        $new_name = "insp_img_" . time() . "_" . rand(100,999) . "." . $ext;
        if(move_uploaded_file($_FILES['photo_evidence']['tmp_name'], $target_dir . $new_name)) $photo_name = $new_name;
    }

    if (!empty($_FILES['ref_document']['name'])) {
        $ext = pathinfo($_FILES['ref_document']['name'], PATHINFO_EXTENSION);
        $new_name = "insp_doc_" . time() . "_" . rand(100,999) . "." . $ext;
        if(move_uploaded_file($_FILES['ref_document']['tmp_name'], $target_dir . $new_name)) $doc_name = $new_name;
    }

    try {
        // A. Insert Inspection Record
        $sql = "INSERT INTO inspections (asset_id, inspector_id, inspection_type, result, notes, photo_evidence, ref_document) 
                VALUES (:aid, :uid, :type, :res, :note, :img, :doc)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':aid' => $asset_id, ':uid' => $inspector, ':type' => $type,
            ':res' => $result, ':note' => $notes, ':img' => $photo_name, ':doc' => $doc_name
        ]);

        // B. Update Asset Status based on Result
        if ($result == 'Fail') {
            $conn->prepare("UPDATE assets SET status = 'Under Repair' WHERE id = ?")->execute([$asset_id]);
        } else if ($result == 'Pass') {
            $conn->prepare("UPDATE assets SET status = 'Active' WHERE id = ?")->execute([$asset_id]);
        }

        // --- [3. AUTO-UPDATE SCHEDULE LOGIC] ---
        // (&#3607;&#3635;&#3591;&#3634;&#3609;&#3652;&#3604;&#3657;&#3626;&#3617;&#3610;&#3641;&#3619;&#3603;&#3660;&#3648;&#3614;&#3619;&#3634;&#3632;&#3594;&#3639;&#3656;&#3629; Task &#3605;&#3619;&#3591;&#3585;&#3633;&#3609;&#3649;&#3621;&#3657;&#3623;)
        if ($result == 'Pass') {
            $sql_sch = "UPDATE maintenance_schedules 
                        SET last_done_date = CURDATE(), 
                            next_due_date = DATE_ADD(CURDATE(), INTERVAL frequency_days DAY) 
                        WHERE asset_id = :aid AND task_name = :task";
            
            $stmt_sch = $conn->prepare($sql_sch);
            $stmt_sch->execute([':aid' => $asset_id, ':task' => $type]);
        }
        // ----------------------------------------

        header("Location: inspection_history.php?asset_id=" . $asset_id . "&msg=save_ok");
        exit();

    } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Add Inspection - MMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow border-0">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="mb-0"><i class="fa-solid fa-clipboard-check"></i> &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3612;&#3621;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; / PM</h5>
                </div>
                <div class="card-body p-4">
                    <?php echo $msg; ?>

                    <div class="d-flex align-items-center mb-4 p-3 bg-light rounded border">
                        <?php if($asset['asset_image']): ?>
                            <img src="uploads/<?php echo $asset['asset_image']; ?>" class="rounded me-3 shadow-sm" style="width: 70px; height: 70px; object-fit: cover;">
                        <?php endif; ?>
                        <div>
                            <h5 class="mb-0 text-primary fw-bold"><?php echo htmlspecialchars($asset['asset_code']); ?></h5>
                            <div class="text-muted"><?php echo htmlspecialchars($asset['name_en']); ?></div>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="fw-bold mb-1">&#3611;&#3619;&#3632;&#3648;&#3616;&#3607;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; (Inspection Type)</label>
                            <select name="inspection_type" id="insp_type" class="form-select" onchange="toggleInput('insp_type', 'other_insp_box')" required>
                                <option value="">-- &#3648;&#3621;&#3639;&#3629;&#3585;&#3611;&#3619;&#3632;&#3648;&#3616;&#3607;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; --</option>
                                <option value="Weekly">Weekly (&#3619;&#3634;&#3618;&#3626;&#3633;&#3611;&#3604;&#3634;&#3627;&#3660;)</option>
                                <option value="Monthly">Monthly (&#3619;&#3634;&#3618;&#3648;&#3604;&#3639;&#3629;&#3609;)</option>
                                <option value="3 Monthly">3 Monthly</option>
                                <option value="6 Monthly">6 Monthly</option>
                                <option value="Annual">Annual (&#3611;&#3619;&#3632;&#3592;&#3635;&#3611;&#3637;)</option>
                                <option value="NDT">NDT</option>
                                <option value="Load Test">Load Test</option>
                                <option value="Thorough Exam">Thorough Exam</option>
                                <option value="Calibration">Calibration</option>
                                <option value="OEM Inspection">OEM Inspection</option>
                                <option value="Microbiology Test">Microbiology Test</option>
                                <option value="Visual Inspection">Visual Inspection (General)</option>
                                <option value="Other">&#128221; Other (&#3619;&#3632;&#3610;&#3640;&#3648;&#3629;&#3591;...)</option>
                            </select>
                            <div class="mt-2" id="other_insp_box" style="display: none;">
                                <input type="text" name="inspection_type_other" class="form-control" placeholder="&#3619;&#3632;&#3610;&#3640;&#3611;&#3619;&#3632;&#3648;&#3616;&#3607;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;...">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="fw-bold mb-1">&#3612;&#3621;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; (Result)</label>
                            <div class="p-3 border rounded bg-white">
                                <div class="d-flex gap-4 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="result" id="res1" value="Pass" checked onclick="toggleResultOther(false)">
                                        <label class="form-check-label text-success fw-bold" for="res1"><i class="fa-solid fa-check-circle"></i> PASS</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="result" id="res2" value="Fail" onclick="toggleResultOther(false)">
                                        <label class="form-check-label text-danger fw-bold" for="res2"><i class="fa-solid fa-times-circle"></i> FAIL</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="result" id="res3" value="Other" onclick="toggleResultOther(true)">
                                        <label class="form-check-label text-primary fw-bold" for="res3"><i class="fa-solid fa-ellipsis"></i> &#3629;&#3639;&#3656;&#3609;&#3654;</label>
                                    </div>
                                </div>
                                <div id="result_other_box" style="display: none;">
                                    <input type="text" name="result_other" class="form-control" placeholder="&#3619;&#3632;&#3610;&#3640;&#3626;&#3606;&#3634;&#3609;&#3632; &#3648;&#3594;&#3656;&#3609; &#3619;&#3629;&#3612;&#3621; Lab...">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="fw-bold mb-1">&#3627;&#3617;&#3634;&#3618;&#3648;&#3627;&#3605;&#3640; (Notes)</label>
                            <textarea name="notes" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6"><label class="fw-bold small mb-1">&#3619;&#3641;&#3611;&#3616;&#3634;&#3614;&#3611;&#3619;&#3632;&#3585;&#3629;&#3610;</label><input type="file" name="photo_evidence" class="form-control" accept="image/*"></div>
                            <div class="col-md-6"><label class="fw-bold small mb-1">&#3648;&#3629;&#3585;&#3626;&#3634;&#3619;&#3649;&#3609;&#3610; (Report)</label><input type="file" name="ref_document" class="form-control"></div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="inspection_history.php?asset_id=<?php echo $asset_id; ?>" class="btn btn-outline-secondary px-4">&#3618;&#3585;&#3648;&#3621;&#3636;&#3585;</a>
                            <button type="submit" class="btn btn-success px-5 shadow-sm">&#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3612;&#3621; <i class="fa-solid fa-save"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleInput(selectId, boxId) {
        const select = document.getElementById(selectId);
        const box = document.getElementById(boxId);
        box.style.display = (select.value === 'Other') ? 'block' : 'none';
    }

    function toggleResultOther(show) {
        const box = document.getElementById('result_other_box');
        box.style.display = show ? 'block' : 'none';
        const input = box.querySelector('input');
        input.required = show;
        if(show) input.focus();
    }

    // Auto-select from URL (&#3606;&#3657;&#3634;&#3585;&#3604;&#3617;&#3634;&#3592;&#3634;&#3585;&#3627;&#3609;&#3657;&#3634; Dashboard)
    window.addEventListener('load', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const taskType = urlParams.get('task_type');
        if (taskType) {
            const select = document.getElementById('insp_type');
            let matched = false;
            for (let i = 0; i < select.options.length; i++) {
                if (select.options[i].value === taskType) {
                    select.selectedIndex = i;
                    matched = true;
                    break;
                }
            }
            if (!matched) {
                select.value = 'Other';
                toggleInput('insp_type', 'other_insp_box');
                document.querySelector('input[name="inspection_type_other"]').value = taskType;
            }
        }
    });
</script>
</body>
</html>