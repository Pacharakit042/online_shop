<?php
require '../session_timeout.php';
require_once '../config.php';
require_once 'auth_admin.php';

// Fetch counts for the dashboard
$user_count = $conn->query("SELECT count(*) FROM users")->fetchColumn();
$product_count = $conn->query("SELECT count(*) FROM products")->fetchColumn();
$order_count = $conn->query("SELECT count(*) FROM orders")->fetchColumn();
$pending_order_count = $conn->query("SELECT count(*) FROM orders WHERE status = 'pending'")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แผงควบคุมผู้ดูแลระบบ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        .sidebar {
            width: 250px;
            background: #212529;
            color: white;
            flex-shrink: 0;
        }
        .sidebar .nav-link {
            color: #adb5bd;
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: #495057;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: #343a40;
        }
        .content {
            flex-grow: 1;
            padding: 2rem;
        }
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
        <li class="nav-item">
            <a href="index.php" class="nav-link active" aria-current="page">
                <i class="bi bi-house-door me-2"></i>
                Dashboard
            </a>
        </li>
        <li>
            <a href="orders.php" class="nav-link">
                <i class="bi bi-receipt-cutoff me-2"></i>
                คำสั่งซื้อ
            </a>
        </li>
        <li>
            <a href="products.php" class="nav-link">
                <i class="bi bi-box-seam me-2"></i>
                สินค้า
            </a>
        </li>
        <li>
            <a href="category.php" class="nav-link">
                <i class="bi bi-tags me-2"></i>
                หมวดหมู่
            </a>
        </li>
        <li>
            <a href="users.php" class="nav-link">
                <i class="bi bi-people me-2"></i>
                สมาชิก
            </a>
        </li>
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
    <h1 class="h3 mb-4">Dashboard</h1>
    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <div class="card text-bg-primary shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">สมาชิกทั้งหมด</h5>
                            <p class="fs-2 fw-bold mb-0"><?= $user_count ?></p>
                        </div>
                        <i class="bi bi-people-fill fs-1 text-white-50"></i>
                    </div>
                </div>
                 <div class="card-footer d-flex align-items-center justify-content-between">
                    <a href="users.php" class="small text-white stretched-link">ดูรายละเอียด</a>
                    <div class="small text-white"><i class="bi bi-chevron-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card text-bg-success shadow-sm h-100">
                <div class="card-body">
                     <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">สินค้าทั้งหมด</h5>
                            <p class="fs-2 fw-bold mb-0"><?= $product_count ?></p>
                        </div>
                        <i class="bi bi-box-seam-fill fs-1 text-white-50"></i>
                    </div>
                </div>
                 <div class="card-footer d-flex align-items-center justify-content-between">
                    <a href="products.php" class="small text-white stretched-link">ดูรายละเอียด</a>
                    <div class="small text-white"><i class="bi bi-chevron-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card text-bg-info shadow-sm h-100">
                <div class="card-body">
                     <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">คำสั่งซื้อทั้งหมด</h5>
                            <p class="fs-2 fw-bold mb-0"><?= $order_count ?></p>
                        </div>
                        <i class="bi bi-receipt-cutoff fs-1 text-white-50"></i>
                    </div>
                </div>
                 <div class="card-footer d-flex align-items-center justify-content-between">
                    <a href="orders.php" class="small text-white stretched-link">ดูรายละเอียด</a>
                    <div class="small text-white"><i class="bi bi-chevron-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card text-bg-warning shadow-sm h-100">
                <div class="card-body">
                     <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">รอการจัดส่ง</h5>
                            <p class="fs-2 fw-bold mb-0"><?= $pending_order_count ?></p>
                        </div>
                        <i class="bi bi-hourglass-split fs-1 text-white-50"></i>
                    </div>
                </div>
                 <div class="card-footer d-flex align-items-center justify-content-between">
                    <a href="orders.php" class="small text-white stretched-link">ดูรายละเอียด</a>
                    <div class="small text-white"><i class="bi bi-chevron-right"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- You can add more dashboard widgets here, like recent orders or new users -->

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>