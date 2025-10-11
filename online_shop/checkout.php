<?php
require 'session_timeout.php';
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$errors = [];

// Get cart items
$stmt = $conn->prepare("SELECT c.cart_id, c.quantity, c.product_id, p.product_name, p.price, p.stock
FROM cart c
JOIN products p ON c.product_id = p.product_id
WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If cart is empty, redirect to index
if (count($items) === 0) {
    header("Location: index.php");
    exit;
}

// Calculate total
$total = 0;
foreach ($items as $item) {
    $total += $item['quantity'] * $item['price'];
}

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (empty($address) || empty($city) || empty($postal_code) || empty($phone)) {
        $errors[] = "กรุณากรอกข้อมูลที่อยู่การจัดส่งให้ครบถ้วน";
    }

    if (empty($errors)) {
        $conn->beginTransaction();
        try {
            // Check stock levels before proceeding
            foreach ($items as $item) {
                if ($item['quantity'] > $item['stock']) {
                    throw new Exception("สินค้า '" . htmlspecialchars($item['product_name']) . "' มีไม่เพียงพอในสต็อก");
                }
            }

            // 1. Create order
            $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$user_id, $total]);
            $order_id = $conn->lastInsertId();

            // 2. Insert order items and update stock
            $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmtStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_id = ?");
            
            foreach ($items as $item) {
                $stmtItem->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                $stmtStock->execute([$item['quantity'], $item['product_id']]);
            }

            // 3. Save shipping info
            $stmt = $conn->prepare("INSERT INTO shipping (order_id, address, city, postal_code, phone) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$order_id, $address, $city, $postal_code, $phone]);

            // 4. Clear cart
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);

            $conn->commit();
            header("Location: orders.php?success=1");
            exit;
        } catch (Exception $e) {
            $conn->rollBack();
            $errors[] = "เกิดข้อผิดพลาดในการสั่งซื้อ: " . $e->getMessage();
        }
    }
}

$isLoggedIn = true;
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ชำระเงิน</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">
    <!-- Navbar -->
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
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container flex-grow-1" style="margin-top: 80px;">
        <div class="text-center mb-4">
            <h2>ชำระเงิน</h2>
            <p class="lead">กรุณากรอกข้อมูลด้านล่างเพื่อทำการสั่งซื้อให้เสร็จสมบูรณ์</p>
        </div>

        <div class="row g-5">
            <!-- Order Summary -->
            <div class="col-md-5 col-lg-4 order-md-last">
                <h4 class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-primary">สรุปรายการสั่งซื้อ</span>
                    <span class="badge bg-primary rounded-pill"><?= count($items) ?></span>
                </h4>
                <ul class="list-group mb-3">
                    <?php foreach ($items as $item): ?>
                        <li class="list-group-item d-flex justify-content-between lh-sm">
                            <div>
                                <h6 class="my-0"><?= htmlspecialchars($item['product_name']) ?></h6>
                                <small class="text-muted">จำนวน: <?= $item['quantity'] ?></small>
                            </div>
                            <span class="text-muted"><?= number_format($item['quantity'] * $item['price'], 2) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>ค่าจัดส่ง</span>
                        <strong>ฟรี</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between bg-light">
                        <div class="text-success">
                            <h6 class="my-0">ยอดรวมทั้งหมด</h6>
                        </div>
                        <span class="text-success"><strong><?= number_format($total, 2) ?> บาท</strong></span>
                    </li>
                </ul>
                 <div class="d-grid">
                    <a href="cart.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil-square"></i> แก้ไขตะกร้าสินค้า
                    </a>
                </div>
            </div>

            <!-- Shipping Address Form -->
            <div class="col-md-7 col-lg-8">
                <h4 class="mb-3">ข้อมูลการจัดส่ง</h4>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?>
                            <p class="mb-0"><?= htmlspecialchars($e) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="address" class="form-label">ที่อยู่</label>
                            <textarea name="address" id="address" class="form-control" rows="3" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                            <div class="invalid-feedback">
                                กรุณากรอกที่อยู่สำหรับการจัดส่ง
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="city" class="form-label">เมือง/จังหวัด</label>
                            <input type="text" name="city" id="city" class="form-control" required value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                            <div class="invalid-feedback">
                                กรุณากรอกเมือง/จังหวัด
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="postal_code" class="form-label">รหัสไปรษณีย์</label>
                            <input type="text" name="postal_code" id="postal_code" class="form-control" required value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>">
                            <div class="invalid-feedback">
                                กรุณากรอกรหัสไปรษณีย์
                            </div>
                        </div>
                        
                        <div class="col-12">
                            <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
                            <input type="tel" name="phone" id="phone" class="form-control" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                             <div class="invalid-feedback">
                                กรุณากรอกเบอร์โทรศัพท์
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <button class="w-100 btn btn-primary btn-lg" type="submit">
                        <i class="bi bi-credit-card-fill"></i> ยืนยันการสั่งซื้อและชำระเงิน
                    </button>
                </form>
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
    <script>
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (() => {
      'use strict'

      // Fetch all the forms we want to apply custom Bootstrap validation styles to
      const forms = document.querySelectorAll('.needs-validation')

      // Loop over them and prevent submission
      Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
          if (!form.checkValidity()) {
            event.preventDefault()
            event.stopPropagation()
          }

          form.classList.add('was-validated')
        }, false)
      })
    })()
    </script>
</body>

</html>