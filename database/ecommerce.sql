-- ======================================================
-- E-COMMERCE PLATFORM DATABASE SCHEMA
-- Complete with sample data
-- ======================================================

-- Create database
CREATE DATABASE IF NOT EXISTS ecommerce_platform;
USE ecommerce_platform;

-- ======================================================
-- TABLE: users
-- ======================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(20),
    country VARCHAR(50) DEFAULT 'USA',
    role ENUM('customer', 'admin') DEFAULT 'customer',
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    email_verified TINYINT DEFAULT 0,
    verification_token VARCHAR(255),
    remember_token VARCHAR(255),
    reset_token VARCHAR(255),
    reset_expires DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- ======================================================
-- TABLE: categories (Multi-level)
-- ======================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    parent_id INT DEFAULT NULL,
    image VARCHAR(255),
    description TEXT,
    status TINYINT DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_parent (parent_id),
    INDEX idx_status (status)
);

-- ======================================================
-- TABLE: products
-- ======================================================
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    short_description VARCHAR(500),
    price DECIMAL(10,2) NOT NULL,
    compare_price DECIMAL(10,2),
    cost_price DECIMAL(10,2),
    stock INT DEFAULT 0,
    sku VARCHAR(50) UNIQUE,
    featured TINYINT DEFAULT 0,
    new_arrival TINYINT DEFAULT 0,
    best_seller TINYINT DEFAULT 0,
    status TINYINT DEFAULT 1,
    meta_title VARCHAR(255),
    meta_description TEXT,
    weight DECIMAL(8,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_featured (featured),
    INDEX idx_price (price)
);

-- ======================================================
-- TABLE: product_images
-- ======================================================
CREATE TABLE IF NOT EXISTS product_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255),
    is_primary TINYINT DEFAULT 0,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_primary (is_primary)
);

-- ======================================================
-- TABLE: product_variations
-- ======================================================
CREATE TABLE IF NOT EXISTS product_variations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    variation_name VARCHAR(50) NOT NULL,
    variation_value VARCHAR(100) NOT NULL,
    stock INT DEFAULT 0,
    price_adjustment DECIMAL(10,2) DEFAULT 0,
    sku VARCHAR(100),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_variation (variation_name, variation_value)
);

-- ======================================================
-- TABLE: cart
-- ======================================================
CREATE TABLE IF NOT EXISTS cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    session_id VARCHAR(255),
    product_id INT NOT NULL,
    variation_id INT DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variation_id) REFERENCES product_variations(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_session (session_id)
);

-- ======================================================
-- TABLE: orders
-- ======================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    guest_email VARCHAR(100),
    guest_name VARCHAR(100),
    total_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    shipping_charge DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    grand_total DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cod', 'stripe', 'paypal', 'bank_transfer') NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    payment_id VARCHAR(255),
    order_status ENUM('pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT NOT NULL,
    billing_address TEXT NOT NULL,
    shipping_method VARCHAR(100),
    tracking_number VARCHAR(100),
    estimated_delivery DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_status (order_status),
    INDEX idx_payment (payment_status),
    INDEX idx_created (created_at)
);

-- ======================================================
-- TABLE: order_items
-- ======================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    variation_id INT DEFAULT NULL,
    product_name VARCHAR(255) NOT NULL,
    variation_details VARCHAR(255),
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variation_id) REFERENCES product_variations(id) ON DELETE SET NULL,
    INDEX idx_order (order_id)
);

-- ======================================================
-- TABLE: coupons
-- ======================================================
CREATE TABLE IF NOT EXISTS coupons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) UNIQUE NOT NULL,
    type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    value DECIMAL(10,2) NOT NULL,
    min_cart_value DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2),
    start_date DATETIME,
    expiry_date DATETIME NOT NULL,
    usage_limit INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    per_user_limit INT DEFAULT 1,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_status (status),
    INDEX idx_expiry (expiry_date)
);

-- ======================================================
-- TABLE: coupon_usage
-- ======================================================
CREATE TABLE IF NOT EXISTS coupon_usage (
    id INT PRIMARY KEY AUTO_INCREMENT,
    coupon_id INT NOT NULL,
    user_id INT,
    order_id INT,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    INDEX idx_coupon (coupon_id),
    INDEX idx_user (user_id)
);

-- ======================================================
-- TABLE: reviews
-- ======================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(255),
    comment TEXT,
    images TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_rating (rating)
);

-- ======================================================
-- TABLE: wishlists
-- ======================================================
CREATE TABLE IF NOT EXISTS wishlists (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    INDEX idx_user (user_id)
);

-- ======================================================
-- TABLE: notifications
-- ======================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50),
    title VARCHAR(255),
    message TEXT,
    link VARCHAR(255),
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
);

-- ======================================================
-- TABLE: inventory_logs
-- ======================================================
CREATE TABLE IF NOT EXISTS inventory_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    variation_id INT DEFAULT NULL,
    quantity_change INT NOT NULL,
    previous_stock INT,
    new_stock INT,
    reason VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variation_id) REFERENCES product_variations(id) ON DELETE SET NULL,
    INDEX idx_product (product_id),
    INDEX idx_created (created_at)
);

-- ======================================================
-- TABLE: addresses (Saved customer addresses)
-- ======================================================
CREATE TABLE IF NOT EXISTS addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255),
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip_code VARCHAR(20) NOT NULL,
    country VARCHAR(50) DEFAULT 'USA',
    phone VARCHAR(20),
    is_default TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_default (is_default)
);

-- ======================================================
-- TABLE: settings (Admin configurable settings)
-- ======================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'text',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ======================================================
-- SAMPLE DATA
-- ======================================================

-- Insert Admin User (password: password)
INSERT INTO users (name, email, password, phone, role, email_verified) VALUES
('Admin User', 'admin@ecommerce.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1234567890', 'admin', 1);

-- Insert Sample Customer (password: password)
INSERT INTO users (name, email, password, phone, address, city, state, zip_code, role, email_verified) VALUES
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1987654321', '123 Main St', 'New York', 'NY', '10001', 'customer', 1);

-- Insert Categories (Multi-level)
INSERT INTO categories (name, slug, parent_id, sort_order, status) VALUES
-- Main Categories
('Women', 'women', NULL, 1, 1),
('Men', 'men', NULL, 2, 1),
('Kids', 'kids', NULL, 3, 1),
('Beauty', 'beauty', NULL, 4, 1),
('Home & Living', 'home-living', NULL, 5, 1),
('Accessories', 'accessories', NULL, 6, 1),

-- Sub-categories for Women
('Dresses', 'dresses', 1, 1, 1),
('Tops', 'tops', 1, 2, 1),
('Bottoms', 'bottoms', 1, 3, 1),
('Outerwear', 'outerwear', 1, 4, 1),

-- Sub-categories for Men
('Shirts', 'shirts', 2, 1, 1),
('Pants', 'pants', 2, 2, 1),
('Jackets', 'jackets', 2, 3, 1),

-- Sub-categories for Kids
('Girls', 'girls', 3, 1, 1),
('Boys', 'boys', 3, 2, 1),

-- Sub-sub categories for Women Dresses
('Summer Dresses', 'summer-dresses', 7, 1, 1),
('Evening Dresses', 'evening-dresses', 7, 2, 1);

-- Insert Products
INSERT INTO products (category_id, name, slug, description, short_description, price, compare_price, stock, sku, featured, new_arrival, best_seller, status) VALUES
(7, 'Floral Print Summer Dress', 'floral-print-summer-dress', 'Beautiful floral print summer dress made from breathable cotton fabric. Perfect for casual outings and beach vacations.', 'Lightweight floral summer dress', 49.99, 79.99, 150, 'DRS-FLR-001', 1, 1, 0, 1),
(7, 'Elegant Evening Maxi Dress', 'elegant-evening-maxi-dress', 'Stunning evening maxi dress with lace detailing. Perfect for parties and formal events.', 'Elegant lace maxi dress', 89.99, 129.99, 75, 'DRS-EVE-002', 1, 0, 1, 1),
(8, 'Casual Cotton Crop Top', 'casual-cotton-crop-top', 'Trendy crop top made from 100% organic cotton. Available in multiple colors.', 'Comfortable cotton crop top', 24.99, 39.99, 200, 'TOP-CC-003', 0, 1, 0, 1),
(9, 'High Waist Jeans', 'high-waist-jeans', 'Classic high waist jeans with stretchable denim fabric. Perfect fit for all body types.', 'Stretchy high waist jeans', 59.99, 89.99, 120, 'BTM-HWJ-004', 1, 0, 1, 1),
(10, 'Wool Blend Coat', 'wool-blend-coat', 'Warm wool blend coat for winter. Available in black, camel, and grey.', 'Winter wool blend coat', 149.99, 199.99, 45, 'OUT-WBC-005', 1, 0, 0, 1),
(11, 'Classic Oxford Shirt', 'classic-oxford-shirt', 'Premium cotton oxford shirt for men. Perfect for office and casual wear.', 'Premium oxford shirt', 39.99, 59.99, 180, 'SHT-OX-006', 0, 0, 1, 1),
(12, 'Slim Fit Chinos', 'slim-fit-chinos', 'Comfortable slim fit chinos pants. Elastic waistband for perfect fit.', 'Comfortable slim chinos', 54.99, 79.99, 110, 'PNT-SFC-007', 0, 1, 0, 1),
(13, 'Leather Biker Jacket', 'leather-biker-jacket', 'Genuine leather biker jacket. Timeless style with modern comfort.', 'Genuine leather jacket', 199.99, 299.99, 30, 'JKT-LBJ-008', 1, 0, 1, 1),
(14, 'Princess Party Dress', 'princess-party-dress', 'Beautiful princess style dress for girls. Perfect for birthdays and special occasions.', 'Princess party dress for girls', 44.99, 69.99, 85, 'KID-PPD-009', 1, 1, 0, 1),
(15, 'Boys Casual Hoodie', 'boys-casual-hoodie', 'Soft cotton hoodie for boys. Available in multiple colors and sizes.', 'Comfortable boys hoodie', 34.99, 49.99, 95, 'KID-BCH-010', 0, 0, 0, 1);

-- Insert Product Images
INSERT INTO product_images (product_id, image_url, is_primary, sort_order) VALUES
(1, '/assets/images/products/dress1-main.jpg', 1, 1),
(1, '/assets/images/products/dress1-2.jpg', 0, 2),
(1, '/assets/images/products/dress1-3.jpg', 0, 3),
(2, '/assets/images/products/dress2-main.jpg', 1, 1),
(2, '/assets/images/products/dress2-2.jpg', 0, 2),
(3, '/assets/images/products/top1-main.jpg', 1, 1),
(4, '/assets/images/products/jeans1-main.jpg', 1, 1),
(5, '/assets/images/products/coat1-main.jpg', 1, 1),
(6, '/assets/images/products/shirt1-main.jpg', 1, 1),
(7, '/assets/images/products/chinos1-main.jpg', 1, 1),
(8, '/assets/images/products/jacket1-main.jpg', 1, 1),
(9, '/assets/images/products/girldress1-main.jpg', 1, 1),
(10, '/assets/images/products/boyhoodie1-main.jpg', 1, 1);

-- Insert Product Variations
INSERT INTO product_variations (product_id, variation_name, variation_value, stock, price_adjustment) VALUES
(1, 'size', 'XS', 25, 0),
(1, 'size', 'S', 35, 0),
(1, 'size', 'M', 40, 0),
(1, 'size', 'L', 30, 0),
(1, 'size', 'XL', 20, 0),
(1, 'color', 'Red', 30, 0),
(1, 'color', 'Blue', 40, 0),
(1, 'color', 'Yellow', 35, 0),
(2, 'size', 'S', 20, 0),
(2, 'size', 'M', 25, 0),
(2, 'size', 'L', 20, 0),
(2, 'color', 'Black', 30, 0),
(2, 'color', 'Navy', 25, 0),
(3, 'size', 'XS', 40, 0),
(3, 'size', 'S', 50, 0),
(3, 'size', 'M', 55, 0),
(3, 'size', 'L', 35, 0),
(4, 'size', '26', 25, 0),
(4, 'size', '28', 35, 0),
(4, 'size', '30', 35, 0),
(4, 'size', '32', 25, 0),
(4, 'color', 'Blue', 60, 0),
(4, 'color', 'Black', 60, 0),
(5, 'size', 'S', 10, 0),
(5, 'size', 'M', 15, 0),
(5, 'size', 'L', 12, 0),
(5, 'size', 'XL', 8, 0),
(6, 'size', 'S', 40, 0),
(6, 'size', 'M', 50, 0),
(6, 'size', 'L', 45, 0),
(6, 'size', 'XL', 30, 0),
(6, 'color', 'White', 50, 0),
(6, 'color', 'Blue', 45, 0),
(6, 'color', 'Pink', 40, 0);

-- Insert Coupons
INSERT INTO coupons (code, type, value, min_cart_value, max_discount, expiry_date, usage_limit, used_count, status) VALUES
('WELCOME20', 'percentage', 20, 50, 50, DATE_ADD(NOW(), INTERVAL 30 DAY), 100, 0, 1),
('SAVE10', 'fixed', 10, 30, NULL, DATE_ADD(NOW(), INTERVAL 15 DAY), 50, 0, 1),
('FLASH50', 'percentage', 50, 100, 100, DATE_ADD(NOW(), INTERVAL 7 DAY), 20, 0, 1),
('FREESHIP', 'fixed', 15, 60, NULL, DATE_ADD(NOW(), INTERVAL 45 DAY), 200, 0, 1);

-- Insert Sample Reviews
INSERT INTO reviews (product_id, user_id, rating, title, comment, status) VALUES
(1, 2, 5, 'Amazing dress!', 'The fabric quality is excellent and fit is perfect. Highly recommend!', 'approved'),
(1, 2, 4, 'Good value for money', 'Nice dress but color is slightly different from photos.', 'approved'),
(2, 2, 5, 'Beautiful evening dress', 'Wore this to a wedding and received many compliments.', 'approved'),
(4, 2, 4, 'Great jeans', 'Comfortable and stylish. Will buy again.', 'approved');

-- Insert Sample Wishlist
INSERT INTO wishlists (user_id, product_id) VALUES
(2, 1),
(2, 3),
(2, 6);

-- Insert System Settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'Fashion Store', 'text', 'Website name'),
('site_email', 'support@fashionstore.com', 'email', 'Admin email'),
('site_phone', '+1-234-567-8900', 'text', 'Contact phone'),
('currency_symbol', '$', 'text', 'Currency symbol'),
('currency_code', 'USD', 'text', 'Currency code'),
('tax_rate', '10', 'number', 'Tax percentage'),
('shipping_charge', '10', 'number', 'Standard shipping charge'),
('free_shipping_min', '100', 'number', 'Minimum order for free shipping'),
('cod_enabled', '1', 'boolean', 'Enable Cash on Delivery'),
('stripe_enabled', '1', 'boolean', 'Enable Stripe'),
('paypal_enabled', '1', 'boolean', 'Enable PayPal'),
('stripe_public_key', 'pk_test_xxxxxxxxxxxxx', 'text', 'Stripe publishable key'),
('stripe_secret_key', 'sk_test_xxxxxxxxxxxxx', 'text', 'Stripe secret key'),
('paypal_client_id', 'xxxxxxxxxxxxx', 'text', 'PayPal Client ID'),
('paypal_secret', 'xxxxxxxxxxxxx', 'text', 'PayPal Secret'),
('paypal_mode', 'sandbox', 'text', 'PayPal mode: sandbox or live'),
('smtp_host', 'smtp.gmail.com', 'text', 'SMTP server'),
('smtp_port', '587', 'text', 'SMTP port'),
('smtp_user', 'your-email@gmail.com', 'text', 'SMTP username'),
('smtp_pass', 'your-password', 'password', 'SMTP password'),
('smtp_encryption', 'tls', 'text', 'SMTP encryption');

-- Insert Sample Orders (for testing)
INSERT INTO orders 
(user_id, order_number, total_amount, discount_amount, shipping_charge, tax_amount, grand_total, payment_method, payment_status, order_status, shipping_address, billing_address, created_at) 
VALUES
(2, 'ORD-20260423-0001', 49.99, 0, 10, 5.00, 64.99, 'paypal', 'paid', 'delivered', '123 Main St, New York, NY 10001, USA', '123 Main St, New York, NY 10001, USA', DATE_SUB(NOW(), INTERVAL 15 DAY)),

(2, 'ORD-20260423-0002', 89.99, 10, 10, 8.00, 97.99, 'stripe', 'paid', 'shipped', '123 Main St, New York, NY 10001, USA', '123 Main St, New York, NY 10001, USA', DATE_SUB(NOW(), INTERVAL 7 DAY)),

(2, 'ORD-20260423-0003', 59.99, 0, 0, 6.00, 65.99, 'cod', 'pending', 'processing', '456 Oak Ave, Los Angeles, CA 90001, USA', '456 Oak Ave, Los Angeles, CA 90001, USA', DATE_SUB(NOW(), INTERVAL 2 DAY));
-- Insert Order Items
INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total) VALUES
(1, 1, 'Floral Print Summer Dress', 1, 49.99, 49.99),
(2, 2, 'Elegant Evening Maxi Dress', 1, 89.99, 89.99),
(3, 4, 'High Waist Jeans', 1, 59.99, 59.99);

-- Insert Sample Notifications
INSERT INTO notifications (user_id, type, title, message, is_read) VALUES
(2, 'order', 'Order Confirmed', 'Your order #ORD-20241215-0001 has been confirmed', 1),
(2, 'order', 'Order Shipped', 'Your order #ORD-20241215-0002 has been shipped', 0),
(2, 'promotion', 'Welcome Offer', 'Use code WELCOME20 for 20% off your next purchase', 0);

-- Create indexes for better performance
CREATE INDEX idx_orders_user_date ON orders(user_id, created_at);
CREATE INDEX idx_products_category_status ON products(category_id, status);
CREATE INDEX idx_reviews_product_rating ON reviews(product_id, rating);
CREATE INDEX idx_cart_user_product ON cart(user_id, product_id);

-- ======================================================
-- STORED PROCEDURES
-- ======================================================

DELIMITER //

-- Get product with average rating
CREATE PROCEDURE GetProductWithRating(IN p_product_id INT)
BEGIN
    SELECT p.*, 
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.id = p_product_id
    GROUP BY p.id;
END//

-- Update product stock after order
CREATE PROCEDURE UpdateProductStock(
    IN p_product_id INT,
    IN p_quantity INT,
    IN p_reason VARCHAR(255),
    IN p_admin_id INT
)
BEGIN
    DECLARE old_stock INT;
    
    SELECT stock INTO old_stock FROM products WHERE id = p_product_id;
    
    UPDATE products SET stock = stock - p_quantity WHERE id = p_product_id;
    
    INSERT INTO inventory_logs (product_id, quantity_change, previous_stock, new_stock, reason, created_by)
    VALUES (p_product_id, -p_quantity, old_stock, old_stock - p_quantity, p_reason, p_admin_id);
END//

-- Get sales report
CREATE PROCEDURE GetSalesReport(
    IN p_start_date DATE,
    IN p_end_date DATE,
    IN p_group_by VARCHAR(20)
)
BEGIN
    IF p_group_by = 'daily' THEN
        SELECT DATE(created_at) as date,
               COUNT(*) as order_count,
               SUM(grand_total) as total_sales,
               SUM(discount_amount) as total_discount,
               AVG(grand_total) as avg_order_value
        FROM orders
        WHERE DATE(created_at) BETWEEN p_start_date AND p_end_date
        AND order_status != 'cancelled'
        GROUP BY DATE(created_at)
        ORDER BY date DESC;
    ELSEIF p_group_by = 'monthly' THEN
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
               COUNT(*) as order_count,
               SUM(grand_total) as total_sales
        FROM orders
        WHERE DATE(created_at) BETWEEN p_start_date AND p_end_date
        AND order_status != 'cancelled'
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC;
    END IF;
END//

DELIMITER ;

-- ======================================================
-- TRIGGERS
-- ======================================================

DELIMITER //

-- Update product stock when order item is inserted
CREATE TRIGGER after_order_item_insert
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    UPDATE products 
    SET stock = stock - NEW.quantity 
    WHERE id = NEW.product_id;
    
    INSERT INTO inventory_logs (product_id, quantity_change, previous_stock, new_stock, reason)
    SELECT NEW.product_id, -NEW.quantity, stock, stock - NEW.quantity, 'Order placed'
    FROM products WHERE id = NEW.product_id;
END//

-- Update coupon usage count
CREATE TRIGGER after_coupon_usage
AFTER INSERT ON coupon_usage
FOR EACH ROW
BEGIN
    UPDATE coupons 
    SET used_count = used_count + 1 
    WHERE id = NEW.coupon_id;
END//

DELIMITER ;

-- ======================================================
-- VIEWS for easier reporting
-- ======================================================

CREATE VIEW product_reviews_summary AS
SELECT 
    product_id,
    COUNT(*) as total_reviews,
    AVG(rating) as average_rating,
    COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
    COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
    COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
    COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
    COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
FROM reviews
WHERE status = 'approved'
GROUP BY product_id;

CREATE VIEW order_summary AS
SELECT 
    DATE(created_at) as order_date,
    COUNT(*) as total_orders,
    SUM(grand_total) as revenue,
    SUM(discount_amount) as discounts_given,
    AVG(grand_total) as average_order_value
FROM orders
WHERE order_status != 'cancelled'
GROUP BY DATE(created_at);

-- ======================================================
-- END OF DATABASE SCHEMA
-- ======================================================