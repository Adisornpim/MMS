<?php
// assets.php - รายการเครื่องจักร (แก้ไข Error: training_courses)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// 1. ตรวจสอบ Login
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

// 2. ดึงข้อมูล User เพื่อเช็คสิทธิ์และสาขา
$user_id = $_SESSION['user_id'];
$stmt_u = $conn->prepare("SELECT role, branch, fullname FROM users WHERE id = :id");
$stmt_u->execute([':id' => $user_id]);
$current_user = $stmt_u->fetch(PDO::FETCH_ASSOC);

$role = $current_user['role'];
$my_branch = $current_user['branch'];
$fullname = $current_user['fullname'];
$isAdmin = ($role == 'manager' || $role == 'admin');

// 3. เตรียม Query ดึงข้อมูล Assets
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';

$sql = "SELECT * FROM assets WHERE 1=1";
$params = [];

// ถ้าไม่ใช่ Admin ให้ดูได้แค่สาขาตัวเอง
if (!$isAdmin) {
    $sql .= " AND branch = :branch";
    $params[':branch'] = $my_branch;
}

// ค้นหา (Search)
if (!empty($search)) {
    $sql .= " AND (asset_code LIKE :s OR name_en LIKE :s OR serial_number LIKE :s)";
    $params[':s'] = "%$search%";
}

// กรองสถานะ
if (!empty($filter_status)) {
    $sql .= " AND status = :st";
    $params[':st'] = $filter_status;
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Assets List - MMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; }
        .asset-img-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #dee2e6; cursor: zoom-in; transition: 0.2s; }
        .asset-img-thumb:hover { transform: scale(3); z-index: 100; position: relative; }
        .table-hover tbody tr:hover { background-color: #ffffff; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fa-solid fa-screwdriver-wrench text-warning"></i> MMS System</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link active" href="assets.php">Assets</a></li>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="repair_requests.php">งานซ่อม</a></li>
                </ul>
                <div class="text-white me-3 text-end d-none d-md-block">
                    <small class="d-block fw-bold"><?php echo htmlspecialchars($fullname); ?></small>
                    <small class="text-secondary"><?php echo htmlspecialchars($my_branch); ?></small>
                </div>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold"><i class="fa-solid fa-boxes-stacked"></i> ทะเบียนเครื่องจักร (Assets)</h4>
            <?php if($isAdmin || $role == 'supervisor'): ?>
            <a href="asset_add.php" class="btn btn-success shadow-sm"><i class="fa-solid fa-plus"></i> เพิ่มเครื่องจักร</a>
            <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body bg-light rounded">
                <form method="GET" class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="ค้นหารหัส, ชื่อ, Serial Number..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">-- ทุกสถานะ --</option>
                            <option value="Active" <?php echo ($filter_status=='Active')?'selected':''; ?>>Active (ปกติ)</option>
                            <option value="Under Repair" <?php echo ($filter_status=='Under Repair')?'selected':''; ?>>Under Repair (กำลังซ่อม)</option>
                            <option value="Inactive" <?php echo ($filter_status=='Inactive')?'selected':''; ?>>Inactive (เลิกใช้)</option>
                            <option value="Write-Off" <?php echo ($filter_status=='Write-Off')?'selected':''; ?>>Write-Off (ตัดจำหน่าย)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-search"></i> ค้นหา</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">รูปภาพ</th>
                                <th>รหัสเครื่องจักร</th>
                                <th>ชื่อเครื่องจักร</th>
                                <th>สถานที่/สาขา</th>
                                <th>สถานะ</th>
                                <th class="text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($assets) > 0): ?>
                                <?php foreach ($assets as $row): ?>
                                <tr>
                                    <td class="ps-3">
                                        <?php if($row['asset_image']): ?>
                                            <img src="uploads/<?php echo $row['asset_image']; ?>" class="asset-img-thumb">
                                        <?php else: ?>
                                            <div class="bg-secondary text-white d-flex align-items-center justify-content-center rounded" style="width:50px;height:50px;"><i class="fa-solid fa-camera"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-primary"><?php echo htmlspecialchars($row['asset_code']); ?></div>
                                        <small class="text-muted">SN: <?php echo htmlspecialchars($row['serial_number']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($row['name_en']); ?>
                                        <div class="small text-muted"><?php echo htmlspecialchars($row['name_th']); ?></div>
                                    </td>
                                    <td>
                                        <div><i class="fa-solid fa-location-dot text-danger"></i> <?php echo htmlspecialchars($row['location']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($row['branch']); ?></small>
                                    </td>
                                    <td>
                                        <?php 
                                            $st_class = 'bg-secondary';
                                            if($row['status'] == 'Active') $st_class = 'bg-success';
                                            if($row['status'] == 'Under Repair') $st_class = 'bg-danger';
                                            if($row['status'] == 'Inactive') $st_class = 'bg-warning text-dark';
                                        ?>
                                        <span class="badge <?php echo $st_class; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <?php if($isAdmin || $role == 'supervisor'): ?>
                                            <a href="asset_edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="แก้ไข">
                                                <i class="fa-solid fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                            <a href="inspection_history.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-info" title="ประวัติการตรวจ">
                                                <i class="fa-solid fa-history"></i>
                                            </a>

                                            <a href="schedule_manage.php?asset_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning text-dark" title="แผนบำรุงรักษา">
                                                <i class="fa-solid fa-calendar-days"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลเครื่องจักร</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>