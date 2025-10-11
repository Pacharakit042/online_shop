<?php
require 'session_timeout.php';
require_once 'config.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_id = $_GET['id'];
$stmt = $conn->prepare("SELECT p.*, c.category_name
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
WHERE p.product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    // Optional: Handle product not found
    header("Location: index.php");
    exit;
}


$isLoggedIn = isset($_SESSION['user_id']);

// Prepare image URL
$img = !empty($product['image'])
    ? 'product_images/' . rawurlencode($product['image'])
    : 'product_images/No_Image_Available.jpg';

?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดสินค้า - <?= htmlspecialchars($product['product_name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .product-image-detail {
            max-width: 100%;
            height: auto;
            border-radius: .5rem;
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">
    <!-- Navbar from index.php -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shop"></i>
                <strong>Gaming Shop</strong>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if ($isLoggedIn): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="cart.php">
                                <i class="bi bi-cart-fill"></i> ตะกร้า
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($_SESSION['username']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item" href="profile.php">ข้อมูลส่วนตัว</a></li>
                                <li><a class="dropdown-item" href="orders.php">ประวัติการสั่งซื้อ</a></li>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li><a class="dropdown-item" href="admin/index.php">Admin Dashboard</a></li>
                                <?php endif; ?>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger" href="logout.php">ออกจากระบบ</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">เข้าสู่ระบบ</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm" href="register.php">สมัครสมาชิก</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container flex-grow-1" style="margin-top: 80px;">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-5 text-center">
                        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" class="product-image-detail shadow-sm">
                    </div>
                    <div class="col-md-7">
                        <nav aria-label="breadcrumb">
                          <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php">หน้าหลัก</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($product['product_name']) ?></li>
                          </ol>
                        </nav>
                        <h2 class="card-title"><?= htmlspecialchars($product['product_name']) ?></h2>
                        <h5 class="text-muted mb-3">หมวดหมู่: <?= htmlspecialchars($product['category_name']) ?></h5>
                        <p class="card-text fs-5"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                        <hr>
                        <p class="fs-4 fw-bold">ราคา: <span class="text-success"><?= number_format($product['price'], 2) ?></span> บาท</p>
                        <p><strong>คงเหลือในสต็อก:</strong> <?= htmlspecialchars($product['stock']) ?> ชิ้น</p>
                        
                        <?php if ((int)$product['stock'] > 0): ?>
                            <?php if ($isLoggedIn): ?>
                                <form action="cart.php" method="post" class="mt-3">
                                    <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                    <div class="row align-items-end">
                                        <div class="col-auto">
                                            <label for="quantity" class="form-label">จำนวน:</label>
                                            <input type="number" name="quantity" id="quantity" class="form-control" value="1" min="1" max="<?= $product['stock'] ?>" required style="width: 100px;">
                                        </div>
                                        <div class="col-auto">
                                            <button type="submit" class="btn btn-success btn-lg">
                                                <i class="bi bi-cart-plus-fill"></i> เพิ่มในตะกร้า
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-info mt-3">
                                    <a href="login.php">เข้าสู่ระบบ</a> เพื่อสั่งซื้อสินค้า
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="alert alert-danger mt-3">สินค้าหมด</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 mt-5 bg-light">
        <div class="container text-center">
            <small>Copyright &copy; 664230042 พชรกฤต หอมลำดวน 66/46</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>