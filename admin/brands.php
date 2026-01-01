<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Brands Management';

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
            // Get logo filename before deleting
            $stmt = $pdo->prepare("SELECT logo FROM brands WHERE id = ?");
            $stmt->execute([$id]);
            $brand = $stmt->fetch();
            
            if ($brand) {
                // Delete from database
                $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
                $stmt->execute([$id]);
                
                // Delete logo file
                if (!empty($brand['logo'])) {
                    $logoPath = '../uploads/brands/' . $brand['logo'];
                    if (file_exists($logoPath)) {
                        unlink($logoPath);
                    }
                }
                
                $message = 'Brand deleted successfully.';
            } else {
                $error = 'Brand not found.';
            }
        } catch (PDOException $e) {
            error_log("Brand delete error: " . $e->getMessage());
            $error = 'Failed to delete brand. Please try again.';
        }
    }
}

// Fetch all brands
try {
    $stmt = $pdo->query("SELECT id, name, slug, logo, description, meta_title, meta_description FROM brands ORDER BY name ASC");
    $brands = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Brands fetch error: " . $e->getMessage());
    $brands = [];
    if (empty($error)) {
        $error = 'Failed to load brands.';
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Brands Management</h2>
        <a href="brand-create.php" class="btn btn-primary">➕ Add New Brand</a>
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

<?php if (empty($brands)): ?>
    <div class="admin-card">
        <div class="admin-card-body" style="text-align: center; padding: 3rem;">
            <p style="font-size: 1.125rem; color: var(--admin-text-light); margin-bottom: 1.5rem;">No brands found.</p>
            <a href="brand-create.php" class="btn btn-primary">Create Your First Brand</a>
        </div>
    </div>
<?php else: ?>
    <!-- Brands Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
        <?php foreach ($brands as $brand): ?>
            <div class="admin-card" style="transition: transform 0.2s, box-shadow 0.2s;">
                <div style="display: flex; flex-direction: column; height: 100%;">
                    <!-- Brand Logo -->
                    <div style="text-align: center; margin-bottom: 1rem; padding: 1rem; background-color: var(--admin-bg); border-radius: 8px;">
                        <?php if (!empty($brand['logo'])): ?>
                            <img src="../uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                                 alt="<?php echo htmlspecialchars($brand['name']); ?>"
                                 style="max-width: 150px; max-height: 100px; object-fit: contain;">
                        <?php else: ?>
                            <div style="width: 150px; height: 100px; background-color: var(--admin-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--admin-text-light);">
                                No Logo
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Brand Info -->
                    <div style="flex: 1;">
                        <h3 style="font-size: 1.25rem; font-weight: 600; color: var(--admin-text); margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($brand['name']); ?>
                        </h3>
                        
                        <?php if (!empty($brand['slug'])): ?>
                            <p style="font-size: 0.875rem; color: var(--admin-text-light); margin-bottom: 0.5rem;">
                                <strong>Slug:</strong> <code style="background-color: var(--admin-bg); padding: 0.25rem 0.5rem; border-radius: 4px;"><?php echo htmlspecialchars($brand['slug']); ?></code>
                            </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($brand['description'])): ?>
                            <p style="font-size: 0.875rem; color: var(--admin-text-light); margin-bottom: 1rem; line-height: 1.5;">
                                <?php echo htmlspecialchars(mb_substr($brand['description'], 0, 100)) . (mb_strlen($brand['description']) > 100 ? '...' : ''); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Actions -->
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--admin-border);">
                        <a href="brand-edit.php?id=<?php echo $brand['id']; ?>" class="btn btn-secondary" style="flex: 1; text-align: center;">✏️ Edit</a>
                        <form method="POST" style="flex: 1; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this brand? This action cannot be undone.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $brand['id']; ?>">
                            <button type="submit" class="btn btn-danger" style="width: 100%;">🗑️ Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Alternative Table View (commented out, can be enabled if preferred) -->
    <!--
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>All Brands (Table View)</h2>
        </div>
        <div class="admin-card-body" style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--admin-border);">
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">ID</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Logo</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Name</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Slug</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($brands as $brand): ?>
                        <tr style="border-bottom: 1px solid var(--admin-border);">
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($brand['id']); ?></td>
                            <td style="padding: 0.75rem;">
                                <?php if (!empty($brand['logo'])): ?>
                                    <img src="../uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                                         alt="<?php echo htmlspecialchars($brand['name']); ?>"
                                         style="max-width: 60px; max-height: 60px; object-fit: contain;">
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light);">No logo</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.75rem; font-weight: 500;"><?php echo htmlspecialchars($brand['name']); ?></td>
                            <td style="padding: 0.75rem;">
                                <code style="background-color: var(--admin-bg); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem;">
                                    <?php echo htmlspecialchars($brand['slug'] ?? 'N/A'); ?>
                                </code>
                            </td>
                            <td style="padding: 0.75rem;">
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="brand-edit.php?id=<?php echo $brand['id']; ?>" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.875rem;">Edit</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this brand?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $brand['id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.875rem;">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    -->
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
