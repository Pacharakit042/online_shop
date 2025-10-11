<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit_mode = $product_id > 0;
$product = [];
$page_title = $is_edit_mode ? "แก้ไขสินค้า" : "เพิ่มสินค้าใหม่";
$button_text = $is_edit_mode ? "บันทึกการแก้ไข" : "เพิ่มสินค้า";

if ($is_edit_mode) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) {
        $_SESSION['error'] = "ไม่พบสินค้านี้";
        header("Location: products.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $category_id = (int)$_POST['category_id'];
    $oldImage = $_POST['old_image'] ?? null;
    $newImageName = $oldImage;

    // Image handling logic
    if (!empty($_FILES['product_image']['name'])) {
        $file = $_FILES['product_image'];
        $allowed = ['image/jpeg', 'image/png'];
        if (in_array($file['type'], $allowed) && $file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $newImageName = 'product_' . time() . '.' . $ext;
            $uploadPath = realpath(__DIR__ . '/../product_images') . DIRECTORY_SEPARATOR . $newImageName;
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                // If upload is successful and there was an old image, delete it
                if ($oldImage) {
                    $oldImagePath = realpath(__DIR__ . '/../product_images') . DIRECTORY_SEPARATOR . $oldImage;
                    if (file_exists($oldImagePath)) {
                        @unlink($oldImagePath);
                    }
                }
            } else {
                $newImageName = $oldImage; // Revert to old image if move fails
            }
        }
    }

    if ($is_edit_mode) {
        // UPDATE logic
        $sql = "UPDATE products SET product_name = ?, description = ?, price = ?, stock = ?, category_id = ?, image = ? WHERE product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $description, $price, $stock, $category_id, $newImageName, $product_id]);
        $_SESSION['success'] = "แก้ไขสินค้าสำเร็จ";
    } else {
        // INSERT logic
        $sql = "INSERT INTO products (product_name, description, price, stock, category_id, image) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $description, $price, $stock, $category_id, $newImageName]);
        $_SESSION['success'] = "เพิ่มสินค้าใหม่สำเร็จ";
    }
    header("Location: products.php");
    exit;
}

$categories = $conn->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { display: flex; min-height: 100vh; background-color: #f8f9fa; }
        .sidebar { width: 250px; background: #212529; color: white; flex-shrink: 0; }
        .sidebar .nav-link { color: #adb5bd; }
        .sidebar .nav-link.active { color: #fff; background-color: #495057; }
        .sidebar .nav-link:hover { color: #fff; background-color: #343a40; }
        .content { flex-grow: 1; padding: 2rem; }
        .image-preview { max-width: 200px; height: auto; border-radius: 0.25rem; }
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
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="products.php">สินค้า</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $page_title ?></li>
        </ol>
    </nav>
    <h1 class="h3 mb-4"><?= $page_title ?></h1>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?= $product_id ?>">
                <input type="hidden" name="old_image" value="<?= htmlspecialchars($product['image'] ?? '') ?>">

                <div class="row g-3">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="product_name" class="form-label">ชื่อสินค้า</label>
                            <input type="text" id="product_name" name="product_name" class="form-control" value="<?= htmlspecialchars($product['product_name'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">รายละเอียดสินค้า</label>
                            <textarea id="description" name="description" class="form-control" rows="5"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">ราคา</label>
                                <div class="input-group">
                                    <input type="number" id="price" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($product['price'] ?? '0.00') ?>" required>
                                    <span class="input-group-text">บาท</span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="stock" class="form-label">จำนวนในคลัง</label>
                                <input type="number" id="stock" name="stock" class="form-control" value="<?= htmlspecialchars($product['stock'] ?? '0') ?>" required>
                            </div>
                        </div>
                         <div class="mb-3">
                            <label for="category_id" class="form-label">หมวดหมู่</label>
                            <select id="category_id" name="category_id" class="form-select" required>
                                <option value="">--- เลือกหมวดหมู่ ---</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" <?= (($product['category_id'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">รูปสินค้า</h6>
                                <?php if ($is_edit_mode && !empty($product['image'])): ?>
                                    <img src="../product_images/<?= htmlspecialchars($product['image']) ?>" alt="Image Preview" class="img-fluid rounded image-preview mb-2">
                                    <p class="form-text">รูปปัจจุบัน</p>
                                <?php else: ?>
                                     <div class="text-center text-muted p-3 border rounded mb-2">
                                        <i class="bi bi-image fs-2"></i>
                                        <p>ไม่มีรูปภาพ</p>
                                    </div>
                                <?php endif; ?>
                                <label for="product_image" class="form-label"><?= $is_edit_mode ? 'อัปโหลดรูปใหม่' : 'อัปโหลดรูป' ?></label>
                                <input type="file" name="product_image" id="product_image" class="form-control">
                                <small class="form-text text-muted">ไฟล์ .jpg, .png เท่านั้น</small>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end">
                    <a href="products.php" class="btn btn-secondary me-2">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save-fill"></i> <?= $button_text ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>