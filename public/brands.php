<?php 
include '../includes/header.php';
require_once '../includes/config.php';

$brands = [];

try {
    $stmt = $pdo->query("SELECT id, name, logo FROM brands ORDER BY name ASC");
    $brands = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Brands fetch error: " . $e->getMessage());
    $brands = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Brands</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .brands-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 30px; margin: 20px 0; }
        .brand-card { text-align: center; }
        .brand-card a { text-decoration: none; color: inherit; display: block; }
        .brand-card img { max-width: 100%; max-height: 150px; object-fit: contain; margin-bottom: 10px; }
        .brand-card h3 { margin: 10px 0; color: #333; }
        .brand-card:hover h3 { color: #007bff; }
        .no-brands { margin: 20px 0; color: #666; }
    </style>
</head>
<body>
    <h1>Brands</h1>
    
    <?php if (empty($brands)): ?>
        <p class="no-brands">No brands available.</p>
    <?php else: ?>
        <div class="brands-grid">
            <?php foreach ($brands as $brand): ?>
                <div class="brand-card fade-in">
                    <a href="brand.php?id=<?php echo $brand['id']; ?>">
                        <?php if (!empty($brand['logo'])): ?>
                            <img src="../uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                                 alt="<?php echo htmlspecialchars($brand['name']); ?>">
                        <?php else: ?>
                            <div style="height: 150px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; color: #999; margin-bottom: 10px;">
                                No Logo
                            </div>
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($brand['name']); ?></h3>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php include '../includes/footer.php'; ?>
