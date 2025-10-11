<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';

$edit_mode = false;
$category_to_edit = ['category_id' => '', 'category_name' => ''];

// Handle Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name']);
    $category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

    if (empty($category_name)) {
        $_SESSION['error'] = "กรุณากรอกชื่อหมวดหมู่";
    } else {
        if ($category_id > 0) { // Update
            $stmt = $conn->prepare("UPDATE categories SET category_name = ? WHERE category_id = ?");
            $stmt->execute([$category_name, $category_id]);
            $_SESSION['success'] = "แก้ไขชื่อหมวดหมู่สำเร็จ";
        } else { // Add
            $stmt = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
            $stmt->execute([$category_name]);
            $_SESSION['success'] = "เพิ่มหมวดหมู่สำเร็จ";
        }
    }
    header("Location: category.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $category_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $stmt->execute([$category_id]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "ไม่สามารถลบได้ เนื่องจากยังมีสินค้าในหมวดหมู่นี้";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $_SESSION['success'] = "ลบหมวดหมู่เรียบร้อยแล้ว";
    }
    header("Location: category.php");
    exit;
}

// Handle Edit Mode Population
if (isset($_GET['edit'])) {
    $edit_mode = true;
    $category_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->execute([$category_id]);
    $category_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

$categories = $conn->query("SELECT c.*, COUNT(p.product_id) as product_count FROM categories c LEFT JOIN products p ON c.category_id = p.category_id GROUP BY c.category_id ORDER BY c.category_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการหมวดหมู่</title>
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
        <li><a href="category.php" class="nav-link active" aria-current="page"><i class="bi bi-tags me-2"></i>หมวดหมู่</a></li>
        <li><a href="users.php" class="nav-link"><i class="bi bi-people me-2"></i>สมาชิก</a></li>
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
    <h1 class="h3 mb-4">จัดการหมวดหมู่</h1>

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

    <div class="row">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0"><?= $edit_mode ? '<i class="bi bi-pencil-square"></i> แก้ไขหมวดหมู่' : '<i class="bi bi-plus-circle-fill"></i> เพิ่มหมวดหมู่ใหม่' ?></h5>
                </div>
                <div class="card-body">
                    <form method="post" action="category.php">
                        <?php if ($edit_mode): ?>
                            <input type="hidden" name="category_id" value="<?= $category_to_edit['category_id'] ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="category_name" class="form-label">ชื่อหมวดหมู่</label>
                            <input type="text" name="category_name" id="category_name" class="form-control" 
                                   value="<?= htmlspecialchars($category_to_edit['category_name']) ?>" required>
                        </div>
                        <div class="d-flex justify-content-end">
                            <?php if ($edit_mode): ?>
                                <a href="category.php" class="btn btn-secondary me-2">ยกเลิกการแก้ไข</a>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary">
                                <?= $edit_mode ? 'บันทึกการแก้ไข' : 'เพิ่มหมวดหมู่' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm">
                 <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-list-ul"></i> รายการหมวดหมู่</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>ชื่อหมวดหมู่</th>
                                    <th class="text-center">จำนวนสินค้า</th>
                                    <th class="text-end">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td><?= $cat['category_id'] ?></td>
                                        <td><?= htmlspecialchars($cat['category_name']) ?></td>
                                        <td class="text-center"><?= $cat['product_count'] ?></td>
                                        <td class="text-end">
                                            <a href="category.php?edit=<?= $cat['category_id'] ?>" class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil-fill"></i> แก้ไข
                                            </a>
                                            <a href="category.php?delete=<?= $cat['category_id'] ?>" class="btn btn-sm btn-danger delete-btn">
                                                <i class="bi bi-trash-fill"></i> ลบ
                                            </a>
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