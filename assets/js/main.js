// TrendVibe Main JavaScript

// Initialize map for checkout page
function initDeliveryMap() {
    const mapElement = document.getElementById('delivery-map');
    if (!mapElement) return;
    
    // Default location (center of city)
    const defaultLocation = [40.7128, -74.0060];
    
    // Initialize map
    const map = L.map('delivery-map').setView(defaultLocation, 13);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    let marker = null;
    
    // Try to get user's location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const userLocation = [position.coords.latitude, position.coords.longitude];
            map.setView(userLocation, 15);
            
            if (marker) {
                marker.setLatLng(userLocation);
            } else {
                marker = L.marker(userLocation).addTo(map);
            }
            
            // Update hidden input fields
            document.getElementById('delivery_lat').value = position.coords.latitude;
            document.getElementById('delivery_lng').value = position.coords.longitude;
        });
    }
    
    // Add click handler to set delivery location
    map.on('click', function(e) {
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;
        
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng]).addTo(map);
        }
        
        // Update hidden input fields
        document.getElementById('delivery_lat').value = lat;
        document.getElementById('delivery_lng').value = lng;
        
        // Reverse geocoding to get address
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
            .then(response => response.json())
            .then(data => {
                if (data.display_name) {
                    document.getElementById('delivery_address').value = data.display_name;
                }
            });
    });
}

// Cart functions
function updateQuantity(productId, change) {
    const quantityInput = document.getElementById(`quantity-${productId}`);
    let quantity = parseInt(quantityInput.value) + change;
    
    if (quantity < 1) quantity = 1;
    
    fetch('/trendvibe/update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

// Add to cart function
function addToCart(productId) {
    fetch('/trendvibe/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Product added to cart!', 'success');
        } else {
            showNotification('Error adding product to cart', 'error');
        }
    });
}

// Notification system
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
    notification.style.zIndex = '9999';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Product filtering
function filterProducts() {
    const category = document.getElementById('category-filter').value;
    const gender = document.getElementById('gender-filter').value;
    const type = document.getElementById('type-filter').value;
    const minPrice = document.getElementById('min-price').value;
    const maxPrice = document.getElementById('max-price').value;
    
    const params = new URLSearchParams();
    if (category) params.append('category', category);
    if (gender) params.append('gender', gender);
    if (type) params.append('type', type);
    if (minPrice) params.append('min_price', minPrice);
    if (maxPrice) params.append('max_price', maxPrice);
    
    window.location.href = `/trendvibe/shop.php?${params.toString()}`;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize map if on checkout page
    if (document.getElementById('delivery-map')) {
        initDeliveryMap();
    }
    
    // Add to cart buttons
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            addToCart(productId);
        });
    });
    
    // Quantity input validation
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            let value = parseInt(this.value);
            if (value < 1) this.value = 1;
            if (value > 99) this.value = 99;
        });
    });
});