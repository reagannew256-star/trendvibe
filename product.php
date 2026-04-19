<?php
require_once 'includes/header.php';
require_once 'config/database.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: shop.php');
    exit();
}

$product_id = $_GET['id'];
$conn = getConnection();

// Get currency settings
$currency_result = $conn->query("SELECT setting_key, setting_value FROM settings");
$currency_settings = [];
while($row = $currency_result->fetch_assoc()) {
    $currency_settings[$row['setting_key']] = $row['setting_value'];
}
$currency_symbol = $currency_settings['currency_symbol'] ?? 'USh';

// Get product details
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: shop.php');
    exit();
}

$product = $result->fetch_assoc();

// Get product gallery images
$gallery_stmt = $conn->prepare("SELECT * FROM product_gallery WHERE product_id = ? ORDER BY sort_order ASC");
$gallery_stmt->bind_param("i", $product_id);
$gallery_stmt->execute();
$gallery_result = $gallery_stmt->get_result();
$gallery_images = [];
while($img = $gallery_result->fetch_assoc()) {
    $gallery_images[] = $img;
}

// If no gallery images, use the main product image
if (empty($gallery_images) && !empty($product['image_url'])) {
    $gallery_images[] = ['image_url' => $product['image_url'], 'is_primary' => true];
}

// Get related products
$related = $conn->prepare("
    SELECT * FROM products 
    WHERE category = ? AND id != ? 
    LIMIT 4
");
$related->bind_param("si", $product['category'], $product_id);
$related->execute();
$related_products = $related->get_result();

// Get product reviews (sample data)
$reviews = [
    ['name' => 'Sarah M.', 'rating' => 5, 'comment' => 'Absolutely love this product! Great quality and fast delivery.', 'date' => '2024-02-15'],
    ['name' => 'John D.', 'rating' => 4, 'comment' => 'Very nice product, fits perfectly. Would recommend.', 'date' => '2024-02-10'],
    ['name' => 'Mary K.', 'rating' => 5, 'comment' => 'Excellent value for money. Will buy again!', 'date' => '2024-02-05'],
];
?>

<style>
/* Product Gallery Styles */
.product-gallery {
    position: relative;
    margin-bottom: 20px;
}

.main-image {
    width: 100%;
    height: 500px;
    object-fit: cover;
    border-radius: 10px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.main-image:hover {
    transform: scale(1.02);
}

.thumbnail-gallery {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    overflow-x: auto;
    padding-bottom: 10px;
}

.thumbnail {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.thumbnail:hover {
    transform: translateY(-3px);
}

.thumbnail.active {
    border-color: #ff6b6b;
    transform: scale(1.05);
}

/* Quantity Selector */
.quantity-selector {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 15px 0;
}

.quantity-btn {
    width: 35px;
    height: 35px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.quantity-btn:hover {
    background: #ff6b6b;
    color: white;
    border-color: #ff6b6b;
}

.quantity-input {
    width: 60px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 5px;
}

/* Reviews Section */
.review-card {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 15px;
}

.review-rating {
    color: #ffc107;
    margin-bottom: 10px;
}

.review-author {
    font-weight: bold;
    margin-top: 10px;
}

.review-date {
    font-size: 0.85rem;
    color: #6c757d;
}

/* Size Selector */
.size-selector {
    display: flex;
    gap: 10px;
    margin: 15px 0;
    flex-wrap: wrap;
}

.size-option {
    width: 45px;
    height: 45px;
    border: 1px solid #ddd;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.size-option:hover {
    border-color: #ff6b6b;
    background: #fff5f5;
}

.size-option.selected {
    background: #ff6b6b;
    color: white;
    border-color: #ff6b6b;
}

/* Color Selector */
.color-selector {
    display: flex;
    gap: 10px;
    margin: 15px 0;
}

.color-option {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.color-option:hover {
    transform: scale(1.1);
}

.color-option.selected {
    border-color: #333;
    transform: scale(1.1);
}

/* Modal for image zoom */
.image-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.9);
    cursor: pointer;
}

.image-modal img {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90%;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.close-modal {
    position: absolute;
    top: 20px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
}
</style>

<div class="row">
    <div class="col-md-6">
        <div class="product-gallery">
            <img id="mainImage" src="<?php echo $gallery_images[0]['image_url']; ?>" 
                 class="main-image" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 onclick="openImageModal(this.src)">
            
            <?php if(count($gallery_images) > 1): ?>
            <div class="thumbnail-gallery">
                <?php foreach($gallery_images as $index => $img): ?>
                    <img src="<?php echo $img['image_url']; ?>" 
                         class="thumbnail <?php echo $index == 0 ? 'active' : ''; ?>" 
                         alt="Thumbnail <?php echo $index + 1; ?>"
                         onclick="changeImage(this.src, this)">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-md-6">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>
        
        <h1><?php echo htmlspecialchars($product['name']); ?></h1>
        
        <div class="mb-3">
            <span class="badge bg-<?php echo $product['gender'] == 'men' ? 'primary' : ($product['gender'] == 'women' ? 'danger' : 'success'); ?>">
                <?php echo ucfirst($product['gender']); ?>
            </span>
            <span class="badge bg-secondary"><?php echo ucfirst($product['type']); ?></span>
            <span class="badge bg-info"><?php echo htmlspecialchars($product['category']); ?></span>
        </div>
        
        <div class="product-rating mb-3">
            <i class="fas fa-star text-warning"></i>
            <i class="fas fa-star text-warning"></i>
            <i class="fas fa-star text-warning"></i>
            <i class="fas fa-star text-warning"></i>
            <i class="fas fa-star-half-alt text-warning"></i>
            <span class="text-muted">(128 reviews)</span>
        </div>
        
        <h2 class="product-price mb-3"><?php echo $currency_symbol; ?> <?php echo number_format($product['price'], 0); ?></h2>
        
        <div class="mb-4">
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        </div>
        
        <!-- Size Selector -->
        <div class="mb-3">
            <label class="form-label fw-bold">Select Size:</label>
            <div class="size-selector">
                <div class="size-option" data-size="S">S</div>
                <div class="size-option" data-size="M">M</div>
                <div class="size-option" data-size="L">L</div>
                <div class="size-option" data-size="XL">XL</div>
                <div class="size-option" data-size="XXL">XXL</div>
            </div>
        </div>
        
        <!-- Color Selector -->
        <div class="mb-3">
            <label class="form-label fw-bold">Select Color:</label>
            <div class="color-selector">
                <div class="color-option" style="background-color: #000000;" data-color="Black"></div>
                <div class="color-option" style="background-color: #FFFFFF; border: 1px solid #ddd;" data-color="White"></div>
                <div class="color-option" style="background-color: #808080;" data-color="Gray"></div>
                <div class="color-option" style="background-color: #0000FF;" data-color="Blue"></div>
                <div class="color-option" style="background-color: #FF0000;" data-color="Red"></div>
            </div>
        </div>
        
        <div class="mb-4">
            <h5>Availability</h5>
            <?php if ($product['stock'] > 0): ?>
                <p class="text-success"><i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock']; ?> units available)</p>
            <?php else: ?>
                <p class="text-danger"><i class="fas fa-times-circle"></i> Out of Stock</p>
            <?php endif; ?>
        </div>
        
        <?php if (isset($_SESSION['user_id']) && $product['stock'] > 0): ?>
            <form action="add_to_cart.php" method="POST" class="mb-3">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="size" id="selectedSize" value="">
                <input type="hidden" name="color" id="selectedColor" value="">
                
                <div class="quantity-selector">
                    <label class="fw-bold me-3">Quantity:</label>
                    <button type="button" class="quantity-btn" onclick="updateQuantity(-1)">-</button>
                    <input type="number" name="quantity" id="quantity" class="quantity-input" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    <button type="button" class="quantity-btn" onclick="updateQuantity(1)">+</button>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg w-100 mt-3">
                    <i class="fas fa-shopping-cart"></i> Add to Cart
                </button>
            </form>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Please <a href="login.php">login</a> to add items to your cart.
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <div class="d-flex gap-3 mb-3">
                <i class="fas fa-truck fa-2x text-muted"></i>
                <div>
                    <strong>Free Delivery</strong>
                    <p class="mb-0 text-muted">On orders over <?php echo $currency_symbol; ?> 200,000</p>
                </div>
            </div>
            <div class="d-flex gap-3">
                <i class="fas fa-exchange-alt fa-2x text-muted"></i>
                <div>
                    <strong>Easy Returns</strong>
                    <p class="mb-0 text-muted">30-day return policy</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reviews Section -->
<div class="row mt-5">
    <div class="col-12">
        <h3>Customer Reviews</h3>
        <hr>
        
        <div class="row">
            <div class="col-md-4">
                <div class="text-center p-4 bg-light rounded">
                    <h2 class="display-1">4.5</h2>
                    <div class="product-rating mb-2">
                        <i class="fas fa-star text-warning"></i>
                        <i class="fas fa-star text-warning"></i>
                        <i class="fas fa-star text-warning"></i>
                        <i class="fas fa-star text-warning"></i>
                        <i class="fas fa-star-half-alt text-warning"></i>
                    </div>
                    <p>Based on 128 reviews</p>
                    <button class="btn btn-outline-primary" onclick="scrollToReviewForm()">Write a Review</button>
                </div>
            </div>
            <div class="col-md-8">
                <?php foreach($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-rating">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p><?php echo htmlspecialchars($review['comment']); ?></p>
                    <div class="review-author">
                        <?php echo htmlspecialchars($review['name']); ?>
                        <span class="review-date">- <?php echo date('F d, Y', strtotime($review['date'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Related Products -->
<?php if($related_products->num_rows > 0): ?>
<div class="row mt-5">
    <div class="col-12">
        <h3>You May Also Like</h3>
        <hr>
    </div>
    <?php while($related = $related_products->fetch_assoc()): ?>
        <div class="col-md-3 col-sm-6 mb-4">
            <div class="product-card-modern">
                <div class="product-image-wrapper" style="height: 200px;">
                    <img src="<?php echo !empty($related['image_url']) ? $related['image_url'] : 'https://images.pexels.com/photos/996329/pexels-photo-996329.jpeg?auto=compress&cs=tinysrgb&w=400&h=300&fit=crop'; ?>" 
                         class="product-image-modern" 
                         alt="<?php echo $related['name']; ?>">
                </div>
                <div class="product-info">
                    <h5 class="product-title"><?php echo htmlspecialchars($related['name']); ?></h5>
                    <div class="product-price-wrapper">
                        <span class="product-price"><?php echo $currency_symbol; ?> <?php echo number_format($related['price'], 0); ?></span>
                    </div>
                    <a href="product.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary w-100 mt-3">View Details</a>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<!-- Image Modal -->
<div id="imageModal" class="image-modal" onclick="closeImageModal()">
    <span class="close-modal">&times;</span>
    <img id="modalImage" src="">
</div>

<script>
// Gallery image change
function changeImage(src, element) {
    document.getElementById('mainImage').src = src;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    element.classList.add('active');
}

// Quantity selector
function updateQuantity(change) {
    const quantityInput = document.getElementById('quantity');
    let currentValue = parseInt(quantityInput.value);
    let newValue = currentValue + change;
    const maxStock = <?php echo $product['stock']; ?>;
    
    if (newValue >= 1 && newValue <= maxStock) {
        quantityInput.value = newValue;
    }
}

// Size selector
document.querySelectorAll('.size-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.size-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        this.classList.add('selected');
        document.getElementById('selectedSize').value = this.dataset.size;
    });
});

// Color selector
document.querySelectorAll('.color-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.color-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        this.classList.add('selected');
        document.getElementById('selectedColor').value = this.dataset.color;
    });
});

// Image modal
function openImageModal(src) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    modal.style.display = "block";
    modalImg.src = src;
}

function closeImageModal() {
    document.getElementById('imageModal').style.display = "none";
}

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
    }
});

// Scroll to review form
function scrollToReviewForm() {
    // You can add a review form section here
    alert('Review feature coming soon!');
}
</script>

<?php require_once 'includes/footer.php'; ?>