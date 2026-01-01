<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Products Management';

$message = '';
$error = '';

// Handle query parameters for messages
if (isset($_GET['message'])) {
    $message = $_GET['message'];
}
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id > 0) {
        try {
            // Get product media before deleting
            $stmt = $pdo->prepare("SELECT file_path FROM product_media WHERE product_id = ?");
            $stmt->execute([$id]);
            $mediaFiles = $stmt->fetchAll();
            
            // Delete product (cascade should handle related records, but we'll clean up manually)
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            
            // Delete media files
            foreach ($mediaFiles as $media) {
                if (!empty($media['file_path'])) {
                    $filePath = '../uploads/products/' . $media['file_path'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
            }
            
            $message = 'Product deleted successfully.';
        } catch (PDOException $e) {
            error_log("Product delete error: " . $e->getMessage());
            $error = 'Failed to delete product. Please try again.';
        }
    }
}

// Fetch all products with brands and categories
try {
    $stmt = $pdo->query("
        SELECT 
            p.id, 
            p.name, 
            p.slug, 
            p.created_at
        FROM products p
        ORDER BY p.created_at DESC
    ");
    $products = $stmt->fetchAll();
    
    // Fetch brands and categories for each product
    foreach ($products as &$product) {
        // Get brands
        $stmt = $pdo->prepare("
            SELECT b.id, b.name 
            FROM product_brands pb
            INNER JOIN brands b ON pb.brand_id = b.id
            WHERE pb.product_id = ?
        ");
        $stmt->execute([$product['id']]);
        $product['brands'] = $stmt->fetchAll();
        
        // Get categories
        $stmt = $pdo->prepare("
            SELECT c.id, c.name 
            FROM product_categories pc
            INNER JOIN categories c ON pc.category_id = c.id
            WHERE pc.product_id = ?
        ");
        $stmt->execute([$product['id']]);
        $product['categories'] = $stmt->fetchAll();
    }
    unset($product);
} catch (PDOException $e) {
    error_log("Products fetch error: " . $e->getMessage());
    $products = [];
    if (empty($error)) {
        $error = 'Failed to load products.';
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Products Management</h2>
        <a href="product-create.php" class="btn btn-primary">➕ Add New Product</a>
    </div>
</div>

<?php if ($message): ?>
    <div class="admin-card" style="background-color: #d1fae5; border-left: 4px solid var(--admin-success);">
        <p style="color: #065f46; margin: 0;"><?php echo htmlspecialchars($message); ?></p>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="admin-card" style="background-color: #fee2e2; border-left: 4px solid var(--admin-danger);">
        <p style="color: #991b1b; margin: 0;"><?php echo htmlspecialchars($error); ?></p>
    </div>
<?php endif; ?>

<?php if (empty($products)): ?>
    <div class="admin-card">
        <div class="admin-card-body" style="text-align: center; padding: 3rem;">
            <p style="font-size: 1.125rem; color: var(--admin-text-light); margin-bottom: 1.5rem;">No products found.</p>
            <a href="product-create.php" class="btn btn-primary">Create Your First Product</a>
        </div>
    </div>
<?php else: ?>
    <div class="admin-card">
        <div class="admin-card-body" style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--admin-border);">
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">ID</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Name</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Slug</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Brands</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Categories</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Created</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr style="border-bottom: 1px solid var(--admin-border);">
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($product['id']); ?></td>
                            <td style="padding: 0.75rem; font-weight: 500;"><?php echo htmlspecialchars($product['name']); ?></td>
                            <td style="padding: 0.75rem;">
                                <code style="background-color: var(--admin-bg); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem;">
                                    <?php echo htmlspecialchars($product['slug'] ?? 'N/A'); ?>
                                </code>
                            </td>
                            <td style="padding: 0.75rem;">
                                <?php if (!empty($product['brands'])): ?>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                        <?php foreach ($product['brands'] as $brand): ?>
                                            <span style="background-color: #e0e7ff; color: #4338ca; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 500;">
                                                <?php echo htmlspecialchars($brand['name']); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light); font-style: italic;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.75rem;">
                                <?php if (!empty($product['categories'])): ?>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                        <?php foreach ($product['categories'] as $category): ?>
                                            <span style="background-color: #fce7f3; color: #9f1239; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 500;">
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light); font-style: italic;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.75rem; color: var(--admin-text-light); font-size: 0.875rem;">
                                <?php echo date('M d, Y', strtotime($product['created_at'])); ?>
                            </td>
                            <td style="padding: 0.75rem;">
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="product-edit.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.875rem;">✏️ Edit</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product? This action cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.875rem;">🗑️ Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
