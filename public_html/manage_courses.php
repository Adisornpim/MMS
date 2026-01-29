<?php
// manage_courses.php - &#3592;&#3633;&#3604;&#3585;&#3634;&#3619;&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629;&#3627;&#3621;&#3633;&#3585;&#3626;&#3641;&#3605;&#3619;
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// Check Permissions (Manager/Admin Only)
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if ($_SESSION['role'] !== 'manager' && $_SESSION['role'] !== 'admin') { die("Access Denied"); }

// Handle Post (Add/Delete)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add') {
        $code = $_POST['course_code'];
        $name = $_POST['course_name'];
        $conn->prepare("INSERT INTO training_courses (course_code, course_name) VALUES (?, ?)")->execute([$code, $name]);
    } 
    elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
        $conn->prepare("DELETE FROM training_courses WHERE id = ?")->execute([$_POST['id']]);
    }
    header("Location: manage_courses.php");
    exit();
}

$courses = $conn->query("SELECT * FROM training_courses ORDER BY course_code ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Manage Courses</title>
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
                    <div class="card-header bg-primary text-white">&#3648;&#3614;&#3636;&#3656;&#3617;&#3627;&#3621;&#3633;&#3585;&#3626;&#3641;&#3605;&#3619;&#3651;&#3627;&#3617;&#3656;</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-2">
                                <label>&#3619;&#3627;&#3633;&#3626;&#3627;&#3621;&#3633;&#3585;&#3626;&#3641;&#3605;&#3619; (Course Code)</label>
                                <input type="text" name="course_code" class="form-control" placeholder="&#3648;&#3594;&#3656;&#3609; BOSIET" required>
                            </div>
                            <div class="mb-3">
                                <label>&#3594;&#3639;&#3656;&#3629;&#3627;&#3621;&#3633;&#3585;&#3626;&#3641;&#3605;&#3619; (Course Name)</label>
                                <input type="text" name="course_name" class="form-control" placeholder="&#3648;&#3594;&#3656;&#3609; Basic Offshore Safety..." required>
                            </div>
                            <button type="submit" class="btn btn-success w-100">&#3610;&#3633;&#3609;&#3607;&#3638;&#3585;</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white font-weight-bold">&#3619;&#3634;&#3618;&#3594;&#3639;&#3656;&#3629;&#3627;&#3621;&#3633;&#3585;&#3626;&#3641;&#3605;&#3619;&#3607;&#3633;&#3657;&#3591;&#3627;&#3617;&#3604;</div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th style="width: 50px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $c): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($c['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($c['course_name']); ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('&#3618;&#3639;&#3609;&#3618;&#3633;&#3609;&#3621;&#3610;?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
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