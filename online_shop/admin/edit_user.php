<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';

if (!isset($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = (int)$_GET['id'];

// Admins cannot edit their own profile on this page, they should use the main site's profile page.
if ($user_id === $_SESSION['user_id']) {
    $_SESSION['error'] = "ไม่สามารถแก้ไขข้อมูลตัวเองผ่านหน้านี้ได้";
    header("Location: users.php");
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    if (empty($full_name) || empty($email) || empty($role)) {
        $error = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "รูปแบบอีเมลไม่ถูกต้อง";
    } elseif (!in_array($role, ['admin', 'member'])) {
        $error = "บทบาทไม่ถูกต้อง";
    }

    if (!$error) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $error = "อีเมลนี้มีอยู่แล้วในระบบ";
        }
    }

    if (!$error) {
        $sql = "UPDATE users SET full_name = ?, email = ?, role = ? WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$full_name, $email, $role, $user_id]);
        $_SESSION['success'] = "แก้ไขข้อมูลสมาชิกสำเร็จ";
        header("Location: users.php");
        exit;
    }
}

$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['error'] = "ไม่พบสมาชิก";
    header("Location: users.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขสมาชิก</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { display: flex; min-height: 100vh; background-color: #f8f9fa; }
        .sidebar { width: 250px; background: #212529; color: white; flex-shrink: 0; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active { color: #fff; background-color: #495057; }
        .sidebar .nav-link:hover { color: #fff; background-color: #343a40; }
        .content { flex-grow: 1; padding: 2rem; }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar d-flex flex-column p-3">
    <a href="index.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
        <i class="bi bi-speedometer2 me-2"></i>
        <span class="fs-4">Admin Panel</span>
    </a>
    <hr>
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item"><a href="index.php" class="nav-link"><i class="bi bi-house-door me-2"></i>Dashboard</a></li>
        <li><a href="orders.php" class="nav-link"><i class="bi bi-receipt-cutoff me-2"></i>คำสั่งซื้อ</a></li>
        <li><a href="products.php" class="nav-link"><i class="bi bi-box-seam me-2"></i>สินค้า</a></li>
        <li><a href="category.php" class="nav-link"><i class="bi bi-tags me-2"></i>หมวดหมู่</a></li>
        <li><a href="users.php" class="nav-link active" aria-current="page"><i class="bi bi-people me-2"></i>สมาชิก</a></li>
    </ul>
    <hr>
    <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle me-2"></i>
            <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
        </a>
        <ul class="dropdown-menu dropdown-menu-dark text-small shadow" aria-labelledby="dropdownUser1">
            <li><a class="dropdown-item" href="../index.php" target="_blank">ดูหน้าร้าน</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="../logout.php">ออกจากระบบ</a></li>
        </ul>
    </div>
</div>

<!-- Main Content -->
<div class="content">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="users.php">สมาชิก</a></li>
            <li class="breadcrumb-item active" aria-current="page">แก้ไขสมาชิก</li>
        </ol>
    </nav>
    <h1 class="h3 mb-4">แก้ไขข้อมูล: <?= htmlspecialchars($user['username']) ?></h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post">
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <label for="username" class="form-label">ชื่อผู้ใช้</label>
                        <input type="text" id="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled readonly>
                        <small class="form-text text-muted">ไม่สามารถเปลี่ยนชื่อผู้ใช้ได้</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="full_name" class="form-label">ชื่อ-นามสกุล</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">อีเมล</label>
                        <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($user['email']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="role" class="form-label">บทบาท</label>
                        <select name="role" id="role" class="form-select">
                            <option value="member" <?= $user['role'] == 'member' ? 'selected' : '' ?>>Member</option>
                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end">
                    <a href="users.php" class="btn btn-secondary me-2">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save-fill"></i> บันทึกการแก้ไข
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>