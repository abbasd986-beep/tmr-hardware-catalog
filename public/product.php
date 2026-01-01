<?php 
include '../includes/header.php';
require_once '../includes/config.php';

$productId = (int)($_GET['id'] ?? 0);
$product = null;

if ($productId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT p.id, p.name, p.category, p.short_description, p.image, b.name as brand_name 
                              FROM products p 
                              LEFT JOIN brands b ON p.brand_id = b.id 
                              WHERE p.id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Product fetch error: " . $e->getMessage());
    }
}

if (!$product) {
    header('Location: products.php');
    exit();
}

// Prepare WhatsApp message
$whatsappMessage = urlencode("Hello, I'm interested in: " . $product['name']);
$whatsappLink = "https://wa.me/?text=" . $whatsappMessage;
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($product['name']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; max-width: 1200px; }
        .product-container { display: flex; gap: 30px; margin: 20px 0; }
        .product-image { flex: 1; }
        .product-image img { max-width: 100%; height: auto; }
        .product-details { flex: 1; }
        .product-details h1 { margin-top: 0; }
        .brand { color: #666; font-size: 1.1em; margin: 10px 0; }
        .category { color: #999; margin: 10px 0; }
        .description { margin: 20px 0; line-height: 1.6; }
        .whatsapp-btn { display: inline-block; margin-top: 20px; padding: 12px 24px; background: #25D366; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .whatsapp-btn:hover { background: #20BA5A; }
        .back-link { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="back-link">
        <a href="products.php">← Back to Products</a>
    </div>
    
    <div class="product-container">
        <div class="product-image">
            <?php if (!empty($product['image'])): ?>
                <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>">
            <?php else: ?>
                <div style="height: 400px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999;">
                    No Image Available
                </div>
            <?php endif; ?>
        </div>
        
        <div class="product-details">
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            <p class="brand"><strong>Brand:</strong> <?php echo htmlspecialchars($product['brand_name'] ?? 'No Brand'); ?></p>
            <?php if (!empty($product['category'])): ?>
                <p class="category"><strong>Category:</strong> <?php echo htmlspecialchars($product['category']); ?></p>
            <?php endif; ?>
            <?php if (!empty($product['short_description'])): ?>
                <div class="description">
                    <strong>Description:</strong><br>
                    <?php echo nl2br(htmlspecialchars($product['short_description'])); ?>
                </div>
            <?php endif; ?>
            <a href="<?php echo $whatsappLink; ?>" target="_blank" class="whatsapp-btn">
                📱 Inquire via WhatsApp
            </a>
        </div>
    </div>
<?php include '../includes/footer.php'; ?>
