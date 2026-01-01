<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Edit Category';

$message = '';
$error = '';
$category = null;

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

// Get category ID
$categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($categoryId <= 0) {
    header('Location: categories.php?error=' . urlencode('Invalid category ID.'));
    exit();
}

// Fetch category data
try {
    $stmt = $pdo->prepare("SELECT id, name, slug, parent_id FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch();
    
    if (!$category) {
        header('Location: categories.php?error=' . urlencode('Category not found.'));
        exit();
    }
} catch (PDOException $e) {
    error_log("Category fetch error: " . $e->getMessage());
    header('Location: categories.php?error=' . urlencode('Failed to load category.'));
    exit();
}

// Fetch all categories for parent dropdown (excluding current category)
try {
    $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE id != ? ORDER BY name ASC");
    $stmt->execute([$categoryId]);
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
        // Check if slug already exists (excluding current category)
        try {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $categoryId]);
            if ($stmt->fetch()) {
                $error = 'A category with this slug already exists. Please use a different slug.';
            }
        } catch (PDOException $e) {
            error_log("Slug check error: " . $e->getMessage());
        }
        
        // Validate parent_id if provided
        if (empty($error) && $parentId !== null) {
            // Prevent category from being its own parent
            if ($parentId == $categoryId) {
                $error = 'A category cannot be its own parent.';
            } else {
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
        }
        
        // Prevent circular references (category cannot be parent of its own parent)
        if (empty($error) && $parentId !== null) {
            // Check if the selected parent is a descendant of this category
            $checkParent = $parentId;
            $depth = 0;
            $maxDepth = 100; // Safety limit
            
            while ($checkParent !== null && $depth < $maxDepth) {
                if ($checkParent == $categoryId) {
                    $error = 'Cannot set parent category. This would create a circular reference.';
                    break;
                }
                
                try {
                    $stmt = $pdo->prepare("SELECT parent_id FROM categories WHERE id = ?");
                    $stmt->execute([$checkParent]);
                    $result = $stmt->fetch();
                    $checkParent = $result ? $result['parent_id'] : null;
                    $depth++;
                } catch (PDOException $e) {
                    error_log("Circular reference check error: " . $e->getMessage());
                    break;
                }
            }
        }
        
        // Update database if no errors
        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, parent_id = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $parentId, $categoryId]);
                
                // Redirect to categories list with success message
                header('Location: categories.php?message=' . urlencode('Category updated successfully.'));
                exit();
            } catch (PDOException $e) {
                error_log("Category update error: " . $e->getMessage());
                $error = 'Failed to update category. Please try again.';
            }
        }
    }
    
    // Update category data with submitted values for form display
    $category['name'] = $name;
    $category['slug'] = $slug;
    $category['parent_id'] = $parentId;
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Edit Category</h2>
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
                    value="<?php echo htmlspecialchars($category['name']); ?>"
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
                    value="<?php echo htmlspecialchars($category['slug'] ?? ''); ?>"
                    placeholder="e.g., electronics, clothing, books"
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: monospace;"
                >
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    URL-friendly identifier. Only lowercase letters, numbers, and hyphens.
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
                        <option value="<?php echo $parent['id']; ?>" <?php echo ($category['parent_id'] == $parent['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($parent['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    Optional. Select a parent category to create a subcategory. Current category and its descendants are excluded.
                </small>
            </div>
            
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.875rem 2rem; font-size: 1rem;">
                    💾 Update Category
                </button>
                <a href="categories.php" class="btn btn-secondary" style="padding: 0.875rem 2rem; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-generate slug from name (only if slug is empty or matches current name)
document.getElementById('name').addEventListener('input', function() {
    const slugInput = document.getElementById('slug');
    const currentSlug = slugInput.dataset.originalSlug || '';
    const currentName = slugInput.dataset.originalName || '';
    
    // Only auto-generate if slug hasn't been manually edited
    if (!slugInput.dataset.manuallyEdited || slugInput.value === currentSlug) {
        const name = this.value;
        const slug = name.toLowerCase()
            .replace(/[\s_]+/g, '-')
            .replace(/[^a-z0-9\-]/g, '')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
        slugInput.value = slug;
    }
});

// Track manual slug edits
document.getElementById('slug').addEventListener('input', function() {
    this.dataset.manuallyEdited = 'true';
});
</script>

<?php include 'includes/footer.php'; ?>

