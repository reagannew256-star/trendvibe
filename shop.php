<?php
require_once 'includes/header.php';
require_once 'config/database.php';

$conn = getConnection();

// Get currency settings
$currency_result = $conn->query("SELECT setting_key, setting_value FROM settings");
$currency_settings = [];
while($row = $currency_result->fetch_assoc()) {
    $currency_settings[$row['setting_key']] = $row['setting_value'];
}
$currency_symbol = $currency_settings['currency_symbol'] ?? 'USh';

// Build query with filters
$query = "SELECT * FROM products WHERE 1=1";
$params = [];
$types = "";

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $query .= " AND category = ?";
    $params[] = $_GET['category'];
    $types .= "s";
}

if (isset($_GET['gender']) && !empty($_GET['gender'])) {
    $query .= " AND gender = ?";
    $params[] = $_GET['gender'];
    $types .= "s";
}

if (isset($_GET['type']) && !empty($_GET['type'])) {
    $query .= " AND type = ?";
    $params[] = $_GET['type'];
    $types .= "s";
}

if (isset($_GET['min_price']) && !empty($_GET['min_price'])) {
    $query .= " AND price >= ?";
    $params[] = $_GET['min_price'] * 3800; // Convert to UGX if USD input
    $types .= "d";
}

if (isset($_GET['max_price']) && !empty($_GET['max_price'])) {
    $query .= " AND price <= ?";
    $params[] = $_GET['max_price'] * 3800;
    $types .= "d";
}

$query .= " ORDER BY id DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();
?>

<div class="row">
    <div class="col-md-3">
        <div class="card sticky-top" style="top: 20px;">
            <div class="card-body">
                <h5 class="card-title">Filters</h5>
                <form method="GET" action="shop.php">
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <option value="Jackets" <?php echo isset($_GET['category']) && $_GET['category'] == 'Jackets' ? 'selected' : ''; ?>>Jackets</option>
                            <option value="Shirts" <?php echo isset($_GET['category']) && $_GET['category'] == 'Shirts' ? 'selected' : ''; ?>>Shirts</option>
                            <option value="Dresses" <?php echo isset($_GET['category']) && $_GET['category'] == 'Dresses' ? 'selected' : ''; ?>>Dresses</option>
                            <option value="Sports" <?php echo isset($_GET['category']) && $_GET['category'] == 'Sports' ? 'selected' : ''; ?>>Sports</option>
                            <option value="Coats" <?php echo isset($_GET['category']) && $_GET['category'] == 'Coats' ? 'selected' : ''; ?>>Coats</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">All</option>
                            <option value="men" <?php echo isset($_GET['gender']) && $_GET['gender'] == 'men' ? 'selected' : ''; ?>>Men</option>
                            <option value="women" <?php echo isset($_GET['gender']) && $_GET['gender'] == 'women' ? 'selected' : ''; ?>>Women</option>
                            <option value="unisex" <?php echo isset($_GET['gender']) && $_GET['gender'] == 'unisex' ? 'selected' : ''; ?>>Unisex</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="">All</option>
                            <option value="clothes" <?php echo isset($_GET['type']) && $_GET['type'] == 'clothes' ? 'selected' : ''; ?>>Clothes</option>
                            <option value="shoes" <?php echo isset($_GET['type']) && $_GET['type'] == 'shoes' ? 'selected' : ''; ?>>Shoes</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price Range (USD)</label>
                        <input type="number" name="min_price" class="form-control mb-2" placeholder="Min Price in USD" value="<?php echo isset($_GET['min_price']) ? htmlspecialchars($_GET['min_price']) : ''; ?>">
                        <input type="number" name="max_price" class="form-control" placeholder="Max Price in USD" value="<?php echo isset($_GET['max_price']) ? htmlspecialchars($_GET['max_price']) : ''; ?>">
                        <small class="text-muted">Prices will be shown in <?php echo $currency_symbol; ?></small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    <a href="shop.php" class="btn btn-outline-secondary w-100 mt-2">Clear Filters</a>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <div class="row g-4">
            <?php if($products->num_rows == 0): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                        <h5>No products found</h5>
                        <p>Try adjusting your filters or browse our other categories.</p>
                        <a href="shop.php" class="btn btn-primary">View All Products</a>
                    </div>
                </div>
            <?php else: ?>
                <?php while($product = $products->fetch_assoc()): ?>
                    <div class="col-md-4 col-sm-6">
                        <div class="product-card-modern">
                            <div class="product-badge">
                                <?php if($product['stock'] < 10 && $product['stock'] > 0): ?>
                                    <span class="badge bg-warning">Low Stock</span>
                                <?php elseif($product['stock'] == 0): ?>
                                    <span class="badge bg-danger">Sold Out</span>
                                <?php else: ?>
                                    <span class="badge bg-success">In Stock</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-image-wrapper" style="height: 250px;">
                                <img src="<?php echo !empty($product['image_url']) ? $product['image_url'] : 'https://picsum.photos/id/42/400/300'; ?>" 
                                     class="product-image-modern" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     onerror="this.src='https://picsum.photos/id/42/400/300'">
                                <div class="product-overlay">
                                    <button class="btn btn-light quick-view" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-eye"></i> Quick View
                                    </button>
                                </div>
                            </div>
                            <div class="product-info">
                                <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <div class="product-category">
                                    <small class="text-muted"><?php echo htmlspecialchars($product['category']); ?> | <?php echo ucfirst($product['gender']); ?></small>
                                </div>
                                <div class="product-price-wrapper">
                                    <span class="product-price"><?php echo $currency_symbol; ?> <?php echo number_format($product['price'], 0); ?></span>
                                    <?php if($product['stock'] > 0): ?>
                                        <a href="add_to_cart.php?product_id=<?php echo $product['id']; ?>&quantity=1" class="btn-add-cart">
                                            <i class="fas fa-shopping-cart"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary w-100 mt-3">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Quick View functionality for shop page
document.querySelectorAll('.quick-view').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.dataset.productId;
        const modal = new bootstrap.Modal(document.getElementById('quickViewModal'));
        
        fetch(`get_product_details.php?id=${productId}`)
            .then(response => response.json())
            .then(data => {
                const currencySymbol = '<?php echo $currency_symbol; ?>';
                const content = `
                    <div class="row">
                        <div class="col-md-6">
                            <img src="${data.image_url || 'https://picsum.photos/id/42/400/500'}" 
                                 class="img-fluid rounded" 
                                 alt="${data.name}"
                                 onerror="this.src='https://picsum.photos/id/42/400/500'">
                        </div>
                        <div class="col-md-6">
                            <h3>${data.name}</h3>
                            <p class="text-muted">${data.category} | ${data.gender}</p>
                            <h4 class="text-primary mb-3">${currencySymbol} ${parseInt(data.price).toLocaleString()}</h4>
                            <p>${data.description}</p>
                            <div class="mb-3">
                                <strong>Availability:</strong> 
                                ${data.stock > 0 ? 
                                    `<span class="text-success">In Stock (${data.stock} units)</span>` : 
                                    '<span class="text-danger">Out of Stock</span>'}
                            </div>
                            ${data.stock > 0 ? `
                                <form action="add_to_cart.php" method="POST">
                                    <input type="hidden" name="product_id" value="${data.id}">
                                    <div class="row g-2">
                                        <div class="col-auto">
                                            <input type="number" name="quantity" class="form-control" value="1" min="1" max="${data.stock}" style="width: 80px;">
                                        </div>
                                        <div class="col">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-shopping-cart"></i> Add to Cart
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            ` : ''}
                            <a href="product.php?id=${data.id}" class="btn btn-outline-primary w-100 mt-2">
                                View Full Details
                            </a>
                        </div>
                    </div>
                `;
                document.getElementById('quickViewContent').innerHTML = content;
                modal.show();
            });
    });
});
</script>

<!-- Quick View Modal -->
<div class="modal fade" id="quickViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Product Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="quickViewContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>