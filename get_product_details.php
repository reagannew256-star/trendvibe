<?php
require_once 'config/database.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Product ID required']);
    exit();
}

$conn = getConnection();
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $_GET['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Product not found']);
    exit();
}

$product = $result->fetch_assoc();

// Set appropriate image based on product if none exists
if (empty($product['image_url'])) {
    $images = [
        'denim' => 'https://images.unsplash.com/photo-1576995853123-5a10305d93c0',
        'sneakers' => 'https://images.unsplash.com/photo-1549298916-b41d501d3772',
        'dress' => 'https://images.unsplash.com/photo-1496747611176-843222e1e57c',
        'shirt' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c',
        'running' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff',
        'coat' => 'https://images.unsplash.com/photo-1539533113208-f6df8cc8b543',
        'jacket' => 'https://images.unsplash.com/photo-1523205771623-e0faa4d2813d',
        'formal' => 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f',
    ];
    
    $product_name = strtolower($product['name']);
    foreach ($images as $keyword => $url) {
        if (strpos($product_name, $keyword) !== false) {
            $product['image_url'] = $url . '?w=400&h=500&fit=crop';
            break;
        }
    }
    
    if (empty($product['image_url'])) {
        $product['image_url'] = 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=400&h=500&fit=crop';
    }
}

header('Content-Type: application/json');
echo json_encode($product);
?>