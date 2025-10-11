<?php
require 'session_timeout.php';
require_once 'config.php';

$isLoggedIn = isset($_SESSION['user_id']);

// ดึงรำยกำรที่ผู้ใช้ถูกใจ (ถ้ำล็อกอินแล้ว)
$userLikes = [];
if ($isLoggedIn) {
    $stmt = $conn->prepare("SELECT product_id FROM user_likes WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userLikes = $stmt->fetchAll(PDO::FETCH_COLUMN);
}


$stmt = $conn->query("SELECT p.*, c.category_name
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
ORDER BY p.created_at DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าหลัก</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .product-card {
            border: 1;
            background: #fff;
        }

        .product-thumb {
            height: 180px;
            object-fit: cover;
            border-radius: .5rem;
        }

        .product-meta {
            font-size: .75rem;
            letter-spacing: .05em;
            color: #8a8f98;
            text-transform: uppercase;
        }

        .product-title {
            font-size: 1rem;
            margin: .25rem 0 .5rem;
            font-weight: 600;
            color: #222;
        }

        .price {
            font-weight: 700;
        }

        .rating i {
            color: #ffc107;
        }

        /* ดำวสที อง */
        .wishlist {
            color: #b9bfc6;
        }

        .wishlist:hover,
        .wishlist.liked {
            color: #ff5b5b;
        }


        .badge-top-left {
            position: absolute;
            top: .5rem;
            left: .5rem;
            z-index: 2;
            border-radius: .375rem;
        }
        body {
            background-color: #f8f9fa;
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">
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

    <main class="container flex-grow-1" style="margin-top: 80px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">รายการสินค้า</h2>
        </div>

        <!-- รายการสินค้าที่ต้องแสดง -->
        <!-- <div class="row">
        <?php foreach ($products as $product): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($product['product_name']) ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted"><?= htmlspecialchars($product['category_name']) ?>
                        </h6>
                        <p class="card-text"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                        <p><strong>ราคา:</strong> <?= number_format($product['price'], 2) ?> บาท</p>
                        <?php if ($isLoggedIn): ?>
                            <form action="cart.php" method="post" class="d-inline">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-sm btn-success">เพิ่มในตะกร้า</button>
                            </form>
                        <?php else: ?>
                            <small class="text-muted">เข้าสู่ระบบเพื่อสั่งซื้อ</small>
                        <?php endif; ?>
                        <a href="product_detail.php?id=<?= $product['product_id'] ?>"
                            class="btn btn-sm btn-outline-primary ms-1">ดูรายละเอียด</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div> -->

        <!-- ===== ส่วนแสดงสินค้า ===== -->
        <div class="row g-4"> <!-- EDIT C -->
            <?php foreach ($products as $p): ?>
                <!-- TODO==== เตรียมรูป / ตกแต่ง badge / ดำวรีวิว ==== -->
                <?php
                // เตรียมรูป
                $img = !empty($p['image'])
                    ? 'product_images/' . rawurlencode($p['image'])
                    : 'product_images/No_Image_Available.jpg';
                // ตกแต่ง badge: NEW ภำยใน 7 วัน / HOT ถ้าสต็อกน้อยกว่ำ 5
                $isNew = isset($p['created_at']) && (time() - strtotime($p['created_at']) <= 7 * 24 * 3600);
                $isHot = (int) $p['stock'] > 0 && (int) $p['stock'] < 5;
                // ดาวรีวิว (ถ้าไม่มีใน DB จะโชว์ 4.5 จำลอง; ถ้ามี $p['rating'] ให้แทน)
                $rating = isset($p['rating']) ? (float) $p['rating'] : 4.5;
                $full = floor($rating); // จำนวนดาวเต็ม (เต็ม 1 ดวง) , floor ปัดลง
                $half = ($rating - $full) >= 0.5 ? 1 : 0; // มีดาวครึ่งดวงหรือไม่
                ?>
                <div class="col-12 col-sm-6 col-lg-3"> <!-- EDIT C -->
                    <div class="card product-card h-100 position-relative"> <!-- EDIT C -->
                        <!-- TODO====check $isNew / $isHot ==== -->
                        <?php if ($isNew): ?>
                            <span class="badge bg-success badge-top-left">NEW</span>
                        <?php elseif ($isHot): ?>
                            <span class="badge bg-danger badge-top-left">HOT</span>
                        <?php endif; ?>
                        <!-- TODO====show Product images ==== -->
                        <a href="product_detail.php?id=<?= (int) $p['product_id'] ?>" class="p-3 d-block">
                            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p['product_name']) ?>"
                                class="img-fluid w-100 product-thumb">
                        </a>
                        <div class="px-3 pb-3 d-flex flex-column"> <!-- EDIT C -->
                            <!-- TODO====div for category, heart ==== -->
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="product-meta">
                                    <?= htmlspecialchars($p['category_name'] ?? 'Category') ?>
                                </div>
                                <?php
                                $isLiked = in_array($p['product_id'], $userLikes);
                                ?>
                                <button class="btn btn-link p-0 wishlist <?= $isLiked ? 'liked' : '' ?>" title="Like this product" type="button" data-product-id="<?= (int) $p['product_id'] ?>">
                                    <i class="bi <?= $isLiked ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                </button>
                            </div>
                            <!-- TODO====link, div for product name ==== -->
                            <a class="text-decoration-none" href="product_detail.php?id=<?= (int) $p['product_id'] ?>">
                                <div class="product-title">
                                    <?= htmlspecialchars($p['product_name']) ?>
                                </div>
                            </a>
                            <!-- TODO====div for rating ==== -->
                            <!-- ดาวรีวิว -->
                            <div class="rating mb-2">
                                <?php for ($i = 0; $i < $full; $i++): ?><i class="bi bi-star-fill"></i><?php endfor; ?>
                                <?php if ($half): ?><i class="bi bi-star-half"></i><?php endif; ?>
                                <?php for ($i = 0; $i < 5 - $full - $half; $i++): ?><i class="bi bi-star"></i><?php endfor; ?>
                            </div>
                            <!-- TODO====div for price ==== -->
                            <div class="price mb-3">
                                <?= number_format((float) $p['price'], 2) ?> บำท
                            </div>
                            <!-- TODO====div for button check login ==== -->
                            <div class="mt-auto d-flex gap-2">
                                <?php if ($isLoggedIn): ?>
                                    <form action="cart.php" method="post" class="d-inline-flex gap-2">
                                        <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-sm btn-success">เพิ่มในตะกร้า</button>
                                    </form>
                                <?php else: ?>
                                    <small class="text-muted">เข้าสู่ระบบเพื่อสั่งซื้อ</small>
                                <?php endif; ?>
                                <a href="product_detail.php?id=<?= (int) $p['product_id'] ?>"
                                    class="btn btn-sm btn-outline-primary ms-auto">ดูรายละเอียด</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </main>

    <footer class="py-4 mt-5 bg-light">
        <div class="container text-center">
            <small>Copyright &copy; 664230042 พชรกฤต หอมลำดวน 66/46</small>
        </div>
    </footer>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const likeButtons = document.querySelectorAll('.wishlist');
        const isLoggedIn = <?= json_encode($isLoggedIn) ?>;

        likeButtons.forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault(); // ป้องกันพฤติกรรมเริ่มต้นของปุ่ม

                if (!isLoggedIn) {
                    window.location.href = 'login.php';
                    return;
                }

                const productId = this.dataset.productId;
                const icon = this.querySelector('i');

                // ป้องกันการคลิกซ้ำซ้อนขณะที่กำลังรอการตอบกลับจากเซิร์ฟเวอร์
                if (this.classList.contains('processing')) {
                    return;
                }
                this.classList.add('processing');

                fetch('like_count.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId }),
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // สลับสถานะ liked
                        if (data.liked) {
                            icon.classList.remove('bi-heart');
                            icon.classList.add('bi-heart-fill');
                            this.classList.add('liked');
                        } else {
                            icon.classList.remove('bi-heart-fill');
                            icon.classList.add('bi-heart');
                            this.classList.remove('liked');
                        }
                    } else {
                        // จัดการข้อผิดพลาดจากที่เซิร์ฟเวอร์ส่งมา (เช่น 'Invalid Product ID.')
                        console.error('Failed to update like status:', data.message);
                        alert(data.message || 'An error occurred.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating like status.');
                })
                .finally(() => {
                    // อนุญาตให้คลิกได้อีกครั้ง
                    this.classList.remove('processing');
                });
            });
        });
    });
    </script>
</body>

</html>