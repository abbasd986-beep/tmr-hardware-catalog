<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Categories Management';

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
            // Check if category has children
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM categories WHERE parent_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] > 0) {
                $error = 'Cannot delete category. It has child categories. Please delete or reassign child categories first.';
            } else {
                // Delete from database
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                
                $message = 'Category deleted successfully.';
            }
        } catch (PDOException $e) {
            error_log("Category delete error: " . $e->getMessage());
            $error = 'Failed to delete category. Please try again.';
        }
    }
}

// Fetch all categories with parent information
try {
    $stmt = $pdo->query("
        SELECT 
            c.id, 
            c.name, 
            c.slug, 
            c.parent_id,
            p.name as parent_name
        FROM categories c
        LEFT JOIN categories p ON c.parent_id = p.id
        ORDER BY c.parent_id ASC, c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Categories fetch error: " . $e->getMessage());
    $categories = [];
    if (empty($error)) {
        $error = 'Failed to load categories.';
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Categories Management</h2>
        <a href="category-create.php" class="btn btn-primary">➕ Add New Category</a>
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

<?php if (empty($categories)): ?>
    <div class="admin-card">
        <div class="admin-card-body" style="text-align: center; padding: 3rem;">
            <p style="font-size: 1.125rem; color: var(--admin-text-light); margin-bottom: 1.5rem;">No categories found.</p>
            <a href="category-create.php" class="btn btn-primary">Create Your First Category</a>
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
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Parent Category</th>
                        <th style="padding: 0.75rem; text-align: left; font-weight: 600; color: var(--admin-text);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr style="border-bottom: 1px solid var(--admin-border);">
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($category['id']); ?></td>
                            <td style="padding: 0.75rem; font-weight: 500;"><?php echo htmlspecialchars($category['name']); ?></td>
                            <td style="padding: 0.75rem;">
                                <code style="background-color: var(--admin-bg); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem;">
                                    <?php echo htmlspecialchars($category['slug'] ?? 'N/A'); ?>
                                </code>
                            </td>
                            <td style="padding: 0.75rem;">
                                <?php if (!empty($category['parent_name'])): ?>
                                    <span style="color: var(--admin-text-light);"><?php echo htmlspecialchars($category['parent_name']); ?></span>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light); font-style: italic;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.75rem;">
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="category-edit.php?id=<?php echo $category['id']; ?>" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.875rem;">✏️ Edit</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this category? This action cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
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

