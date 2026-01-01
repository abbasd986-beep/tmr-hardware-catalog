<?php
require_once 'includes/config.php';

// Fetch all brands from database
try {
    $stmt = $pdo->query("SELECT name, slug, logo, description FROM brands ORDER BY name ASC");
    $brands = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Brands fetch error: " . $e->getMessage());
    $brands = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Brands - TMR Hardware</title>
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
                    <li><a href="brands.php" class="nav-link">Brands</a></li>
                    <li><a href="products.html" class="nav-link">Products</a></li>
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
            <!-- Page Header -->
            <div class="page-header">
                <h1>Our Brands</h1>
            </div>

            <!-- Brands Grid -->
            <div class="brands-grid">
                <?php foreach ($brands as $brand): ?>
                    <a href="/brand.php?slug=<?php echo htmlspecialchars(urlencode($brand['slug'])); ?>" class="brand-logo-item fade-in">
                        <?php if (!empty($brand['logo'])): ?>
                            <img src="uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                                 alt="<?php echo htmlspecialchars($brand['name']); ?>" 
                                 class="brand-logo">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/200x120/1A1A1A/FFFFFF?text=<?php echo urlencode($brand['name']); ?>" 
                                 alt="<?php echo htmlspecialchars($brand['name']); ?>" 
                                 class="brand-logo">
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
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
                        <li><a href="brands.php" class="footer-link">Brands</a></li>
                        <li><a href="public/products.php" class="footer-link">Products</a></li>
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

