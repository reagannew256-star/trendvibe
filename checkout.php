<?php
require_once 'includes/header.php';
require_once 'includes/auth.php';
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Get cart items
$cart_items = $conn->prepare("
    SELECT c.*, p.name, p.price, p.image 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$cart_items->bind_param("i", $user_id);
$cart_items->execute();
$cart = $cart_items->get_result();

$total = 0;
while($item = $cart->fetch_assoc()) {
    $total += $item['price'] * $item['quantity'];
}

// Reset pointer
$cart->data_seek(0);
?>

<h2 class="mb-4">Checkout</h2>

<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Delivery Location</h5>
                <div id="delivery-map"></div>
                
                <form action="process_order.php" method="POST" id="checkout-form">
                    <input type="hidden" name="delivery_lat" id="delivery_lat">
                    <input type="hidden" name="delivery_lng" id="delivery_lng">
                    
                    <div class="mb-3">
                        <label class="form-label">Delivery Address</label>
                        <textarea name="delivery_address" id="delivery_address" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg w-100">Place Order</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Order Summary</h5>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($item = $cart->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total:</th>
                            <th>$<?php echo number_format($total, 2); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>