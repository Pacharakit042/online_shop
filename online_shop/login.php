<?php
require 'session_timeout.php';
require_once 'config.php';

// If user is already logged in, redirect them
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];
    $error = '';

    if (empty($username_or_email) || empty($password)) {
        $error = "กรุณากรอกชื่อผู้ใช้และรหัสผ่าน";
    } else {
        //เอาค่าที่รับมาจากฟอร์ม ไปตรวจสอบว่ามีข้อมูลตรงกับใน db หรือไม่
        $sql = "SELECT * FROM users WHERE (username = ? OR email = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$username_or_email, $username_or_email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin/index.php");
            } else {
                header("Location: index.php");
            }
            exit();
        } else {
            $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ</title>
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
                            <h5 class="mt-3">เข้าสู่ระบบ</h5>
                        </div>

                        <?php if (isset($_GET['register']) && $_GET['register'] === 'success'): ?>
                            <div class="alert alert-success">สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ</div>
                        <?php endif; ?>
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="post">
                            <div class="form-floating mb-3">
                                <input type="text" name="username_or_email" id="username_or_email" class="form-control" placeholder="ชื่อผู้ใช้หรืออีเมล" required>
                                <label for="username_or_email">ชื่อผู้ใช้หรืออีเมล</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="password" name="password" id="password" class="form-control" placeholder="รหัสผ่าน" required>
                                <label for="password">รหัสผ่าน</label>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">เข้าสู่ระบบ</button>
                            </div>
                        </form>
                        <hr class="my-4">
                        <div class="text-center">
                            <small>ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิกที่นี่</a></small>
                        </div>
                         <div class="text-center mt-3">
                            <a href="index.php" class="text-decoration-none"><i class="bi bi-arrow-left"></i> กลับไปหน้าร้านค้า</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>