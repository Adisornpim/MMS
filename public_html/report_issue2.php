<?php
// report_issue.php - V.2 (Switch Asset Feature)
session_start();
require_once 'db.php';

// 1. &#3610;&#3633;&#3591;&#3588;&#3633;&#3610;&#3621;&#3655;&#3629;&#3585;&#3629;&#3636;&#3609;
if (!isset($_SESSION['user_id'])) { 
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$asset_id = $_GET['asset_id'] ?? '';

if (!$asset_id) die("Error: &#3652;&#3617;&#3656;&#3619;&#3632;&#3610;&#3640; ID &#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;");

// 2. &#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;&#3611;&#3633;&#3592;&#3592;&#3640;&#3610;&#3633;&#3609;
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $asset_id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) die("&#3652;&#3617;&#3656;&#3614;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;");

// -----------------------------------------------------------
// 3. (New) &#3604;&#3638;&#3591;&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619; "&#3605;&#3633;&#3623;&#3629;&#3639;&#3656;&#3609;" &#3607;&#3637;&#3656;&#3594;&#3639;&#3656;&#3629;&#3648;&#3627;&#3617;&#3639;&#3629;&#3609;&#3585;&#3633;&#3609; (Siblings)
// -----------------------------------------------------------
// &#3648;&#3591;&#3639;&#3656;&#3629;&#3609;&#3652;&#3586;: &#3594;&#3639;&#3656;&#3629;&#3648;&#3604;&#3637;&#3618;&#3623;&#3585;&#3633;&#3609; (name_en), &#3626;&#3634;&#3586;&#3634;&#3648;&#3604;&#3637;&#3618;&#3623;&#3585;&#3633;&#3609; (branch), &#3649;&#3605;&#3656;&#3652;&#3617;&#3656;&#3651;&#3594;&#3656; ID &#3611;&#3633;&#3592;&#3592;&#3640;&#3610;&#3633;&#3609;
$sql_sib = "SELECT id, asset_code, serial_number, location 
            FROM assets 
            WHERE name_en = :name 
            AND branch = :branch 
            AND id != :current_id 
            ORDER BY asset_code ASC";
$stmt_sib = $conn->prepare($sql_sib);
$stmt_sib->execute([
    ':name' => $asset['name_en'],
    ':branch' => $asset['branch'],
    ':current_id' => $asset_id
]);
$siblings = $stmt_sib->fetchAll();


// 4. &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3648;&#3617;&#3639;&#3656;&#3629;&#3585;&#3604;&#3626;&#3656;&#3591; (Logic &#3648;&#3604;&#3636;&#3617;)
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $notes = $_POST['notes'];
    
    $photo_filename = NULL;
    if (!empty($_FILES['photo']['name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $new_name = "issue_" . time() . "." . $ext;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/" . $new_name)) {
            $photo_filename = $new_name;
        }
    }

    $sql = "INSERT INTO inspections (asset_id, inspector_id, inspection_type, result, notes, photo_evidence) 
            VALUES (:aid, :uid, 'Ad-hoc Request', 'Fail', :note, :img)";
    $conn->prepare($sql)->execute([
        ':aid' => $asset_id, ':uid' => $user_id, ':note' => $notes, ':img' => $photo_filename
    ]);

    $conn->prepare("UPDATE assets SET status = 'Under Repair' WHERE id = ?")->execute([$asset_id]);

    $msg = "<div class='alert alert-success'>&#9989; &#3649;&#3592;&#3657;&#3591;&#3595;&#3656;&#3629;&#3617;&#3626;&#3635;&#3648;&#3619;&#3655;&#3592;! &#3610;&#3633;&#3609;&#3607;&#3638;&#3585;&#3626;&#3606;&#3634;&#3609;&#3632;&#3649;&#3621;&#3657;&#3623;</div>";
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .asset-card { border-top: 5px solid #dc3545; }
        .switch-btn { font-size: 0.8rem; border-radius: 20px; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-3 mb-5">
    <div class="card shadow-sm border-0 asset-card">
        <div class="card-body">
            
            <?php echo $msg; ?>

            <div class="text-center mb-4">
                <?php if($asset['asset_image']): ?>
                    <img src="uploads/<?php echo $asset['asset_image']; ?>" class="img-thumbnail mb-2 rounded-3" style="max-height: 150px; object-fit: cover;">
                <?php endif; ?>
                
                <h4 class="text-primary fw-bold mb-1"><?php echo htmlspecialchars($asset['asset_code']); ?></h4>
                <div class="fs-5 fw-bold text-dark"><?php echo htmlspecialchars($asset['name_en']); ?></div>
                <div class="text-muted small">SN: <?php echo htmlspecialchars($asset['serial_number']); ?></div>

                <?php if (count($siblings) > 0): ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm mt-2 switch-btn px-3" data-bs-toggle="modal" data-bs-target="#switchModal">
                        <i class="fa-solid fa-repeat"></i> &#3652;&#3617;&#3656;&#3651;&#3594;&#3656;&#3605;&#3633;&#3623;&#3609;&#3637;&#3657;? &#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;
                    </button>
                <?php endif; ?>
            </div>

            <hr>

            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="fw-bold"><i class="fa-solid fa-pen"></i> &#3629;&#3634;&#3585;&#3634;&#3619;&#3607;&#3637;&#3656;&#3614;&#3610; / &#3611;&#3633;&#3597;&#3627;&#3634;</label>
                    <textarea name="notes" class="form-control bg-white" rows="4" placeholder="&#3619;&#3632;&#3610;&#3640;&#3629;&#3634;&#3585;&#3634;&#3619;&#3648;&#3626;&#3637;&#3618;..." required></textarea>
                </div>

                <div class="mb-4">
                    <label class="fw-bold"><i class="fa-solid fa-camera"></i> &#3606;&#3656;&#3634;&#3618;&#3619;&#3641;&#3611; (&#3606;&#3657;&#3634;&#3617;&#3637;)</label>
                    <input type="file" name="photo" class="form-control" accept="image/*" capture="environment">
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-danger btn-lg shadow">
                        <i class="fa-solid fa-paper-plane"></i> &#3626;&#3656;&#3591;&#3649;&#3592;&#3657;&#3591;&#3595;&#3656;&#3629;&#3617; (Submit)
                    </button>
                    <a href="index.php" class="btn btn-light text-muted">&#3618;&#3585;&#3648;&#3621;&#3636;&#3585;</a>
                </div>
            </form>

        </div>
    </div>
</div>

<div class="modal fade" id="switchModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fs-6">&#3648;&#3621;&#3639;&#3629;&#3585;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619; (&#3594;&#3609;&#3636;&#3604;&#3648;&#3604;&#3637;&#3618;&#3623;&#3585;&#3633;&#3609;)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($siblings as $sib): ?>
                        <a href="report_issue.php?asset_id=<?php echo $sib['id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-bold text-primary"><?php echo htmlspecialchars($sib['asset_code']); ?></div>
                                <small class="text-muted">SN: <?php echo htmlspecialchars($sib['serial_number']); ?></small>
                            </div>
                            <span class="badge bg-light text-dark border">
                                <i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($sib['location']); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer bg-light p-2 justify-content-center">
                <small class="text-muted">&#3648;&#3621;&#3639;&#3629;&#3585;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3648;&#3614;&#3639;&#3656;&#3629;&#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609;&#3607;&#3633;&#3609;&#3607;&#3637;</small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>