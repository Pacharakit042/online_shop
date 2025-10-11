<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';
require '../functions.php';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    if (isset($_POST['update_status'])) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$_POST['status'], $order_id]);
    }
    if (isset($_POST['update_shipping_status'])) {
        $shipping_id = $_POST['shipping_id'];
        $stmt = $conn->prepare("UPDATE shipping SET shipping_status = ? WHERE shipping_id = ?");
        $stmt->execute([$_POST['shipping_status'], $shipping_id]);
    }
    header("Location: orders.php");
    exit;
}

// Fetch all orders
$stmt = $conn->query("
    SELECT o.*, u.username
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.order_date DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to get status badge class
function getStatusBadgeClass($status) {
    switch (strtolower($status)) {
        case 'pending': return 'bg-warning text-dark';
        case 'processing': return 'bg-info text-dark';
        case 'shipped': return 'bg-primary';
        case 'delivered': case 'completed': return 'bg-success';
        case 'cancelled': return 'bg-danger';
        default: return 'bg-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการคำสั่งซื้อ</title>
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
        <li><a href="orders.php" class="nav-link active" aria-current="page"><i class="bi bi-receipt-cutoff me-2"></i>คำสั่งซื้อ</a></li>
        <li><a href="products.php" class="nav-link"><i class="bi bi-box-seam me-2"></i>สินค้า</a></li>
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
        <h1 class="h3">จัดการคำสั่งซื้อ</h1>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>ลูกค้า</th>
                            <th>วันที่</th>
                            <th>ยอดรวม</th>
                            <th>สถานะ</th>
                            <th>สถานะจัดส่ง</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php $shipping = getShippingInfo($conn, $order['order_id']); ?>
                            <tr>
                                <td><?= $order['order_id'] ?></td>
                                <td><?= htmlspecialchars($order['username']) ?></td>
                                <td><?= date("d/m/Y", strtotime($order['order_date'])) ?></td>
                                <td><?= number_format($order['total_amount'], 2) ?></td>
                                <td><span class="badge <?= getStatusBadgeClass($order['status']) ?>"><?= htmlspecialchars(ucfirst($order['status'])) ?></span></td>
                                <td><span class="badge <?= getStatusBadgeClass($shipping['shipping_status'] ?? 'N/A') ?>"><?= htmlspecialchars(ucfirst($shipping['shipping_status'] ?? 'N/A')) ?></span></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#orderModal<?= $order['order_id'] ?>">
                                        <i class="bi bi-eye"></i> ดูรายละเอียด
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modals for each order -->
<?php foreach ($orders as $order): ?>
    <?php $shipping = getShippingInfo($conn, $order['order_id']); ?>
    <div class="modal fade" id="orderModal<?= $order['order_id'] ?>" tabindex="-1" aria-labelledby="orderModalLabel<?= $order['order_id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderModalLabel<?= $order['order_id'] ?>">รายละเอียดคำสั่งซื้อ #<?= $order['order_id'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Order Details -->
                    <h6><i class="bi bi-person-circle"></i> ข้อมูลลูกค้า</h6>
                    <p><strong>ชื่อผู้ใช้:</strong> <?= htmlspecialchars($order['username']) ?></p>
                    
                    <hr>
                    
                    <h6><i class="bi bi-box-seam"></i> รายการสินค้า</h6>
                    <ul class="list-group mb-3">
                        <?php foreach (getOrderItems($conn, $order['order_id']) as $item): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <div><?= htmlspecialchars($item['product_name']) ?></div>
                                <div>x <?= $item['quantity'] ?></div>
                                <div><?= number_format($item['price'], 2) ?></div>
                                <div class="fw-bold"><?= number_format($item['price'] * $item['quantity'], 2) ?> บ.</div>
                            </li>
                        <?php endforeach; ?>
                        <li class="list-group-item d-flex justify-content-between bg-light">
                            <div class="fw-bold">ยอดรวม</div>
                            <div class="fw-bold"><?= number_format($order['total_amount'], 2) ?> บ.</div>
                        </li>
                    </ul>

                    <hr>

                    <h6><i class="bi bi-truck"></i> ข้อมูลการจัดส่ง</h6>
                    <?php if ($shipping): ?>
                        <p><strong>ที่อยู่:</strong> <?= htmlspecialchars($shipping['address']) ?>, <?= htmlspecialchars($shipping['city']) ?> <?= $shipping['postal_code'] ?></p>
                        <p><strong>โทร:</strong> <?= htmlspecialchars($shipping['phone']) ?></p>
                    <?php else: ?>
                        <p class="text-muted">ไม่พบข้อมูลการจัดส่ง</p>
                    <?php endif; ?>

                    <hr>

                    <!-- Update Forms -->
                    <div class="row">
                        <div class="col-md-6">
                            <h6>อัปเดตสถานะคำสั่งซื้อ</h6>
                            <form method="post">
                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                <div class="input-group">
                                    <select name="status" class="form-select">
                                        <?php $statuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled']; ?>
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= $status ?>" <?= ($order['status'] === $status) ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-outline-primary">อัปเดต</button>
                                </div>
                            </form>
                        </div>
                        <?php if ($shipping): ?>
                        <div class="col-md-6">
                            <h6>อัปเดตสถานะการจัดส่ง</h6>
                            <form method="post">
                                <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                <input type="hidden" name="shipping_id" value="<?= $shipping['shipping_id'] ?>">
                                <div class="input-group">
                                    <select name="shipping_status" class="form-select">
                                        <?php $s_statuses = ['not_shipped', 'shipped', 'delivered']; ?>
                                        <?php foreach ($s_statuses as $s): ?>
                                            <option value="<?= $s ?>" <?= ($shipping['shipping_status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_shipping_status" class="btn btn-outline-success">อัปเดต</button>
                                </div>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>