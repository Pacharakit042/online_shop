<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';

// Handle Role Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $user_id_to_update = (int)$_POST['user_id'];
    $new_role = $_POST['role'];
    // Prevent admin from changing their own role
    if ($user_id_to_update !== $_SESSION['user_id'] && in_array($new_role, ['admin', 'member'])) {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->execute([$new_role, $user_id_to_update]);
        $_SESSION['success'] = "อัปเดตบทบาทผู้ใช้สำเร็จ";
    } else {
        $_SESSION['error'] = "ไม่สามารถเปลี่ยนบทบาทได้";
    }
    header("Location: users.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $user_id_to_delete = (int)$_GET['delete'];
    // Prevent admin from deleting themselves
    if ($user_id_to_delete !== $_SESSION['user_id']) {
        // Optional: Add more checks, e.g., ensure user has no pending orders
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$user_id_to_delete]);
        $_SESSION['success'] = "ลบสมาชิกเรียบร้อยแล้ว";
    } else {
        $_SESSION['error'] = "คุณไม่สามารถลบตัวเองได้";
    }
    header("Location: users.php");
    exit;
}

// Fetch all users (both members and admins for the list)
$stmt = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats for summary cards
$total_users = count($users);
$today_users_count = count(array_filter($users, fn($u) => date('Y-m-d', strtotime($u['created_at'])) === date('Y-m-d')));
$week_users_count = count(array_filter($users, fn($u) => strtotime($u['created_at']) >= strtotime('-7 days')));

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสมาชิก</title>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    <h1 class="h3 mb-4">จัดการสมาชิก</h1>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><h5>สมาชิกทั้งหมด</h5><h3 class="mb-0"><?= $total_users ?></h3></div>
                    <i class="bi bi-people-fill opacity-50" style="font-size: 3rem;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><h5>ใหม่วันนี้</h5><h3 class="mb-0"><?= $today_users_count ?></h3></div>
                    <i class="bi bi-person-check-fill opacity-50" style="font-size: 3rem;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div><h5>ใหม่สัปดาห์นี้</h5><h3 class="mb-0"><?= $week_users_count ?></h3></div>
                    <i class="bi bi-calendar-plus-fill opacity-50" style="font-size: 3rem;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> รายการสมาชิก</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>ชื่อผู้ใช้</th>
                            <th>อีเมล</th>
                            <th>บทบาท</th>
                            <th>วันที่สมัคร</th>
                            <th class="text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['user_id'] ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <form method="post" class="d-inline-flex">
                                        <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                        <select name="role" class="form-select form-select-sm" onchange="this.form.submit()" 
                                            <?= ($user['user_id'] == $_SESSION['user_id']) ? 'disabled' : '' ?>>
                                            <option value="member" <?= $user['role'] == 'member' ? 'selected' : '' ?>>Member</option>
                                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <noscript><button type="submit" name="update_role" class="btn btn-sm btn-outline-secondary ms-1">Update</button></noscript>
                                    </form>
                                </td>
                                <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                <td class="text-end">
                                    <a href="edit_user.php?id=<?= $user['user_id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil-square"></i> แก้ไข
                                    </a>
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <a href="users.php?delete=<?= $user['user_id'] ?>" class="btn btn-sm btn-danger delete-btn">
                                            <i class="bi bi-trash-fill"></i> ลบ
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // SweetAlert for delete confirmation
    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const href = this.getAttribute('href');

            Swal.fire({
                title: 'คุณแน่ใจหรือไม่?',
                text: "คุณต้องการลบข้อมูลนี้ใช่ไหม การกระทำนี้ไม่สามารถย้อนกลับได้!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            })
        });
    });
</script>
</body>
</html>