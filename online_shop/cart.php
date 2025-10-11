<?php
require 'session_timeout.php';
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$errors = [];

// Add to cart logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    $quantity = max(1, intval($_POST['quantity'] ?? 1));
    
    // Check stock
    $stmt_stock = $conn->prepare("SELECT stock FROM products WHERE product_id = ?");
    $stmt_stock->execute([$product_id]);
    $product_stock = $stmt_stock->fetchColumn();

    // Check current quantity in cart
    $stmt_cart_qty = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt_cart_qty->execute([$user_id, $product_id]);
    $cart_qty = $stmt_cart_qty->fetchColumn() ?: 0;

    if (($cart_qty + $quantity) > $product_stock) {
        // Handle error: not enough stock
        $_SESSION['cart_error'] = "ไม่สามารถเพิ่มสินค้าได้เนื่องจากสต็อกไม่เพียงพอ";
    } else {
        $stmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($item) {
            $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE cart_id = ?");
            $stmt->execute([$quantity, $item['cart_id']]);
        } else {
            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $product_id, $quantity]);
        }
    }
    header("Location: cart.php");
    exit;
}

// Remove from cart
if (isset($_GET['remove'])) {
    $cart_id = $_GET['remove'];
    $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    header("Location: cart.php");
    exit;
}

// Get cart items
$stmt = $conn->prepare("SELECT c.cart_id, c.quantity, p.product_id, p.product_name, p.price, p.image
FROM cart c
JOIN products p ON c.product_id = p.product_id
WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total
$total = 0;
foreach ($items as $item) {
    $total += $item['price'] * $item['quantity'];
}

$isLoggedIn = true; // User must be logged in to see this page

?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตะกร้าสินค้า</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .cart-product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: .25rem;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
                            <a class="nav-link active" href="cart.php">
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
        <h2 class="mb-4">ตะกร้าสินค้าของคุณ</h2>

        <?php if (isset($_SESSION['cart_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['cart_error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['cart_error']); ?>
        <?php endif; ?>

        <?php if (count($items) === 0): ?>
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">ยังไม่มีสินค้าในตะกร้า</h5>
                    <p class="card-text">เลือกซื้อสินค้าที่คุณถูกใจได้เลย</p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-arrow-left"></i> กลับไปเลือกสินค้า
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <!-- Item List -->
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-header">
                            รายการสินค้า (<?= count($items) ?>)
                        </div>
                        <div class="card-body">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col" colspan="2">สินค้า</th>
                                        <th scope="col" class="text-center">จำนวน</th>
                                        <th scope="col" class="text-end">ราคา</th>
                                        <th scope="col" class="text-end">รวม</th>
                                        <th scope="col"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <?php
                                        $img_cart = !empty($item['image'])
                                            ? 'product_images/' . rawurlencode($item['image'])
                                            : 'product_images/No_Image_Available.jpg';
                                        ?>
                                        <tr>
                                            <td style="width: 100px;">
                                                <img src="<?= htmlspecialchars($img_cart) ?>" class="cart-product-img" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                            </td>
                                            <td>
                                                <a href="product_detail.php?id=<?= $item['product_id'] ?>" class="text-decoration-none text-dark fw-bold"><?= htmlspecialchars($item['product_name']) ?></a>
                                            </td>
                                            <td class="text-center"><?= $item['quantity'] ?></td>
                                            <td class="text-end"><?= number_format($item['price'], 2) ?></td>
                                            <td class="text-end fw-bold"><?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                            <td class="text-center">
                                                <a href="cart.php?remove=<?= $item['cart_id'] ?>" class="btn btn-sm btn-outline-danger delete-btn" title="ลบสินค้า">
                                                    <i class="bi bi-trash-fill"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                     <div class="mt-3">
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> กลับไปเลือกสินค้าต่อ
                        </a>
                    </div>
                </div>

                <!-- Summary -->
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-header">
                            สรุปยอดสั่งซื้อ
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>ราคาสินค้า</span>
                                <span><?= number_format($total, 2) ?> บาท</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>ค่าจัดส่ง</span>
                                <span>(คำนวณในขั้นตอนถัดไป)</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>ยอดรวมทั้งหมด</span>
                                <span><?= number_format($total, 2) ?> บาท</span>
                            </div>
                            <div class="d-grid mt-3">
                                <a href="checkout.php" class="btn btn-success btn-lg">
                                    ไปที่หน้าชำระเงิน <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="py-4 mt-5 bg-light">
        <div class="container text-center">
            <small>Copyright &copy; 664230042 พชรกฤต หอมลำดวน 66/46</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // SweetAlert for delete confirmation
    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const href = this.getAttribute('href');

            Swal.fire({
                title: 'คุณแน่ใจหรือไม่?',
                text: "คุณต้องการลบสินค้านี้ออกจากตะกร้าใช่ไหม?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ใช่, ลบออก!',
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