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

// Get featured products
$featured_products = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 8");

// Get best selling products
$best_sellers = $conn->query("
    SELECT p.*, COUNT(oi.product_id) as sales_count 
    FROM products p 
    LEFT JOIN order_items oi ON p.id = oi.product_id 
    GROUP BY p.id 
    ORDER BY sales_count DESC 
    LIMIT 4
");

// Get categories with product counts
$categories = $conn->query("
    SELECT category, COUNT(*) as count 
    FROM products 
    GROUP BY category 
    ORDER BY count DESC 
    LIMIT 6
");

// Function to get appropriate image based on product name and category
function getProductImage($product) {
    $images = [
        // Denim Jackets
        'denim' => 'https://images.unsplash.com/photo-1576995853123-5a10305d93c0?w=400&h=300&fit=crop',
        'jean' => 'https://images.unsplash.com/photo-1523205771623-e0faa4d2813d?w=400&h=300&fit=crop',
        
        // Sneakers and Shoes
        'sneakers' => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=400&h=300&fit=crop',
        'running' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400&h=300&fit=crop',
        'boots' => 'https://images.unsplash.com/photo-1542847392-5f0206fef763?w=400&h=300&fit=crop',
        'sports' => 'https://images.unsplash.com/photo-1556906781-9a412961c28c?w=400&h=300&fit=crop',
        
        // Dresses
        'dress' => 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?w=400&h=300&fit=crop',
        'gown' => 'https://images.unsplash.com/photo-1566174053879-31528523f8ae?w=400&h=300&fit=crop',
        
        // Shirts
        'shirt' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=400&h=300&fit=crop',
        'formal' => 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?w=400&h=300&fit=crop',
        
        // Coats and Jackets
        'coat' => 'https://images.unsplash.com/photo-1539533113208-f6df8cc8b543?w=400&h=300&fit=crop',
        'jacket' => 'https://images.unsplash.com/photo-1551488831-00ddcb6c6bd3?w=400&h=300&fit=crop',
        
        // Hoodies
        'hoodie' => 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=400&h=300&fit=crop',
        
        // Shorts
        'shorts' => 'https://images.unsplash.com/photo-1523381210434-271e8be1f52b?w=400&h=300&fit=crop',
        
        // Accessories
        'beanie' => 'https://images.unsplash.com/photo-1576871337632-b9aef4c17ab9?w=400&h=300&fit=crop',
        'hat' => 'https://images.unsplash.com/photo-1521369909029-2afed882baee?w=400&h=300&fit=crop',
    ];
    
    $product_name = strtolower($product['name']);
    $category = strtolower($product['category']);
    
    // Check for specific keywords
    foreach ($images as $keyword => $url) {
        if (strpos($product_name, $keyword) !== false || strpos($category, $keyword) !== false) {
            return $url;
        }
    }
    
    // Default image based on gender and type
    if ($product['gender'] == 'women') {
        return 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=400&h=300&fit=crop';
    } elseif ($product['gender'] == 'men') {
        return 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=400&h=300&fit=crop';
    } else {
        return 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=400&h=300&fit=crop';
    }
}
?>

<!-- Hero Slider Section -->
<div id="heroCarousel" class="carousel slide mb-5" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
    </div>
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="hero-slide" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="container">
                    <div class="row align-items-center min-vh-50 py-5">
                        <div class="col-md-6 text-white">
                            <h1 class="display-3 fw-bold mb-4">Summer Collection 2024</h1>
                            <p class="lead mb-4">Discover the hottest trends for the summer season. Up to 40% off on selected items!</p>
                            <a href="shop.php?season=summer" class="btn btn-light btn-lg">Shop Now →</a>
                        </div>
                        <div class="col-md-6">
                            <img src="https://images.unsplash.com/photo-1496747611176-843222e1e57c?w=500&h=400&fit=crop" alt="Summer Fashion" class="img-fluid rounded shadow">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="hero-slide" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="container">
                    <div class="row align-items-center min-vh-50 py-5">
                        <div class="col-md-6 text-white">
                            <h1 class="display-3 fw-bold mb-4">Winter Essentials</h1>
                            <p class="lead mb-4">Stay warm and stylish with our winter collection. Premium quality at affordable prices.</p>
                            <a href="shop.php?season=winter" class="btn btn-light btn-lg">Explore Now →</a>
                        </div>
                        <div class="col-md-6">
                            <img src="https://images.unsplash.com/photo-1539533113208-f6df8cc8b543?w=500&h=400&fit=crop" alt="Winter Fashion" class="img-fluid rounded shadow">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="hero-slide" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <div class="container">
                    <div class="row align-items-center min-vh-50 py-5">
                        <div class="col-md-6 text-white">
                            <h1 class="display-3 fw-bold mb-4">Footwear Sale</h1>
                            <p class="lead mb-4">Step up your style with our premium footwear collection. Buy 1 Get 1 Free!</p>
                            <a href="shop.php?type=shoes" class="btn btn-light btn-lg">Shop Footwear →</a>
                        </div>
                        <div class="col-md-6">
                            <img src="https://images.unsplash.com/photo-1549298916-b41d501d3772?w=500&h=400&fit=crop" alt="Footwear" class="img-fluid rounded shadow">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>

<!-- Categories Section -->
<div class="container mb-5">
    <div class="row mb-4">
        <div class="col text-center">
            <h2 class="section-title">Shop by Category</h2>
            <p class="text-muted">Browse our curated collections</p>
        </div>
    </div>
    <div class="row g-4">
        <?php while($category = $categories->fetch_assoc()): ?>
        <div class="col-md-2 col-sm-4 col-6">
            <a href="shop.php?category=<?php echo urlencode($category['category']); ?>" class="text-decoration-none">
                <div class="category-card text-center">
                    <div class="category-icon">
                        <?php 
                        $icons = [
                            'Jackets' => 'fa-tshirt',
                            'Shirts' => 'fa-shirt',
                            'Dresses' => 'fa-female',
                            'Sports' => 'fa-running',
                            'Coats' => 'fa-thermometer-half',
                            'Shoes' => 'fa-shoe-prints',
                            'Boots' => 'fa-shoe-prints',
                            'Hoodies' => 'fa-tshirt',
                            'Shorts' => 'fa-tshirt',
                            'Accessories' => 'fa-gem'
                        ];
                        $icon = isset($icons[$category['category']]) ? $icons[$category['category']] : 'fa-tag';
                        ?>
                        <i class="fas <?php echo $icon; ?> fa-3x"></i>
                    </div>
                    <h5 class="mt-3 mb-1"><?php echo htmlspecialchars($category['category']); ?></h5>
                    <p class="text-muted small"><?php echo $category['count']; ?> Products</p>
                </div>
            </a>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Featured Products Section -->
<div class="container mb-5">
    <div class="row mb-4">
        <div class="col text-center">
            <h2 class="section-title">Featured Products</h2>
            <p class="text-muted">Check out our latest arrivals</p>
        </div>
    </div>
    <div class="row g-4">
        <?php while($product = $featured_products->fetch_assoc()): 
            $product_image = !empty($product['image_url']) ? $product['image_url'] : getProductImage($product);
        ?>
            <div class="col-md-3 col-sm-6">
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
                    <div class="product-image-wrapper">
                        <img src="<?php echo $product_image; ?>" 
                             class="product-image-modern" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             loading="lazy">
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
    </div>
</div>

<!-- Best Sellers Section -->
<?php if($best_sellers->num_rows > 0): ?>
<div class="container mb-5">
    <div class="row mb-4">
        <div class="col text-center">
            <h2 class="section-title">Best Sellers</h2>
            <p class="text-muted">Customer favorites you'll love</p>
        </div>
    </div>
    <div class="row g-4">
        <?php while($product = $best_sellers->fetch_assoc()): 
            $product_image = !empty($product['image_url']) ? $product['image_url'] : getProductImage($product);
        ?>
            <div class="col-md-3 col-sm-6">
                <div class="product-card-modern">
                    <div class="product-badge">
                        <span class="badge bg-danger">Bestseller</span>
                    </div>
                    <div class="product-image-wrapper">
                        <img src="<?php echo $product_image; ?>" 
                             class="product-image-modern" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             loading="lazy">
                        <div class="product-overlay">
                            <button class="btn btn-light quick-view" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-eye"></i> Quick View
                            </button>
                        </div>
                    </div>
                    <div class="product-info">
                        <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <div class="product-rating">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star-half-alt text-warning"></i>
                            <span class="text-muted">(<?php echo rand(50, 500); ?>)</span>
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
    </div>
</div>
<?php endif; ?>

<!-- Promotional Banner -->
<div class="container mb-5">
    <div class="promo-banner">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h3 class="text-white mb-2">Limited Time Offer!</h3>
                <p class="text-white mb-0">Get up to 30% off on all winter collection. Use code: <strong>WINTER30</strong></p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="shop.php" class="btn btn-light btn-lg">Shop Now →</a>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="container mb-5">
    <div class="row g-4">
        <div class="col-md-3 col-sm-6">
            <div class="feature-card text-center">
                <div class="feature-icon">
                    <i class="fas fa-truck fa-2x"></i>
                </div>
                <h5>Free Delivery</h5>
                <p class="text-muted small">Free shipping on orders over <?php echo $currency_symbol; ?> 200,000</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="feature-card text-center">
                <div class="feature-icon">
                    <i class="fas fa-exchange-alt fa-2x"></i>
                </div>
                <h5>Easy Returns</h5>
                <p class="text-muted small">30-day return policy</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="feature-card text-center">
                <div class="feature-icon">
                    <i class="fas fa-headset fa-2x"></i>
                </div>
                <h5>24/7 Support</h5>
                <p class="text-muted small">Customer service available</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="feature-card text-center">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt fa-2x"></i>
                </div>
                <h5>Secure Payment</h5>
                <p class="text-muted small">100% secure transactions</p>
            </div>
        </div>
    </div>
</div>

<!-- Newsletter Section -->
<div class="container mb-5">
    <div class="newsletter-section">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <h3 class="mb-3">Subscribe to Our Newsletter</h3>
                <p class="mb-4">Get exclusive offers, fashion tips, and early access to new arrivals!</p>
                <form id="newsletter-form" class="newsletter-form">
                    <div class="input-group">
                        <input type="email" class="form-control" placeholder="Enter your email address" required>
                        <button class="btn btn-primary" type="submit">Subscribe</button>
                    </div>
                    <div class="form-text mt-2">We respect your privacy. Unsubscribe at any time.</div>
                </form>
            </div>
        </div>
    </div>
</div>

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

<style>
/* Hero Slider Styles */
.hero-slide {
    border-radius: 15px;
    overflow: hidden;
}

.min-vh-50 {
    min-height: 50vh;
}

/* Section Title */
.section-title {
    font-size: 2.5rem;
    font-weight: bold;
    position: relative;
    display: inline-block;
    margin-bottom: 1rem;
}

.section-title:after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background: linear-gradient(135deg, #ff6b6b 0%, #ff5252 100%);
    border-radius: 3px;
}

/* Category Card */
.category-card {
    background: white;
    padding: 20px;
    border-radius: 15px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.category-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.category-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

/* Modern Product Card */
.product-card-modern {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    position: relative;
}

.product-card-modern:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.product-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 10;
}

.product-image-wrapper {
    position: relative;
    overflow: hidden;
    background: #f8f9fa;
    height: 250px;
}

.product-image-modern {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-card-modern:hover .product-image-modern {
    transform: scale(1.05);
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.product-card-modern:hover .product-overlay {
    opacity: 1;
}

.quick-view {
    transform: translateY(20px);
    transition: transform 0.3s ease;
    border-radius: 50px;
    padding: 10px 25px;
}

.product-card-modern:hover .quick-view {
    transform: translateY(0);
}

.product-info {
    padding: 15px;
}

.product-title {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 5px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.product-category {
    font-size: 0.85rem;
    margin-bottom: 8px;
}

.product-price-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 10px;
}

.product-price {
    font-size: 1.25rem;
    font-weight: bold;
    color: #ff6b6b;
}

.btn-add-cart {
    background: #ff6b6b;
    color: white;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-add-cart:hover {
    background: #ff5252;
    transform: scale(1.1);
    color: white;
}

.product-rating {
    margin: 10px 0;
    font-size: 0.85rem;
}

/* Promotional Banner */
.promo-banner {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px;
    border-radius: 20px;
    position: relative;
    overflow: hidden;
}

/* Feature Card */
.feature-card {
    padding: 20px;
    background: white;
    border-radius: 15px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.feature-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.feature-icon {
    width: 60px;
    height: 60px;
    margin: 0 auto 15px;
    background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ff6b6b;
}

/* Newsletter Section */
.newsletter-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 60px 40px;
    border-radius: 20px;
}

.newsletter-form .input-group {
    max-width: 500px;
    margin: 0 auto;
}

.newsletter-form .form-control {
    border-radius: 50px 0 0 50px;
    padding: 12px 20px;
    border: none;
}

.newsletter-form .btn {
    border-radius: 0 50px 50px 0;
    padding: 12px 30px;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .section-title {
        font-size: 1.8rem;
    }
    
    .product-image-wrapper {
        height: 200px;
    }
    
    .promo-banner {
        padding: 30px;
        text-align: center;
    }
    
    .newsletter-section {
        padding: 40px 20px;
    }
    
    .category-icon {
        width: 60px;
        height: 60px;
    }
    
    .category-icon i {
        font-size: 2rem;
    }
}
</style>

<script>
// Quick View functionality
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
                            <img src="${data.image_url || 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=400&h=500&fit=crop'}" 
                                 class="img-fluid rounded" 
                                 alt="${data.name}"
                                 style="width: 100%; height: auto; object-fit: cover;">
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
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('quickViewContent').innerHTML = '<div class="alert alert-danger">Failed to load product details</div>';
            });
    });
});

// Newsletter subscription
document.getElementById('newsletter-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const email = this.querySelector('input[type="email"]').value;
    alert(`Thank you for subscribing! We'll send updates to ${email}`);
    this.reset();
});

// Add animation on scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.product-card-modern, .category-card, .feature-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'all 0.6s ease';
    observer.observe(el);
});
</script>

<?php require_once 'includes/footer.php'; ?>