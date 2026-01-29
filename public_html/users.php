<?php
// users.php - V.12 (With Math CAPTCHA for Delete/Edit/Invite)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// 1. &#3648;&#3594;&#3655;&#3588;&#3626;&#3636;&#3607;&#3608;&#3636;&#3660; (Manager/Admin Only)
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$role = $_SESSION['role'];
if ($role !== 'manager' && $role !== 'admin') {
    die("<div class='alert alert-danger text-center mt-5'>&#9940; Access Denied</div>");
}

$msg = "";

// ---------------------------------------------------------
// 2. &#3626;&#3619;&#3657;&#3634;&#3591;&#3650;&#3592;&#3607;&#3618;&#3660;&#3648;&#3621;&#3586; CAPTCHA (&#3626;&#3640;&#3656;&#3617;&#3648;&#3621;&#3586; 1-9) &#3648;&#3585;&#3655;&#3610;&#3621;&#3591; Session
// ---------------------------------------------------------
if (!isset($_SESSION['captcha_result'])) {
    $n1 = rand(1, 9);
    $n2 = rand(1, 9);
    $_SESSION['captcha_msg'] = "$n1 + $n2 = ?";
    $_SESSION['captcha_result'] = $n1 + $n2;
}
// &#3604;&#3638;&#3591;&#3588;&#3656;&#3634;&#3650;&#3592;&#3607;&#3618;&#3660;&#3611;&#3633;&#3592;&#3592;&#3640;&#3610;&#3633;&#3609;&#3617;&#3634;&#3651;&#3594;&#3657;
$captcha_question = $_SESSION['captcha_msg'];

// &#3615;&#3633;&#3591;&#3585;&#3660;&#3594;&#3633;&#3609;&#3619;&#3637;&#3648;&#3595;&#3655;&#3605; CAPTCHA (&#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609;&#3650;&#3592;&#3607;&#3618;&#3660;&#3651;&#3627;&#3617;&#3656;&#3648;&#3617;&#3639;&#3656;&#3629;&#3607;&#3635;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3648;&#3626;&#3619;&#3655;&#3592;)
function resetCaptcha() {
    $n1 = rand(1, 9);
    $n2 = rand(1, 9);
    $_SESSION['captcha_msg'] = "$n1 + $n2 = ?";
    $_SESSION['captcha_result'] = $n1 + $n2;
}


// ---------------------------------------------------------
// 3. &#3592;&#3633;&#3604;&#3585;&#3634;&#3619; Action (POST)
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // &#3605;&#3619;&#3623;&#3592;&#3626;&#3629;&#3610; CAPTCHA &#3585;&#3656;&#3629;&#3609;&#3607;&#3635;&#3607;&#3640;&#3585;&#3629;&#3618;&#3656;&#3634;&#3591;!
    $user_ans = isset($_POST['captcha_ans']) ? intval($_POST['captcha_ans']) : 0;
    $real_ans = isset($_SESSION['captcha_result']) ? intval($_SESSION['captcha_result']) : -999;

    if ($user_ans !== $real_ans) {
        $msg = "<div class='alert alert-danger'>&#10060; <b>Security Check Failed:</b> &#3588;&#3635;&#3605;&#3629;&#3610;&#3610;&#3623;&#3585;&#3648;&#3621;&#3586;&#3652;&#3617;&#3656;&#3606;&#3641;&#3585;&#3605;&#3657;&#3629;&#3591; &#3585;&#3619;&#3640;&#3603;&#3634;&#3621;&#3629;&#3591;&#3651;&#3627;&#3617;&#3656; ($captcha_question)</div>";
    } 
    else {
        // &#9989; &#3606;&#3657;&#3634; CAPTCHA &#3612;&#3656;&#3634;&#3609; &#3651;&#3627;&#3657;&#3607;&#3635;&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3605;&#3656;&#3629;&#3652;&#3604;&#3657;

        // A. Invite (&#3648;&#3614;&#3636;&#3656;&#3617; User)
        if ($_POST['action'] == 'invite') {
            try {
                $username = explode('@', $_POST['email'])[0];
                $sql = "INSERT INTO users (fullname, email, username, password, role, branch) VALUES (:n, :e, :u, 'dummy', :r, :b)";
                $conn->prepare($sql)->execute([
                    ':n' => $_POST['fullname'], ':e' => $_POST['email'], 
                    ':u' => $username, ':r' => $_POST['role'], ':b' => $_POST['branch']
                ]);
                $msg = "<div class='alert alert-success'>&#9989; &#3648;&#3614;&#3636;&#3656;&#3617; User &#3626;&#3635;&#3648;&#3619;&#3655;&#3592;!</div>";
                resetCaptcha(); // &#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609;&#3650;&#3592;&#3607;&#3618;&#3660;
            } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
        }

        // B. Edit (&#3649;&#3585;&#3657;&#3652;&#3586;)
        elseif ($_POST['action'] == 'edit') {
            try {
                $sql = "UPDATE users SET fullname = :n, role = :r, branch = :b WHERE id = :id";
                $conn->prepare($sql)->execute([
                    ':n' => $_POST['fullname'], ':r' => $_POST['role'], 
                    ':b' => $_POST['branch'], ':id' => $_POST['user_id']
                ]);
                $msg = "<div class='alert alert-success'>&#9989; &#3649;&#3585;&#3657;&#3652;&#3586;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3626;&#3635;&#3648;&#3619;&#3655;&#3592;!</div>";
                resetCaptcha(); 
            } catch (PDOException $e) { $msg = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>"; }
        }

        // C. Delete (&#3621;&#3610;) - &#3648;&#3611;&#3621;&#3637;&#3656;&#3618;&#3609;&#3617;&#3634;&#3651;&#3594;&#3657; POST &#3649;&#3607;&#3609; GET &#3648;&#3614;&#3639;&#3656;&#3629;&#3588;&#3623;&#3634;&#3617;&#3611;&#3621;&#3629;&#3604;&#3616;&#3633;&#3618;
        elseif ($_POST['action'] == 'delete') {
            if ($_POST['user_id'] == $_SESSION['user_id']) {
                $msg = "<div class='alert alert-danger'>&#9940; &#3621;&#3610;&#3605;&#3633;&#3623;&#3648;&#3629;&#3591;&#3652;&#3617;&#3656;&#3652;&#3604;&#3657;</div>";
            } else {
                $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$_POST['user_id']]);
                $msg = "<div class='alert alert-warning'>&#128465;&#65039; &#3621;&#3610;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;&#3648;&#3619;&#3637;&#3618;&#3610;&#3619;&#3657;&#3629;&#3618;!</div>";
                resetCaptcha();
            }
        }
    }
}

// &#3650;&#3627;&#3621;&#3604;&#3650;&#3592;&#3607;&#3618;&#3660;&#3651;&#3627;&#3617;&#3656;&#3629;&#3637;&#3585;&#3588;&#3619;&#3633;&#3657;&#3591; (&#3648;&#3612;&#3639;&#3656;&#3629;&#3606;&#3641;&#3585;&#3619;&#3637;&#3648;&#3595;&#3655;&#3605;&#3652;&#3611;&#3649;&#3621;&#3657;&#3623;&#3651;&#3609; if)
$captcha_question = $_SESSION['captcha_msg'];

// &#3604;&#3638;&#3591;&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629; User
$users = $conn->query("SELECT * FROM users ORDER BY branch ASC, role ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>User Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .captcha-box { background-color: #e9ecef; border-left: 4px solid #0d6efd; padding: 10px; border-radius: 4px; }
        .captcha-label { font-size: 1.1rem; font-weight: bold; color: #0d6efd; }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">&#128295; MMS System</a>
            <a href="index.php" class="btn btn-outline-light btn-sm">&#3585;&#3621;&#3633;&#3610; Dashboard</a>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fa-solid fa-users-gear"></i> User Management</h3>
            <button class="btn btn-primary shadow-sm" onclick="openInviteModal()">
                <i class="fa-solid fa-envelope"></i> Invite New User
            </button>
        </div>

        <?php echo $msg; ?>

        <div class="card shadow border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name / Email</th>
                                <th>Role</th>
                                <th>Branch</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($u['fullname']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($u['email']); ?></small>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo ucfirst($u['role']); ?></span></td>
                                <td><?php echo htmlspecialchars($u['branch']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-warning me-1" 
                                            onclick="openEditModal('<?php echo $u['id']; ?>', '<?php echo htmlspecialchars($u['fullname']); ?>', '<?php echo $u['role']; ?>', '<?php echo $u['branch']; ?>')">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>

                                    <button class="btn btn-sm btn-outline-danger"
                                            onclick="openDeleteModal('<?php echo $u['id']; ?>', '<?php echo htmlspecialchars($u['fullname']); ?>')">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php 
    $captcha_html = '
        <div class="mb-3 captcha-box">
            <label class="form-label">&#128274; Security Check: <span class="captcha-label">'.$captcha_question.'</span></label>
            <input type="number" name="captcha_ans" class="form-control" placeholder="&#3651;&#3626;&#3656;&#3612;&#3621;&#3621;&#3633;&#3614;&#3608;&#3660;&#3605;&#3633;&#3623;&#3648;&#3621;&#3586;..." required autocomplete="off">
            <div class="form-text small">&#3585;&#3619;&#3640;&#3603;&#3634;&#3605;&#3629;&#3610;&#3588;&#3635;&#3606;&#3634;&#3617;&#3610;&#3623;&#3585;&#3648;&#3621;&#3586;&#3648;&#3614;&#3639;&#3656;&#3629;&#3618;&#3639;&#3609;&#3618;&#3633;&#3609; (&#3611;&#3657;&#3629;&#3591;&#3585;&#3633;&#3609;&#3585;&#3634;&#3619;&#3585;&#3604;&#3612;&#3636;&#3604;)</div>
        </div>
    ';
    ?>

    <div class="modal fade" id="inviteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Invite User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="invite">
                        <div class="mb-3"><label>Name</label><input type="text" name="fullname" class="form-control" required></div>
                        <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
                        <div class="row mb-3">
                            <div class="col"><label>Role</label><select name="role" class="form-select"><option value="technician">Technician</option><option value="supervisor">Supervisor</option><option value="manager">Manager</option></select></div>
                            <div class="col"><label>Branch</label><select name="branch" class="form-select"><option value="Laem Chabang">Laem Chabang</option><option value="Songkhla">Songkhla</option></select></div>
                        </div>
                        <?php echo $captcha_html; ?>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="user_id" id="edit_id">
                        <div class="mb-3"><label>Name</label><input type="text" name="fullname" id="edit_fullname" class="form-control" required></div>
                        <div class="row mb-3">
                            <div class="col"><label>Role</label><select name="role" id="edit_role" class="form-select"><option value="technician">Technician</option><option value="supervisor">Supervisor</option><option value="manager">Manager</option></select></div>
                            <div class="col"><label>Branch</label><select name="branch" id="edit_branch" class="form-select"><option value="Laem Chabang">Laem Chabang</option><option value="Songkhla">Songkhla</option></select></div>
                        </div>
                        <?php echo $captcha_html; ?>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-warning">Save Changes</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation"></i> Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" id="delete_id">
                        
                        <p class="lead">&#3588;&#3640;&#3603;&#3605;&#3657;&#3629;&#3591;&#3585;&#3634;&#3619;&#3621;&#3610;&#3612;&#3641;&#3657;&#3651;&#3594;&#3657;&#3609;&#3637;&#3657;&#3592;&#3619;&#3636;&#3591;&#3627;&#3619;&#3639;&#3629;&#3652;&#3617;&#3656;?</p>
                        <h4 class="text-center text-danger fw-bold my-3" id="delete_name"></h4>
                        <p class="text-muted small text-center">&#3585;&#3634;&#3619;&#3585;&#3619;&#3632;&#3607;&#3635;&#3609;&#3637;&#3657;&#3652;&#3617;&#3656;&#3626;&#3634;&#3617;&#3634;&#3619;&#3606;&#3648;&#3619;&#3637;&#3618;&#3585;&#3588;&#3639;&#3609;&#3652;&#3604;&#3657;</p>
                        
                        <hr>
                        <?php echo $captcha_html; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Confirm Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        var inviteModal = new bootstrap.Modal(document.getElementById('inviteModal'));
        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

        function openInviteModal() { inviteModal.show(); }

        function openEditModal(id, name, role, branch) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_fullname').value = name;
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_branch').value = branch;
            editModal.show();
        }

        function openDeleteModal(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_name').innerText = name;
            deleteModal.show();
        }
    </script>
</body>
</html>