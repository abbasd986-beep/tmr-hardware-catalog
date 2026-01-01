<?php 
include '../includes/header.php';
require_once '../includes/config.php';

$brandId = (int)($_GET['id'] ?? 0);
$brand = null;
$products = [];

if ($brandId > 0) {
    try {
        // Fetch brand details
        $stmt = $pdo->prepare("SELECT id, name, logo FROM brands WHERE id = ?");
        $stmt->execute([$brandId]);
        $brand = $stmt->fetch();
        
        if ($brand) {
            // Fetch products for this brand
            $stmt = $pdo->prepare("SELECT id, name, image FROM products WHERE brand_id = ? ORDER BY name ASC");
            $stmt->execute([$brandId]);
            $products = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log("Brand fetch error: " . $e->getMessage());
    }
}

if (!$brand) {
    header('Location: brands.php');
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($brand['name']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .back-link { margin-bottom: 20px; }
        .brand-header { text-align: center; margin: 30px 0; }
        .brand-header img { max-width: 200px; max-height: 150px; object-fit: contain; margin-bottom: 15px; }
        .brand-header h1 { margin: 10px 0; }
        .products-section { margin-top: 40px; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin: 20px 0; }
        .product-card { border: 1px solid #ddd; padding: 15px; text-align: center; }
        .product-card img { max-width: 100%; height: 200px; object-fit: contain; margin-bottom: 10px; }
        .product-card h3 { margin: 10px 0 5px 0; }
        .product-card a { display: inline-block; margin-top: 10px; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; }
        .product-card a:hover { background: #0056b3; }
        .no-products { margin: 20px 0; color: #666; text-align: center; }
    </style>
</head>
<body>
    <div class="back-link">
        <a href="brands.php">← Back to Brands</a>
    </div>
    
    <div class="brand-header">
        <?php if (!empty($brand['logo'])): ?>
            <img src="../uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                 alt="<?php echo htmlspecialchars($brand['name']); ?>">
        <?php endif; ?>
        <h1><?php echo htmlspecialchars($brand['name']); ?></h1>
    </div>
    
    <div class="products-section">
        <h2>Products</h2>
        <?php if (empty($products)): ?>
            <p class="no-products">No products available for this brand.</p>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <?php if (!empty($product['image'])): ?>
                            <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div style="height: 200px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999;">
                                No Image
                            </div>
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                        <a href="product.php?id=<?php echo $product['id']; ?>">View Details</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php include '../includes/footer.php'; ?>
