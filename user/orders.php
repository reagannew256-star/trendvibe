<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Get user orders
$orders = $conn->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY order_date DESC
");
$orders->bind_param("i", $user_id);
$orders->execute();
$user_orders = $orders->get_result();
?>

<div class="row">
    <div class="col-md-3">
        <div class="list-group">
            <a href="profile.php" class="list-group-item list-group-item-action">
                <i class="fas fa-user"></i> My Profile
            </a>
            <a href="orders.php" class="list-group-item list-group-item-action active">
                <i class="fas fa-shopping-cart"></i> My Orders
            </a>
            <a href="../logout.php" class="list-group-item list-group-item-action text-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="card">
            <div class="card-header">
                <h5>My Orders</h5>
            </div>
            <div class="card-body">
                <?php if ($user_orders->num_rows == 0): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                        <h5>No orders yet</h5>
                        <p>You haven't placed any orders yet.</p>
                        <a href="../shop.php" class="btn btn-primary">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                32
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($order = $user_orders->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['status'] == 'delivered' ? 'success' : 
                                                ($order['status'] == 'cancelled' ? 'danger' : 'warning'); 
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#orderModal<?php echo $order['id']; ?>">
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                                
                                <!-- Order Details Modal -->
                                <div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Order #<?php echo $order['id']; ?> Details</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Order Date:</strong> <?php echo date('F d, Y H:i', strtotime($order['order_date'])); ?></p>
                                                <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
                                                <p><strong>Delivery Address:</strong> <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                                                
                                                <?php
                                                // Get order items
                                                $items = $conn->prepare("
                                                    SELECT oi.*, p.name 
                                                    FROM order_items oi 
                                                    JOIN products p ON oi.product_id = p.id 
                                                    WHERE oi.order_id = ?
                                                ");
                                                $items->bind_param("i", $order['id']);
                                                $items->execute();
                                                $order_items = $items->get_result();
                                                ?>
                                                
                                                <h6>Items:</h6>
                                                <table class="table table-sm">
                                                    <thead>
                                                        32
                                                            <th>Product</th>
                                                            <th>Quantity</th>
                                                            <th>Price</th>
                                                            <th>Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php while($item = $order_items->fetch_assoc()): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                            <td><?php echo $item['quantity']; ?></td>
                                                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                            <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="3" class="text-end">Total:</th>
                                                            <th>$<?php echo number_format($order['total_amount'], 2); ?></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </tbody>
                         </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>