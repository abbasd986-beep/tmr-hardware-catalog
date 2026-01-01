<?php
require_once 'includes/config.php';

// Get slug from query parameter
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$product = null;
$productImage = null;

// Fetch product by slug
if (!empty($slug)) {
    try {
        // Fetch product details
        $stmt = $pdo->prepare("
            SELECT 
                id,
                name,
                slug,
                short_description,
                meta_title,
                meta_description
            FROM products
            WHERE slug = ?
        ");
        $stmt->execute([$slug]);
        $product = $stmt->fetch();
        
        // Fetch primary image (first image found)
        if ($product) {
            $stmt = $pdo->prepare("
                SELECT file_path
                FROM product_media
                WHERE product_id = ? AND media_type = 'image'
                ORDER BY id ASC
                LIMIT 1
            ");
            $stmt->execute([$product['id']]);
            $imageResult = $stmt->fetch();
            $productImage = $imageResult ? $imageResult['file_path'] : null;
        }
    } catch (PDOException $e) {
        error_log("Product fetch error: " . $e->getMessage());
        $product = null;
    }
}

// Set SEO meta tags
$pageTitle = $product ? ($product['meta_title'] ?: $product['name'] . ' - TMR Hardware') : 'Product Not Found - TMR Hardware';
$metaDescription = $product ? ($product['meta_description'] ?: $product['short_description'] ?: '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <?php if (!empty($metaDescription)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- GA4 START -->
    <!-- Google Analytics 4 (GA4) Tracking Code -->
    <!-- Replace G-XXXXXXXXXX with your actual GA4 Measurement ID -->
    <!--
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-XXXXXXXXXX');
    </script>
    -->
    <!-- GA4 END -->
    
    <!-- META PIXEL START -->
    <!-- Meta Pixel (Facebook Pixel) Tracking Code -->
    <!-- Replace YOUR_PIXEL_ID with your actual Meta Pixel ID -->
    <!--
    <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
        n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t,s)}(window, document,'script',
        'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', 'YOUR_PIXEL_ID');
        fbq('track', 'PageView');
    </script>
    <noscript>
        <img height="1" width="1" style="display:none"
        src="https://www.facebook.com/tr?id=YOUR_PIXEL_ID&ev=PageView&noscript=1"/>
    </noscript>
    -->
    <!-- META PIXEL END -->
</head>
<body>
    <!-- Header Navigation -->
    <header class="main-header" id="mainHeader">
        <div class="header-container">
            <a href="index.html" class="header-logo">
                <img src="https://via.placeholder.com/150x50/FFFFFF/C41E3A?text=LOGO" alt="TMR Hardware Logo" class="logo-img">
            </a>
            <nav class="header-nav" id="headerNav">
                <ul class="nav-list">
                    <li><a href="brands.html" class="nav-link">Brands</a></li>
                    <li><a href="products.php" class="nav-link">Products</a></li>
                    <li><a href="about.html" class="nav-link">About Us</a></li>
                    <li><a href="contact.html" class="nav-link">Contact Us</a></li>
                    <li class="mobile-cta-wrapper"><a href="#quote" class="btn-cta-mobile">Get a Quote</a></li>
                </ul>
            </nav>
            <a href="#quote" class="btn-cta desktop-cta">Get a Quote</a>
            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle navigation menu">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="container">
            <?php if ($product): ?>
                <!-- Product Found -->
                <div class="product-detail">
                    <!-- Product Image -->
                    <div class="product-detail-image">
                        <?php if (!empty($productImage)): ?>
                            <img src="uploads/products/<?php echo htmlspecialchars($productImage); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/600x600/1A1A1A/FFFFFF?text=PRODUCT" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php endif; ?>
                    </div>
                    
                    <!-- Product Details -->
                    <div class="product-detail-info">
                        <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <?php if (!empty($product['short_description'])): ?>
                            <div class="description">
                                <?php echo nl2br(htmlspecialchars($product['short_description'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- Product Not Found -->
                <div style="text-align: center; padding: 4rem 2rem; max-width: 600px; margin: 0 auto;">
                    <h1 style="margin-bottom: 1rem;">Product Not Found</h1>
                    <p style="margin-bottom: 2rem; color: var(--color-text-light);">The product you're looking for doesn't exist or has been removed.</p>
                    <a href="products.php" class="btn btn-primary" style="display: inline-block; padding: 0.875rem 2rem; text-decoration: none;">View All Products</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section footer-brand">
                    <a href="index.html" class="footer-logo">
                        <img src="https://via.placeholder.com/150x50/FFFFFF/C41E3A?text=LOGO" alt="TMR Hardware Logo" class="footer-logo-img">
                    </a>
                    <p class="footer-description">Industrial-grade hardware solutions built for professionals</p>
                </div>
                <div class="footer-section footer-nav">
                    <h4 class="footer-heading">Quick Links</h4>
                    <ul class="footer-nav-list">
                        <li><a href="public/brands.php" class="footer-link">Brands</a></li>
                        <li><a href="products.php" class="footer-link">Products</a></li>
                        <li><a href="about.html" class="footer-link">About Us</a></li>
                        <li><a href="contact.html" class="footer-link">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-section footer-contact">
                    <h4 class="footer-heading">Contact</h4>
                    <ul class="footer-contact-list">
                        <li>
                            <span class="contact-label">Phone:</span>
                            <a href="tel:+1234567890" class="footer-link">+1 (234) 567-890</a>
                        </li>
                        <li>
                            <span class="contact-label">WhatsApp:</span>
                            <a href="https://wa.me/1234567890" class="footer-link">+1 (234) 567-890</a>
                        </li>
                        <li>
                            <span class="contact-label">Email:</span>
                            <a href="mailto:info@tmrhardware.com" class="footer-link">info@tmrhardware.com</a>
                        </li>
                        <li>
                            <span class="contact-label">Location:</span>
                            <span class="footer-text">123 Industrial Ave, City, State 12345</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="footer-copyright">&copy; 2024 TMR Hardware. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/header.js"></script>
    <script src="assets/js/animate.js"></script>
</body>
</html>

