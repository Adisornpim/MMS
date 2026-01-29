<?php
// manage_opito_specs.php - &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629; OPITO Product Specs
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// Check Permissions
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if ($_SESSION['role'] !== 'manager' && $_SESSION['role'] !== 'admin') { die("Access Denied"); }

// Handle Add/Delete
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add') {
        $name = trim($_POST['spec_name']);
        if(!empty($name)) {
            $conn->prepare("INSERT INTO opito_specs (spec_name) VALUES (?)")->execute([$name]);
        }
    } 
    elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
        $conn->prepare("DELETE FROM opito_specs WHERE id = ?")->execute([$_POST['id']]);
    }
    header("Location: manage_opito_specs.php");
    exit();
}

$specs = $conn->query("SELECT * FROM opito_specs ORDER BY spec_name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage OPITO Specs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">MMS System</a>
            <a href="assets.php" class="btn btn-outline-light btn-sm">&#3585;&#3621;&#3633;&#3610;&#3652;&#3611;&#3627;&#3609;&#3657;&#3634; Assets</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white">&#3648;&#3614;&#3636;&#3656;&#3617; Product Spec &#3651;&#3627;&#3617;&#3656;</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3">
                                <label>&#3594;&#3639;&#3656;&#3629; Spec (OPITO Product Spec Name)</label>
                                <input type="text" name="spec_name" class="form-control" placeholder="&#3648;&#3594;&#3656;&#3609; CA-EBS, Lifejacket..." required>
                            </div>
                            <button type="submit" class="btn btn-success w-100">&#3610;&#3633;&#3609;&#3607;&#3638;&#3585;</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white fw-bold">&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629; OPITO Product Specs</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light"><tr><th>Spec Name</th><th style="width:50px;">Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($specs as $s): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['spec_name']); ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('&#3618;&#3639;&#3609;&#3618;&#3633;&#3609;&#3621;&#3610;?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger border-0"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>