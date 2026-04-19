<?php
require_once 'includes/header.php';
require_once 'includes/auth.php';
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $cart_id => $quantity) {
            if ($quantity > 0) {
                $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $update->bind_param("iii", $quantity, $cart_id, $user_id);
                $update->execute();
            } else {
                $delete = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $delete->bind_param("ii", $cart_id, $user_id);
                $delete->execute();
            }
        }
        header("Location: cart.php");
        exit();
    } elseif (isset($_POST['remove_item'])) {
        $cart_id = $_POST['cart_id'];
        $delete = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $delete->bind_param("ii", $cart_id, $user_id);
        $delete->execute();
        header("Location: cart.php");
        exit();
    }
}

// Get cart items
$cart_query = $conn->prepare("
    SELECT c.id as cart_id, c.quantity, p.* 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$cart_query->bind_param("i", $user_id);
$cart_query->execute();
$cart_items = $cart_query->get_result();

$total = 0;
$items = [];
while ($item = $cart_items->fetch_assoc()) {
    $subtotal = $item['price'] * $item['quantity'];
    $total += $subtotal;
    $items[] = $item;
}
?>

<h2 class="mb-4">Shopping Cart</h2>

<?php if (count($items) == 0): ?>
    <div class="text-center py-5">
        <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
        <h3>Your cart is empty</h3>
        <p>Looks like you haven't added any items to your cart yet.</p>
        <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
    </div>
<?php else: ?>
    <form method="POST" action="">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <?php foreach ($items as $item): ?>
                            <div class="cart-item">
                                <div class="row align-items-center">
                                    <div class="col-md-2">
                                        <img src="assets/images/placeholder.jpg" alt="<?php echo htmlspecialchars($item['name']); ?>" class="img-fluid rounded">
                                    </div>
                                    <div class="col-md-4">
                                        <h5><?php echo htmlspecialchars($item['name']); ?></h5>
                                        <p class="text-muted mb-0">$<?php echo number_format($item['price'], 2); ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group">
                                            <input type="number" name="quantity[<?php echo $item['cart_id']; ?>]" value="<?php echo $item['quantity']; ?>" class="form-control quantity-input" min="0" max="99">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <p class="fw-bold mb-0">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                                    </div>
                                    <div class="col-md-1">
                                        <button type="submit" name="remove_item" value="1" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td>Subtotal:</td>
                                <td class="text-end">$<?php echo number_format($total, 2); ?></td>
                            </tr>
                            <tr>
                                <td>Shipping:</td>
                                <td class="text-end">Free</td>
                            </tr>
                            <tr class="fw-bold">
                                <td>Total:</td>
                                <td class="text-end">$<?php echo number_format($total, 2); ?></td>
                            </tr>
                        </table>
                        <div class="d-grid gap-2">
                            <button type="submit" name="update_cart" class="btn btn-secondary">
                                <i class="fas fa-sync-alt"></i> Update Cart
                            </button>
                            <a href="checkout.php" class="btn btn-primary">
                                <i class="fas fa-credit-card"></i> Proceed to Checkout
                            </a>
                            <a href="shop.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Continue Shopping
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>