<?php
// google_config.php
$google_client_id = '914254438642-127n418lrvd0r4hupoee1bukpm2d57ih.apps.googleusercontent.com';
$google_client_secret = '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'; 
$google_redirect_url = 'https://mms.mogit.co.th/google_callback.php';

// URL &#3626;&#3635;&#3627;&#3619;&#3633;&#3610;&#3626;&#3656;&#3591;&#3588;&#3609;&#3652;&#3611; Login &#3607;&#3637;&#3656; Google
$login_url = 'https://accounts.google.com/o/oauth2/v2/auth?scope=' . urlencode('https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile') . '&redirect_uri=' . urlencode($google_redirect_url) . '&response_type=code&client_id=' . $google_client_id . '&access_type=online';
?>