<?php
// print_qr.php - &#3626;&#3619;&#3657;&#3634;&#3591; QR Code &#3626;&#3635;&#3627;&#3619;&#3633;&#3610;&#3611;&#3619;&#3636;&#3657;&#3609;&#3626;&#3605;&#3636;&#3585;&#3648;&#3585;&#3629;&#3619;&#3660;
require_once 'db.php';

if (!isset($_GET['id'])) { die("&#3619;&#3632;&#3610;&#3640; ID &#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;"); }
$id = $_GET['id'];

// &#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3648;&#3588;&#3619;&#3639;&#3656;&#3629;&#3591;&#3592;&#3633;&#3585;&#3619;
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = :id");
$stmt->execute([':id' => $id]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) { die("&#3652;&#3617;&#3656;&#3614;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;"); }

// **&#3626;&#3635;&#3588;&#3633;&#3597;: &#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609;&#3605;&#3619;&#3591;&#3609;&#3637;&#3657;&#3648;&#3611;&#3655;&#3609;&#3650;&#3604;&#3648;&#3617;&#3609;&#3592;&#3619;&#3636;&#3591;&#3586;&#3629;&#3591;&#3588;&#3640;&#3603;**
// &#3621;&#3636;&#3591;&#3585;&#3660;&#3607;&#3637;&#3656;&#3592;&#3632;&#3651;&#3627;&#3657;&#3648;&#3604;&#3657;&#3591;&#3652;&#3611;&#3648;&#3617;&#3639;&#3656;&#3629;&#3626;&#3649;&#3585;&#3609; (&#3652;&#3611;&#3627;&#3609;&#3657;&#3634;&#3649;&#3592;&#3657;&#3591;&#3595;&#3656;&#3629;&#3617;)
$base_url = "https://mms.mogit.co.th"; 
$target_url = $base_url . "/report_issue.php?asset_id=" . $id;

// &#3626;&#3619;&#3657;&#3634;&#3591; URL &#3586;&#3629;&#3591;&#3619;&#3641;&#3611; QR Code (&#3651;&#3594;&#3657; API &#3615;&#3619;&#3637;)
$qr_api = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($target_url);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Print QR - <?php echo htmlspecialchars($asset['asset_code']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* &#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634;&#3626;&#3635;&#3627;&#3619;&#3633;&#3610;&#3585;&#3634;&#3619;&#3611;&#3619;&#3636;&#3657;&#3609; (&#3586;&#3609;&#3634;&#3604; Label Sticker &#3607;&#3633;&#3656;&#3623;&#3652;&#3611;) */
        body { background: #eee; }
        .sticker-card {
            width: 300px; /* &#3611;&#3619;&#3633;&#3610;&#3586;&#3609;&#3634;&#3604;&#3605;&#3634;&#3617;&#3605;&#3657;&#3629;&#3591;&#3585;&#3634;&#3619; */
            height: 180px;
            background: white;
            border: 2px solid #000;
            padding: 10px;
            margin: 20px auto;
            display: flex;
            align-items: center;
            justify_content: space-between;
            page-break-inside: avoid;
        }
        .qr-img { width: 110px; height: 110px; }
        .info { flex: 1; padding-left: 10px; font-size: 12px; }
        .asset-code { font-size: 18px; font-weight: bold; }
        .btn-print { margin-top: 20px; }
        
        @media print {
            body { background: white; }
            .no-print { display: none; }
            .sticker-card { border: 1px solid #000; margin: 0; position: absolute; top: 0; left: 0; }
        }
    </style>
</head>
<body class="text-center">

    <div class="sticker-card">
        <img src="<?php echo $qr_api; ?>" class="qr-img">
        
        <div class="info text-start">
            <div class="asset-code"><?php echo htmlspecialchars($asset['asset_code']); ?></div>
            <div class="fw-bold"><?php echo mb_strimwidth(htmlspecialchars($asset['name_en']), 0, 20, "..."); ?></div>
            <div>SN: <?php echo htmlspecialchars($asset['serial_number']); ?></div>
            <div class="mt-2 text-muted" style="font-size: 10px;">
                Scan to Report / Info<br>
                MMS System
            </div>
        </div>
    </div>

    <div class="no-print mt-4">
        <button onclick="window.print()" class="btn btn-primary btn-lg"><i class="fa fa-print"></i> Print Sticker</button>
        <br><br>
        <a href="assets.php" class="text-muted">&#3585;&#3621;&#3633;&#3610;&#3627;&#3609;&#3657;&#3634;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;</a>
    </div>

</body>
</html>