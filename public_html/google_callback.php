<?php
// &#3648;&#3611;&#3636;&#3604;&#3649;&#3626;&#3604;&#3591; Error &#3607;&#3633;&#3657;&#3591;&#3627;&#3617;&#3604;
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';
require_once 'google_config.php';

// 1. &#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;&#3623;&#3656;&#3634; Google &#3626;&#3656;&#3591;&#3619;&#3627;&#3633;&#3626; (Code) &#3585;&#3621;&#3633;&#3610;&#3617;&#3634;&#3652;&#3627;&#3617;
if (isset($_GET['code'])) {
    
    // 2. &#3648;&#3629;&#3634;&#3619;&#3627;&#3633;&#3626; Code &#3652;&#3611;&#3649;&#3621;&#3585;&#3648;&#3611;&#3655;&#3609; Access Token
    $token_url = 'https://oauth2.googleapis.com/token';
    
    $post_data = [
        'client_id' => $google_client_id,
        'client_secret' => $google_client_secret,
        'redirect_uri' => $google_redirect_url,
        'grant_type' => 'authorization_code',
        'code' => $_GET['code']
    ];

    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    
    // &#128657; &#3648;&#3614;&#3636;&#3656;&#3617;&#3610;&#3619;&#3619;&#3607;&#3633;&#3604;&#3609;&#3637;&#3657;: &#3611;&#3636;&#3604;&#3585;&#3634;&#3619;&#3605;&#3619;&#3623;&#3592; SSL &#3594;&#3633;&#3656;&#3623;&#3588;&#3619;&#3634;&#3623; (&#3649;&#3585;&#3657;&#3611;&#3633;&#3597;&#3627;&#3634;&#3650;&#3630;&#3626;&#3605;&#3660;&#3610;&#3634;&#3591;&#3605;&#3633;&#3623; Block Google)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    
    $response = curl_exec($ch);
    $curl_error = curl_error($ch); // &#3648;&#3585;&#3655;&#3610; Error &#3586;&#3629;&#3591;&#3619;&#3632;&#3610;&#3610;&#3586;&#3609;&#3626;&#3656;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;
    curl_close($ch);

    // &#128373;&#65039;&#8205;&#9794;&#65039; &#3626;&#3656;&#3623;&#3609;&#3609;&#3633;&#3585;&#3626;&#3639;&#3610;: &#3648;&#3594;&#3655;&#3588;&#3623;&#3656;&#3634;&#3648;&#3585;&#3636;&#3604;&#3629;&#3632;&#3652;&#3619;&#3586;&#3638;&#3657;&#3609;
    if ($curl_error) {
        die("<h3>&#10060; &#3648;&#3585;&#3636;&#3604;&#3586;&#3657;&#3629;&#3612;&#3636;&#3604;&#3614;&#3621;&#3634;&#3604; CURL (&#3619;&#3632;&#3610;&#3610;&#3626;&#3656;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;):</h3> " . $curl_error);
    }

    $data = json_decode($response, true);
    
    // &#3606;&#3657;&#3634; Google &#3626;&#3656;&#3591; Error &#3585;&#3621;&#3633;&#3610;&#3617;&#3634;
    if (isset($data['error'])) {
        echo "<h3>&#10060; Google &#3611;&#3599;&#3636;&#3648;&#3626;&#3608;&#3585;&#3634;&#3619;&#3648;&#3594;&#3639;&#3656;&#3629;&#3617;&#3605;&#3656;&#3629;:</h3>";
        echo "<strong>Error:</strong> " . $data['error'] . "<br>";
        echo "<strong>Description:</strong> " . $data['error_description'] . "<br>";
        echo "<hr><strong>&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3607;&#3637;&#3656;&#3626;&#3656;&#3591;&#3652;&#3611;:</strong><pre>";
        print_r($post_data);
        echo "</pre>";
        exit();
    }
    
    // &#3606;&#3657;&#3634;&#3652;&#3617;&#3656;&#3617;&#3637; Token &#3585;&#3621;&#3633;&#3610;&#3617;&#3634;&#3648;&#3621;&#3618;
    if (!isset($data['access_token'])) {
        echo "<h3>&#10060; &#3652;&#3617;&#3656;&#3652;&#3604;&#3657;&#3619;&#3633;&#3610; Access Token &#3592;&#3634;&#3585; Google</h3>";
        echo "<strong>Response &#3607;&#3637;&#3656;&#3652;&#3604;&#3657;:</strong><pre>";
        print_r($data);
        echo "</pre>";
        exit();
    }
    
    // 3. &#3648;&#3629;&#3634; Token &#3652;&#3611;&#3604;&#3638;&#3591;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3650;&#3611;&#3619;&#3652;&#3615;&#3621;&#3660;
    $info_url = 'https://www.googleapis.com/oauth2/v1/userinfo?access_token=' . $data['access_token'];
    $ch_info = curl_init($info_url);
    curl_setopt($ch_info, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_info, CURLOPT_SSL_VERIFYPEER, false); // &#3611;&#3636;&#3604;&#3605;&#3619;&#3623;&#3592; SSL &#3648;&#3627;&#3617;&#3639;&#3629;&#3609;&#3585;&#3633;&#3609;
    $user_info = json_decode(curl_exec($ch_info), true);
    curl_close($ch_info);
    
    $email = $user_info['email'];
    $google_id = $user_info['id'];
    $fullname = $user_info['name'];

    // 4. &#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610;&#3651;&#3609;&#3600;&#3634;&#3609;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch();

    if ($user) {
        // &#9989; Login &#3626;&#3635;&#3648;&#3619;&#3655;&#3592;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];
        
        // &#3629;&#3633;&#3611;&#3648;&#3604;&#3605; Google ID
        $update = $conn->prepare("UPDATE users SET google_id = :gid WHERE id = :uid");
        $update->execute([':gid' => $google_id, ':uid' => $user['id']]);

        header("Location: index.php");
        exit();
    } else {
        // &#10060; &#3629;&#3637;&#3648;&#3617;&#3621;&#3652;&#3617;&#3656;&#3629;&#3618;&#3641;&#3656;&#3651;&#3609;&#3619;&#3632;&#3610;&#3610;
        echo "<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>";
        echo "<h2 style='color:red;'>&#9940; &#3652;&#3617;&#3656;&#3626;&#3634;&#3617;&#3634;&#3619;&#3606;&#3648;&#3586;&#3657;&#3634;&#3626;&#3641;&#3656;&#3619;&#3632;&#3610;&#3610;&#3652;&#3604;&#3657;</h2>";
        echo "<p>&#3629;&#3637;&#3648;&#3617;&#3621; <strong>" . htmlspecialchars($email) . "</strong> &#3652;&#3617;&#3656;&#3629;&#3618;&#3641;&#3656;&#3651;&#3609;&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629;&#3629;&#3609;&#3640;&#3597;&#3634;&#3605;</p>";
        echo "<a href='login.php' style='background:#0d6efd; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>&#3585;&#3621;&#3633;&#3610;&#3652;&#3611;&#3627;&#3609;&#3657;&#3634; Login</a>";
        echo "</div>";
        exit();
    }
} else {
    // &#3606;&#3657;&#3634;&#3652;&#3617;&#3656;&#3617;&#3637; Code &#3626;&#3656;&#3591;&#3617;&#3634;
    header("Location: login.php");
    exit();
}
?>