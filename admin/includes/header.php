<?php
// Start secure session
require_once '../includes/auth.php';
startSecureSession();

// Get current page name for active navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Admin Panel'; ?> - TMR Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    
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
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="admin-sidebar-header">
                <h2>TMR Admin</h2>
            </div>
            <nav class="admin-sidebar-nav">
                <a href="dashboard.php" class="admin-nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <i>📊</i> Dashboard
                </a>
                <a href="brands.php" class="admin-nav-item <?php echo $current_page === 'brands.php' ? 'active' : ''; ?>">
                    <i>🏷️</i> Brands
                </a>
                <a href="categories.php" class="admin-nav-item <?php echo $current_page === 'categories.php' ? 'active' : ''; ?>">
                    <i>📁</i> Categories
                </a>
                <a href="products.php" class="admin-nav-item <?php echo $current_page === 'products.php' ? 'active' : ''; ?>">
                    <i>📦</i> Products
                </a>
                <a href="enquiries.php" class="admin-nav-item <?php echo $current_page === 'enquiries.php' ? 'active' : ''; ?>">
                    <i>✉️</i> Enquiries
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle sidebar">☰</button>
                    <h1><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard'; ?></h1>
                </div>
                <div class="admin-user-info">
                    <?php
                    if (isset($_SESSION['admin_name'])) {
                        echo '<span class="admin-user-name">' . htmlspecialchars($_SESSION['admin_name']) . '</span>';
                    }
                    ?>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
            </header>

