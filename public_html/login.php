<?php
// &#3648;&#3611;&#3636;&#3604;&#3649;&#3626;&#3604;&#3591; Error (&#3648;&#3629;&#3634;&#3652;&#3623;&#3657;&#3649;&#3585;&#3657;&#3611;&#3633;&#3597;&#3627;&#3634;&#3627;&#3609;&#3657;&#3634;&#3586;&#3634;&#3623;)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// &#3648;&#3619;&#3637;&#3618;&#3585;&#3651;&#3594;&#3657;&#3652;&#3615;&#3621;&#3660;&#3605;&#3633;&#3657;&#3591;&#3588;&#3656;&#3634; Google
// (&#3606;&#3657;&#3634;&#3652;&#3615;&#3621;&#3660;&#3609;&#3637;&#3657;&#3652;&#3617;&#3656;&#3617;&#3637;&#3629;&#3618;&#3641;&#3656;&#3592;&#3619;&#3636;&#3591; &#3627;&#3619;&#3639;&#3629;&#3594;&#3639;&#3656;&#3629;&#3612;&#3636;&#3604; &#3610;&#3619;&#3619;&#3607;&#3633;&#3604;&#3609;&#3637;&#3657;&#3592;&#3632;&#3607;&#3635;&#3651;&#3627;&#3657;&#3648;&#3623;&#3655;&#3610;&#3614;&#3633;&#3591;&#3607;&#3633;&#3609;&#3607;&#3637;)
require_once 'google_config.php'; 
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMS Login - &#3648;&#3586;&#3657;&#3634;&#3626;&#3641;&#3656;&#3619;&#3632;&#3610;&#3610;</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-card { width: 100%; max-width: 400px; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); background: white; }
        .btn-google { background-color: #db4437; color: white; border: none; }
        .btn-google:hover { background-color: #c53929; color: white; }
        .or-divider { display: flex; align-items: center; margin: 20px 0; color: #aaa; font-size: 0.9rem; }
        .or-divider::before, .or-divider::after { content: ""; flex: 1; border-bottom: 1px solid #ddd; }
        .or-divider::before { margin-right: 10px; }
        .or-divider::after { margin-left: 10px; }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fa-solid fa-screwdriver-wrench"></i> MMS System</h3>
        <p class="text-muted">&#3619;&#3632;&#3610;&#3610;&#3610;&#3619;&#3636;&#3627;&#3634;&#3619;&#3591;&#3634;&#3609;&#3595;&#3656;&#3629;&#3617;&#3610;&#3635;&#3619;&#3640;&#3591;</p>
    </div>
    
    <div class="d-grid gap-2 mb-3">
        <a href="<?php echo isset($login_url) ? $login_url : '#'; ?>" class="btn btn-google btn-lg">
            <i class="fa-brands fa-google me-2"></i> &#3648;&#3586;&#3657;&#3634;&#3626;&#3641;&#3656;&#3619;&#3632;&#3610;&#3610;&#3604;&#3657;&#3623;&#3618; Gmail
        </a>
    </div>

    <div class="or-divider">&#3627;&#3619;&#3639;&#3629; &#3648;&#3586;&#3657;&#3634;&#3626;&#3641;&#3656;&#3619;&#3632;&#3610;&#3610;&#3604;&#3657;&#3623;&#3618;&#3619;&#3627;&#3633;&#3626;&#3612;&#3656;&#3634;&#3609;</div>

    <form action="check_login.php" method="POST">
        
        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-danger text-center py-2 mb-3">
                <small><i class="fa-solid fa-circle-exclamation"></i> &#3594;&#3639;&#3656;&#3629;&#3612;&#3641;&#3657;&#3651;&#3594;&#3657;&#3627;&#3619;&#3639;&#3629;&#3619;&#3627;&#3633;&#3626;&#3612;&#3656;&#3634;&#3609;&#3652;&#3617;&#3656;&#3606;&#3641;&#3585;&#3605;&#3657;&#3629;&#3591;</small>
            </div>
        <?php endif; ?>

        <div class="mb-3">
            <div class="form-floating">
                <input type="text" name="username" class="form-control" id="username" placeholder="Username" required>
                <label for="username">&#3594;&#3639;&#3656;&#3629;&#3612;&#3641;&#3657;&#3651;&#3594;&#3657; (Username)</label>
            </div>
        </div>
        
        <div class="mb-3">
            <div class="form-floating">
                <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
                <label for="password">&#3619;&#3627;&#3633;&#3626;&#3612;&#3656;&#3634;&#3609; (Password)</label>
            </div>
        </div>
        
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-outline-primary btn-lg">&#3648;&#3586;&#3657;&#3634;&#3626;&#3641;&#3656;&#3619;&#3632;&#3610;&#3610;</button>
        </div>
    </form>
    
    <div class="text-center mt-4 text-muted" style="font-size: 0.8rem;">
        &#3617;&#3634;&#3605;&#3619;&#3600;&#3634;&#3609; OPITO & Risk Based Maintenance
    </div>
</div>

</body>
</html>