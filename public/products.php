<?php 
include '../includes/header.php';
// require_once '../includes/config.php'; 

$searchQuery = trim($_GET['search'] ?? '');

// Temporary dummy data for design-only mode
$products = [
    [
        'id' => 1,
        'name' => 'Sample Product 1',
        'brand_name' => 'Brand A',
        'image' => 'sample1.jpg'
    ],
    [
        'id' => 2,
        'name' => 'Sample Product 2',
        'brand_name' => 'Brand B',
        'image' => 'sample2.jpg'
    ],
    [
        'id' => 3,
        'name' => 'Sample Product 3',
        'brand_name' => 'Brand A',
        'image' => 'sample3.jpg'
    ],
    [
        'id' => 4,
        'name' => 'Sample Product 4',
        'brand_name' => 'Brand C',
        'image' => 'sample4.jpg'
    ]
];

// Filter products by search query if provided
if (!empty($searchQuery)) {
    $products = array_filter($products, function($product) use ($searchQuery) {
        return stripos($product['name'], $searchQuery) !== false;
    });
    $products = array_values($products); // Re-index array
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Products</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .search-form { margin: 20px 0; }
        .search-form input { padding: 8px; width: 300px; }
        .search-form button { padding: 8px 15px; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin: 20px 0; }
        .product-card { border: 1px solid #ddd; padding: 15px; text-align: center; }
        .product-card img { max-width: 100%; height: 200px; object-fit: contain; margin-bottom: 10px; }
        .product-card h3 { margin: 10px 0 5px 0; }
        .product-card .brand { color: #666; margin-bottom: 10px; }
        .product-card a { display: inline-block; margin-top: 10px; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; }
        .product-card a:hover { background: #0056b3; }
        .no-results { margin: 20px 0; color: #666; }
    </style>
</head>
<body>
    <h1>Products</h1>
    
    <form method="GET" class="search-form">
        <input type="text" name="search" placeholder="Search products by name..." value="<?php echo htmlspecialchars($searchQuery); ?>">
        <button type="submit">Search</button>
        <?php if (!empty($searchQuery)): ?>
            <a href="products.php">Clear</a>
        <?php endif; ?>
    </form>
    
    <?php if (empty($products)): ?>
        <p class="no-results"><?php echo !empty($searchQuery) ? 'No products found matching your search.' : 'No products available.'; ?></p>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card fade-in">
                    <?php if (!empty($product['image'])): ?>
                        <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <div style="height: 200px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999;">
                            No Image
                        </div>
                    <?php endif; ?>
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p class="brand"><?php echo htmlspecialchars($product['brand_name'] ?? 'No Brand'); ?></p>
                    <a href="product.php?id=<?php echo $product['id']; ?>">View Details</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php include '../includes/footer.php'; ?>
