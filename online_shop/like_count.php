<?php
require 'session_timeout.php';
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'You must be logged in to like a product.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$productId = $data['product_id'] ?? null;
$userId = $_SESSION['user_id'];

if (!$productId || !filter_var($productId, FILTER_VALIDATE_INT)) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Invalid Product ID.']);
    exit;
}

try {
    $conn->beginTransaction();

    // Check if the user has already liked this product
    $stmt = $conn->prepare("SELECT user_like_id FROM user_likes WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $isLiked = $stmt->fetch();

    if ($isLiked) {
        // --- UNLIKE LOGIC ---
        $stmt = $conn->prepare("DELETE FROM user_likes WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);

        $stmt = $conn->prepare("UPDATE products SET like_count = GREATEST(0, like_count - 1) WHERE product_id = ?");
        $stmt->execute([$productId]);
        
        $likedState = false;

    } else {
        // --- LIKE LOGIC ---
        $stmt = $conn->prepare("INSERT INTO user_likes (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);

        $stmt = $conn->prepare("UPDATE products SET like_count = like_count + 1 WHERE product_id = ?");
        $stmt->execute([$productId]);

        $likedState = true;
    }

    // Fetch the new like count to return it
    $stmt = $conn->prepare("SELECT like_count FROM products WHERE product_id = ?");
    $stmt->execute([$productId]);
    $newLikeCount = $stmt->fetchColumn();

    $conn->commit();

    echo json_encode(['success' => true, 'liked' => $likedState, 'newLikeCount' => $newLikeCount]);

} catch (PDOException $e) {
    $conn->rollBack();
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>