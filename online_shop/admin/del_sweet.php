<?php
require '../session_timeout.php';
require '../config.php';
require 'auth_admin.php';

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "ไม่ได้ระบุ ID สินค้า";
    header("Location: products.php");
    exit;
}

$product_id = (int)$_GET['id'];

// 1. Get the image file name before deleting from DB
$stmt = $conn->prepare("SELECT image FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$imageName = $stmt->fetchColumn();

// 2. Delete the product from the database
$stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
$deleted = $stmt->execute([$product_id]);

if ($deleted) {
    $_SESSION['success'] = "ลบสินค้าเรียบร้อยแล้ว";

    // 3. If DB deletion was successful, delete the image file
    if ($imageName) {
        $filePath = realpath(__DIR__ . '/../product_images/' . $imageName);
        if ($filePath && is_file($filePath)) {
            @unlink($filePath);
        }
    }
} else {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการลบสินค้า";
}

header("Location: products.php");
exit;
?>