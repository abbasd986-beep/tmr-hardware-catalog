<?php
require_once 'includes/config.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Basic validation
    if (empty($name) || empty($email) || empty($phone) || empty($message)) {
        $error_message = 'Please fill in all required fields.';
    } else {
        // Save enquiry to database
        try {
            $stmt = $pdo->prepare("
                INSERT INTO enquiries (name, email, phone, message, status, created_at) 
                VALUES (?, ?, ?, ?, 'new', NOW())
            ");
            $stmt->execute([$name, $email, $phone, $message]);
            
            // Redirect with success message
            header('Location: contact.php?success=1');
            exit();
        } catch (PDOException $e) {
            error_log("Enquiry save error: " . $e->getMessage());
            $error_message = 'Sorry, there was an error submitting your enquiry. Please try again.';
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Thank you, we'll get back to you.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - TMR Hardware</title>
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
                    <li><a href="products.html" class="nav-link">Products</a></li>
                    <li><a href="about.html" class="nav-link">About Us</a></li>
                    <li><a href="contact.php" class="nav-link">Contact Us</a></li>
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
    <main class="contact-page">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Contact Us</h1>
            </div>

            <!-- Success Message -->
            <?php if ($success_message): ?>
                <div style="background-color: #d1fae5; border: 1px solid #10b981; border-radius: 8px; padding: 1rem; margin-bottom: 2rem; color: #065f46;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if ($error_message): ?>
                <div style="background-color: #fee2e2; border: 1px solid #ef4444; border-radius: 8px; padding: 1rem; margin-bottom: 2rem; color: #991b1b;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Get in Touch Section -->
            <section class="contact-section">
                <h2 class="section-title">Get in Touch</h2>
                <p class="section-content">
                    We welcome wholesale and trade enquiries. Get in touch with us to discuss your hardware requirements and discover how we can support your business.
                </p>
            </section>

            <!-- Contact Details Section -->
            <section class="contact-section">
                <h2 class="section-title">Contact Details</h2>
                <div class="contact-details">
                    <div class="contact-detail-item">
                        <span class="contact-detail-label">Business Name:</span>
                        <span class="contact-detail-value">TMR</span>
                    </div>
                    <div class="contact-detail-item">
                        <span class="contact-detail-label">Location:</span>
                        <span class="contact-detail-value">City, Country</span>
                    </div>
                    <div class="contact-detail-item">
                        <span class="contact-detail-label">Phone / WhatsApp:</span>
                        <span class="contact-detail-value">+1 (234) 567-890</span>
                    </div>
                    <div class="contact-detail-item">
                        <span class="contact-detail-label">Email:</span>
                        <a href="mailto:info@tmrhardware.com" class="contact-detail-value">info@tmrhardware.com</a>
                    </div>
                </div>
            </section>

            <!-- Enquiry Form Section -->
            <section class="contact-section">
                <h2 class="section-title">Enquiry Form</h2>
                <form class="contact-form" id="contactForm" method="POST" action="contact.php">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="6" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </section>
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
                        <li><a href="public/products.php" class="footer-link">Products</a></li>
                        <li><a href="about.html" class="footer-link">About Us</a></li>
                        <li><a href="contact.php" class="footer-link">Contact Us</a></li>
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
</body>
</html>

