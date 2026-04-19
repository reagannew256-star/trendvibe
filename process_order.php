<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Get cart items
$cart_query = $conn->prepare("
    SELECT c.*, p.price 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$cart_query->bind_param("i", $user_id);
$cart_query->execute();
$cart = $cart_query->get_result();

if ($cart->num_rows == 0) {
    header('Location: cart.php');
    exit();
}

// Calculate total
$total = 0;
$items = [];
while($item = $cart->fetch_assoc()) {
    $subtotal = $item['price'] * $item['quantity'];
    $total += $subtotal;
    $items[] = $item;
}

// Create order
$conn->begin_transaction();

try {
    // Insert order
    $order_query = $conn->prepare("
        INSERT INTO orders (user_id, total_amount, delivery_address, delivery_lat, delivery_lng, status) 
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    $order_query->bind_param("idssd", $user_id, $total, $_POST['delivery_address'], $_POST['delivery_lat'], $_POST['delivery_lng']);
    $order_query->execute();
    $order_id = $conn->insert_id;
    
    // Insert order items
    $item_query = $conn->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, price) 
        VALUES (?, ?, ?, ?)
    ");
    
    foreach($items as $item) {
        $item_query->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
        $item_query->execute();
    }
    
    // Clear cart
    $clear_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $clear_cart->bind_param("i", $user_id);
    $clear_cart->execute();
    
    $conn->commit();
    
    $_SESSION['order_success'] = true;
    header("Location: user/orders.php");
    
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['order_error'] = "Failed to process order. Please try again.";
    header("Location: checkout.php");
}
?>