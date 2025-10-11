<?php
require 'session_timeout.php';
require_once 'config.php';

// If user is already logged in, redirect them
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$errors = []; // Use a more standard variable name
$inputs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data and store for repopulation
    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $inputs = $_POST;

    // Validation
    if (empty($username) || empty($fullname) || empty($email) || empty($password) || empty($confirm_password)) {
        $errors[] = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "รูปแบบอีเมลไม่ถูกต้อง";
    }
    if (strlen($password) < 6) {
        $errors[] = "รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร";
    }
    if ($password !== $confirm_password) {
        $errors[] = "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน";
    }

    // Check for existing user if there are no other errors yet
    if (empty($errors)) {
        $sql = "SELECT user_id FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$username, $email]);

        if ($stmt->rowCount() > 0) {
            $errors[] = "ชื่อผู้ใช้หรืออีเมลนี้มีอยู่ในระบบแล้ว";
        }
    }

    // If no errors, create user
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users(username, full_name, email, password, role) VALUES (?, ?, ?, ?, 'member')";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$username, $fullname, $email, $hashedPassword])) {
            // Redirect to login with success message
            header("Location: login.php?register=success");
            exit();
        } else {
            $errors[] = "เกิดข้อผิดพลาดในการสมัครสมาชิก กรุณาลองใหม่อีกครั้ง";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center align-items-center vh-100">
            <div class="col-md-8 col-lg-6 col-xl-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4 p-lg-5">
                        <div class="text-center mb-4">
                            <a class="navbar-brand" href="index.php">
                                <i class="bi bi-shop fs-2"></i>
                                <h3 class="d-inline-block align-middle ms-2">Gaming Shop</h3>
                            </a>
                            <h5 class="mt-3">สร้างบัญชีใหม่</h5>
                        </div>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-0"><?= htmlspecialchars($error) ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post">
                            <div class="form-floating mb-3">
                                <input type="text" name="username" id="username" class="form-control" placeholder="ชื่อผู้ใช้" required value="<?= htmlspecialchars($inputs['username'] ?? '') ?>">
                                <label for="username">ชื่อผู้ใช้</label>
                            </div>
                             <div class="form-floating mb-3">
                                <input type="text" name="fullname" id="fullname" class="form-control" placeholder="ชื่อ-นามสกุล" required value="<?= htmlspecialchars($inputs['fullname'] ?? '') ?>">
                                <label for="fullname">ชื่อ-นามสกุล</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="email" name="email" id="email" class="form-control" placeholder="อีเมล" required value="<?= htmlspecialchars($inputs['email'] ?? '') ?>">
                                <label for="email">อีเมล</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="password" name="password" id="password" class="form-control" placeholder="รหัสผ่าน" required>
                                <label for="password">รหัสผ่าน (อย่างน้อย 6 ตัวอักษร)</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="ยืนยันรหัสผ่าน" required>
                                <label for="confirm_password">ยืนยันรหัสผ่าน</label>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">สมัครสมาชิก</button>
                            </div>
                        </form>
                        <hr class="my-4">
                        <div class="text-center">
                            <small>มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบที่นี่</a></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>