<?php
require 'session_timeout.php';
require 'functions.php'; // Contains getOrderItems and getShippingInfo
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Fetch user's orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user data for the sidebar
$stmtUser = $conn->prepare("SELECT username, role FROM users WHERE user_id = ?");
$stmtUser->execute([$user_id]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

$isLoggedIn = true;

// Function to get status badge class
function getStatusBadgeClass($status) {
    switch (strtolower($status)) {
        case 'pending':
            return 'bg-warning text-dark';
        case 'processing':
            return 'bg-info text-dark';
        case 'shipped':
            return 'bg-primary';
        case 'delivered':
            return 'bg-success';
        case 'cancelled':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการสั่งซื้อ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .accordion-button:not(.collapsed) {
            background-color: #e7f1ff;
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
                            <a class="nav-link dropdown-toggle active" href="#" id="navbarDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($_SESSION['username']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item" href="profile.php">ข้อมูลส่วนตัว</a></li>
                                <li><a class="dropdown-item active" href="orders.php">ประวัติการสั่งซื้อ</a></li>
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
        <h2 class="mb-4">จัดการบัญชี</h2>
        <div class="row">
            <!-- Left Sidebar -->
            <div class="col-md-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-body text-center">
                        <i class="bi bi-person-circle" style="font-size: 4rem;"></i>
                        <h5 class="card-title mt-2"><?= htmlspecialchars($user['username']) ?></h5>
                        <p class="card-text text-muted"><?= htmlspecialchars(ucfirst($user['role'])) ?></p>
                    </div>
                    <div class="list-group list-group-flush">
                        <a href="profile.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-person-fill me-2"></i>ข้อมูลส่วนตัว
                        </a>
                        <a href="orders.php" class="list-group-item list-group-item-action active" aria-current="true">
                            <i class="bi bi-box-seam-fill me-2"></i>ประวัติการสั่งซื้อ
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Content -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h4>ประวัติการสั่งซื้อ</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success">ทำรายการสั่งซื้อเรียบร้อยแล้ว!</div>
                        <?php endif; ?>

                        <?php if (count($orders) === 0): ?>
                            <div class="text-center p-4">
                                <p>คุณยังไม่เคยสั่งซื้อสินค้า</p>
                                <a href="index.php" class="btn btn-primary">เริ่มเลือกซื้อสินค้า</a>
                            </div>
                        <?php else: ?>
                            <div class="accordion" id="ordersAccordion">
                                <?php foreach ($orders as $index => $order): ?>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="heading<?= $order['order_id'] ?>">
                                            <button class="accordion-button <?= $index > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $order['order_id'] ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>" aria-controls="collapse<?= $order['order_id'] ?>">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <span class="fw-bold">คำสั่งซื้อ #<?= $order['order_id'] ?></span>
                                                    <span><?= date("d/m/Y", strtotime($order['order_date'])) ?></span>
                                                    <span class="badge <?= getStatusBadgeClass($order['status']) ?>"><?= htmlspecialchars(ucfirst($order['status'])) ?></span>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="collapse<?= $order['order_id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" aria-labelledby="heading<?= $order['order_id'] ?>" data-bs-parent="#ordersAccordion">
                                            <div class="accordion-body">
                                                <h6>รายการสินค้า</h6>
                                                <ul class="list-group mb-3">
                                                    <?php foreach (getOrderItems($conn, $order['order_id']) as $item): ?>
                                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                                            <?= htmlspecialchars($item['product_name']) ?> (x<?= $item['quantity'] ?>)
                                                            <span><?= number_format($item['price'] * $item['quantity'], 2) ?> บ.</span>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                                <p class="text-end fw-bold">ยอดรวม: <?= number_format($order['total_amount'], 2) ?> บาท</p>
                                                <hr>
                                                <h6>ข้อมูลการจัดส่ง</h6>
                                                <?php $shipping = getShippingInfo($conn, $order['order_id']); ?>
                                                <?php if ($shipping): ?>
                                                    <p class="mb-1"><strong>ที่อยู่:</strong> <?= htmlspecialchars($shipping['address']) ?>, <?= htmlspecialchars($shipping['city']) ?> <?= $shipping['postal_code'] ?></p>
                                                    <p class="mb-1"><strong>โทร:</strong> <?= htmlspecialchars($shipping['phone']) ?></p>
                                                    <p class="mb-1"><strong>สถานะ:</strong> <?= htmlspecialchars(ucfirst($shipping['shipping_status'] ?? 'N/A')) ?></p>
                                                <?php else: ?>
                                                    <p>ไม่พบข้อมูลการจัดส่ง</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-4 mt-5 bg-light">
        <div class="container text-center">
            <small>Copyright &copy; 2024 Online Shop</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>