<?php
require_once 'includes/config.php';

// Fetch all products with their first image from product_media
try {
    $stmt = $pdo->query("
        SELECT 
            p.id,
            p.name,
            p.slug,
            p.short_description,
            (
                SELECT pm.file_path 
                FROM product_media pm 
                WHERE pm.product_id = p.id 
                ORDER BY pm.id ASC 
                LIMIT 1
            ) as image_path
        FROM products p
        ORDER BY p.name ASC
    ");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Products fetch error: " . $e->getMessage());
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Products - TMR Hardware</title>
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
    <main class="products-page">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>All Products</h1>
            </div>

            <!-- Search and Filter Controls -->
            <div class="products-controls">
                <!-- Search Bar -->
                <div class="search-control">
                    <input 
                        type="search" 
                        id="productSearch" 
                        class="search-input" 
                        placeholder="Search products..." 
                        aria-label="Search products"
                    >
                    <!-- Note: Search functionality will be implemented later -->
                </div>

                <!-- Category Filter -->
                <div class="category-filter">
                    <div class="category-tabs" id="categoryTabs" role="tablist" aria-label="Product categories">
                        <button 
                            class="category-tab active" 
                            data-category="all" 
                            role="tab" 
                            aria-selected="true"
                            aria-controls="products-grid"
                        >
                            All Categories
                        </button>
                        <button 
                            class="category-tab" 
                            data-category="power-tools" 
                            role="tab" 
                            aria-selected="false"
                            aria-controls="products-grid"
                        >
                            Power Tools
                        </button>
                        <button 
                            class="category-tab" 
                            data-category="electrical" 
                            role="tab" 
                            aria-selected="false"
                            aria-controls="products-grid"
                        >
                            Electrical
                        </button>
                        <button 
                            class="category-tab" 
                            data-category="plumbing" 
                            role="tab" 
                            aria-selected="false"
                            aria-controls="products-grid"
                        >
                            Plumbing
                        </button>
                        <button 
                            class="category-tab" 
                            data-category="safety" 
                            role="tab" 
                            aria-selected="false"
                            aria-controls="products-grid"
                        >
                            Safety
                        </button>
                    </div>
                    <!-- Note: Category filtering will be implemented later -->
                </div>
            </div>

            <!-- Products Grid -->
            <div class="products-grid" id="products-grid" role="tabpanel">
                <?php if (empty($products)): ?>
                    <!-- No products message -->
                    <p style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #999;">
                        No products available at this time.
                    </p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <a href="/product.php?slug=<?php echo htmlspecialchars(urlencode($product['slug'])); ?>" class="product-card">
                            <div class="product-card-image">
                                <?php if (!empty($product['image_path'])): ?>
                                    <img src="uploads/products/<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/300x300/1A1A1A/FFFFFF?text=PRODUCT" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="product-card-content">
                                <h3 class="product-card-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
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

