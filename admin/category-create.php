<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Create New Category';

$message = '';
$error = '';

/**
 * Generate URL-friendly slug from string
 */
function generateSlug($string) {
    // Convert to lowercase
    $string = mb_strtolower($string, 'UTF-8');
    
    // Replace spaces and underscores with hyphens
    $string = preg_replace('/[\s_]+/', '-', $string);
    
    // Remove special characters except hyphens
    $string = preg_replace('/[^a-z0-9\-]/', '', $string);
    
    // Remove multiple consecutive hyphens
    $string = preg_replace('/-+/', '-', $string);
    
    // Trim hyphens from start and end
    $string = trim($string, '-');
    
    return $string;
}

// Fetch all categories for parent dropdown
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $parentCategories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Parent categories fetch error: " . $e->getMessage());
    $parentCategories = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int)$_POST['parent_id'] : null;
    
    // Auto-generate slug if empty
    if (empty($slug) && !empty($name)) {
        $slug = generateSlug($name);
    }
    
    // Validate slug format
    if (!empty($slug)) {
        $slug = generateSlug($slug); // Clean the slug
    }
    
    if (empty($name)) {
        $error = 'Category name is required.';
    } elseif (empty($slug)) {
        $error = 'Slug is required. Please enter a valid slug.';
    } else {
        // Check if slug already exists
        try {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                $error = 'A category with this slug already exists. Please use a different slug.';
            }
        } catch (PDOException $e) {
            error_log("Slug check error: " . $e->getMessage());
        }
        
        // Validate parent_id if provided
        if (empty($error) && $parentId !== null) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
                $stmt->execute([$parentId]);
                if (!$stmt->fetch()) {
                    $error = 'Selected parent category does not exist.';
                }
            } catch (PDOException $e) {
                error_log("Parent category validation error: " . $e->getMessage());
                $error = 'Failed to validate parent category.';
            }
        }
        
        // Prevent category from being its own parent (shouldn't happen, but just in case)
        if (empty($error) && $parentId !== null && $parentId > 0) {
            // This check is more relevant for edit, but included for consistency
        }
        
        // Insert into database if no errors
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug, parent_id) VALUES (?, ?, ?)");
                $stmt->execute([$name, $slug, $parentId]);
                
                // Redirect to categories list with success message
                header('Location: categories.php?message=' . urlencode('Category created successfully.'));
                exit();
            } catch (PDOException $e) {
                error_log("Category insert error: " . $e->getMessage());
                $error = 'Failed to create category. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Create New Category</h2>
        <a href="categories.php" class="btn btn-secondary">← Back to Categories</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="admin-card" style="background-color: #fee2e2; border-left: 4px solid var(--admin-danger);">
        <p style="color: #991b1b; margin: 0;"><?php echo htmlspecialchars($error); ?></p>
    </div>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-body">
        <form method="POST" id="categoryForm">
            <div class="form-group">
                <label for="name">Category Name <span style="color: var(--admin-danger);">*</span></label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    required 
                    autofocus
                    value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                    placeholder="e.g., Electronics, Clothing, Books"
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem;"
                >
            </div>
            
            <div class="form-group" style="margin-top: 1.5rem;">
                <label for="slug">Slug <span style="color: var(--admin-danger);">*</span></label>
                <input 
                    type="text" 
                    id="slug" 
                    name="slug" 
                    required
                    value="<?php echo isset($_POST['slug']) ? htmlspecialchars($_POST['slug']) : ''; ?>"
                    placeholder="e.g., electronics, clothing, books"
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: monospace;"
                >
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    URL-friendly identifier. Auto-generated from name if left empty. Only lowercase letters, numbers, and hyphens.
                </small>
            </div>
            
            <div class="form-group" style="margin-top: 1.5rem;">
                <label for="parent_id">Parent Category</label>
                <select 
                    id="parent_id" 
                    name="parent_id"
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg);"
                >
                    <option value="">— None (Top-level category) —</option>
                    <?php foreach ($parentCategories as $parent): ?>
                        <option value="<?php echo $parent['id']; ?>" <?php echo (isset($_POST['parent_id']) && $_POST['parent_id'] == $parent['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($parent['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    Optional. Select a parent category to create a subcategory.
                </small>
            </div>
            
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.875rem 2rem; font-size: 1rem;">
                    ✅ Create Category
                </button>
                <a href="categories.php" class="btn btn-secondary" style="padding: 0.875rem 2rem; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-generate slug from name
document.getElementById('name').addEventListener('input', function() {
    const slugInput = document.getElementById('slug');
    if (!slugInput.value || slugInput.dataset.autoGenerated === 'true') {
        const name = this.value;
        const slug = name.toLowerCase()
            .replace(/[\s_]+/g, '-')
            .replace(/[^a-z0-9\-]/g, '')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
        slugInput.value = slug;
        slugInput.dataset.autoGenerated = 'true';
    }
});

// Clear auto-generated flag when user manually edits slug
document.getElementById('slug').addEventListener('input', function() {
    this.dataset.autoGenerated = 'false';
});
</script>

<?php include 'includes/footer.php'; ?>

