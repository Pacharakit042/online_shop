<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';

// Fetch all products with category names
$stmt = $conn->query("
    SELECT p.*, c.category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    ORDER BY p.created_at DESC
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสินค้า</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { display: flex; min-height: 100vh; background-color: #f8f9fa; }
        .sidebar { width: 250px; background: #212529; color: white; flex-shrink: 0; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active { color: #fff; background-color: #495057; }
        .sidebar .nav-link:hover { color: #fff; background-color: #343a40; }
        .content { flex-grow: 1; padding: 2rem; }
        .product-thumbnail { width: 50px; height: 50px; object-fit: cover; border-radius: 0.25rem; }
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
        <li><a href="products.php" class="nav-link active" aria-current="page"><i class="bi bi-box-seam me-2"></i>สินค้า</a></li>
        <li><a href="category.php" class="nav-link"><i class="bi bi-tags me-2"></i>หมวดหมู่</a></li>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">จัดการสินค้า</h1>
        <a href="edit_product.php" class="btn btn-primary">
            <i class="bi bi-plus-circle-fill"></i> เพิ่มสินค้าใหม่
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>รูป</th>
                            <th>ชื่อสินค้า</th>
                            <th>หมวดหมู่</th>
                            <th class="text-end">ราคา</th>
                            <th class="text-center">สต็อก</th>
                            <th class="text-center">ถูกใจ</th>
                            <th>วันที่สร้าง</th>
                            <th class="text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">ยังไม่มีสินค้า</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td>
                                        <img src="../product_images/<?= htmlspecialchars($p['image'] ?? 'No_Image_Available.jpg') ?>" 
                                             alt="<?= htmlspecialchars($p['product_name']) ?>" class="product-thumbnail">
                                    </td>
                                    <td><?= htmlspecialchars($p['product_name']) ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($p['category_name']) ?></span></td>
                                    <td class="text-end"><?= number_format($p['price'], 2) ?></td>
                                    <td class="text-center"><?= $p['stock'] ?></td>
                                    <td class="text-center"><?= htmlspecialchars($p['like_count']) ?></td>
                                    <td><?= date("d/m/Y", strtotime($p['created_at'])) ?></td>
                                    <td class="text-end">
                                        <a href="edit_product.php?id=<?= $p['product_id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil-square"></i> แก้ไข
                                        </a>
                                        <a href="del_sweet.php?id=<?= $p['product_id'] ?>" class="btn btn-sm btn-danger delete-btn">
                                            <i class="bi bi-trash-fill"></i> ลบ
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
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