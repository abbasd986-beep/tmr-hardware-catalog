<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login, redirect to login.php if not logged in
requireAdminLogin('login.php');

$page_title = 'Dashboard';

// Get admin name from session
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// Get statistics (placeholder for now)
$stats = [
    'total_brands' => 0,
    'total_products' => 0,
    'total_categories' => 0,
    'total_enquiries' => 0,
];

try {
    // Get total brands count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM brands");
    $stats['total_brands'] = $stmt->fetch()['count'] ?? 0;
    
    // Get total products count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $stats['total_products'] = $stmt->fetch()['count'] ?? 0;
    
    // Get total enquiries count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM enquiries");
    $stats['total_enquiries'] = $stmt->fetch()['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header">
        <h2>Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</h2>
    </div>
    <div class="admin-card-body">
        <p>This is your admin dashboard. Use the sidebar to navigate to different sections.</p>
    </div>
</div>

<!-- Statistics Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    <div class="admin-card" style="border-left: 4px solid var(--admin-primary);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Total Brands</p>
                <h3 style="font-size: 2rem; font-weight: 700; color: var(--admin-text);"><?php echo $stats['total_brands']; ?></h3>
            </div>
            <div style="font-size: 2.5rem; opacity: 0.2;">🏷️</div>
        </div>
    </div>
    
    <div class="admin-card" style="border-left: 4px solid var(--admin-secondary);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Total Products</p>
                <h3 style="font-size: 2rem; font-weight: 700; color: var(--admin-text);"><?php echo $stats['total_products']; ?></h3>
            </div>
            <div style="font-size: 2.5rem; opacity: 0.2;">📦</div>
        </div>
    </div>
    
    <div class="admin-card" style="border-left: 4px solid var(--admin-info);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Categories</p>
                <h3 style="font-size: 2rem; font-weight: 700; color: var(--admin-text);"><?php echo $stats['total_categories']; ?></h3>
            </div>
            <div style="font-size: 2.5rem; opacity: 0.2;">📁</div>
        </div>
    </div>
    
    <div class="admin-card" style="border-left: 4px solid var(--admin-success);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <p style="color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Enquiries</p>
                <h3 style="font-size: 2rem; font-weight: 700; color: var(--admin-text);"><?php echo $stats['total_enquiries']; ?></h3>
            </div>
            <div style="font-size: 2.5rem; opacity: 0.2;">✉️</div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quick Actions</h2>
    </div>
    <div class="admin-card-body">
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <a href="brands.php" class="btn btn-primary">Manage Brands</a>
            <a href="products.php" class="btn btn-secondary">Manage Products</a>
            <a href="categories.php" class="btn btn-info">Manage Categories</a>
            <a href="enquiries.php" class="btn btn-success">View Enquiries</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
