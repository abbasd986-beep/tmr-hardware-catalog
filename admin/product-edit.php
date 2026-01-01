<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Edit Product';

$message = '';
$error = '';
$product = null;
$productId = null;

// Get product ID
if (isset($_GET['id'])) {
    $productId = (int)$_GET['id'];
} else {
    header('Location: products.php?error=' . urlencode('Product ID is required.'));
    exit();
}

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

// Fetch product data
try {
    $stmt = $pdo->prepare("SELECT id, name, slug, short_description, meta_title, meta_description, created_at FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header('Location: products.php?error=' . urlencode('Product not found.'));
        exit();
    }
    
    // Fetch associated brands
    $stmt = $pdo->prepare("SELECT brand_id FROM product_brands WHERE product_id = ?");
    $stmt->execute([$productId]);
    $product['brand_ids'] = array_column($stmt->fetchAll(), 'brand_id');
    
    // Fetch associated categories
    $stmt = $pdo->prepare("SELECT category_id FROM product_categories WHERE product_id = ?");
    $stmt->execute([$productId]);
    $product['category_ids'] = array_column($stmt->fetchAll(), 'category_id');
    
    // Fetch media files
    $stmt = $pdo->prepare("SELECT id, file_path, media_type FROM product_media WHERE product_id = ? ORDER BY id ASC");
    $stmt->execute([$productId]);
    $product['media'] = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Product fetch error: " . $e->getMessage());
    header('Location: products.php?error=' . urlencode('Failed to load product.'));
    exit();
}

// Fetch all brands and categories for multi-select
try {
    $brandsStmt = $pdo->query("SELECT id, name FROM brands ORDER BY name ASC");
    $brands = $brandsStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Brands fetch error: " . $e->getMessage());
    $brands = [];
}

try {
    $categoriesStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $categoriesStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Categories fetch error: " . $e->getMessage());
    $categories = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $shortDescription = trim($_POST['short_description'] ?? '');
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDescription = trim($_POST['meta_description'] ?? '');
    $selectedBrands = isset($_POST['brands']) ? array_map('intval', $_POST['brands']) : [];
    $selectedCategories = isset($_POST['categories']) ? array_map('intval', $_POST['categories']) : [];
    
    // Auto-generate slug if empty
    if (empty($slug) && !empty($name)) {
        $slug = generateSlug($name);
    }
    
    // Validate slug format
    if (!empty($slug)) {
        $slug = generateSlug($slug); // Clean the slug
    }
    
    if (empty($name)) {
        $error = 'Product name is required.';
    } elseif (empty($slug)) {
        $error = 'Slug is required. Please enter a valid slug.';
    } else {
        // Check if slug already exists (excluding current product)
        try {
            $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $productId]);
            if ($stmt->fetch()) {
                $error = 'A product with this slug already exists. Please use a different slug.';
            }
        } catch (PDOException $e) {
            error_log("Slug check error: " . $e->getMessage());
        }
        
        // Update product if no errors
        if (empty($error)) {
            try {
                $pdo->beginTransaction();
                
                // Update product
                $stmt = $pdo->prepare("UPDATE products SET name = ?, slug = ?, short_description = ?, meta_title = ?, meta_description = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $shortDescription, $metaTitle, $metaDescription, $productId]);
                
                // Update brand associations
                // Delete existing associations
                $stmt = $pdo->prepare("DELETE FROM product_brands WHERE product_id = ?");
                $stmt->execute([$productId]);
                
                // Insert new associations
                if (!empty($selectedBrands)) {
                    $stmt = $pdo->prepare("INSERT INTO product_brands (product_id, brand_id) VALUES (?, ?)");
                    foreach ($selectedBrands as $brandId) {
                        $stmt->execute([$productId, $brandId]);
                    }
                }
                
                // Update category associations
                // Delete existing associations
                $stmt = $pdo->prepare("DELETE FROM product_categories WHERE product_id = ?");
                $stmt->execute([$productId]);
                
                // Insert new associations
                if (!empty($selectedCategories)) {
                    $stmt = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
                    foreach ($selectedCategories as $categoryId) {
                        $stmt->execute([$productId, $categoryId]);
                    }
                }
                
                // Handle media deletion
                if (isset($_POST['delete_media']) && is_array($_POST['delete_media'])) {
                    foreach ($_POST['delete_media'] as $mediaId) {
                        $mediaId = (int)$mediaId;
                        // Get file path before deleting
                        $stmt = $pdo->prepare("SELECT file_path FROM product_media WHERE id = ? AND product_id = ?");
                        $stmt->execute([$mediaId, $productId]);
                        $media = $stmt->fetch();
                        
                        if ($media) {
                            // Delete from database
                            $stmt = $pdo->prepare("DELETE FROM product_media WHERE id = ? AND product_id = ?");
                            $stmt->execute([$mediaId, $productId]);
                            
                            // Delete file
                            $filePath = '../uploads/products/' . $media['file_path'];
                            if (file_exists($filePath)) {
                                unlink($filePath);
                            }
                        }
                    }
                }
                
                // Handle new image uploads
                $uploadedImages = [];
                if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                    $uploadDir = '../uploads/products/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $allowedImageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                    $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                    
                    foreach ($_FILES['images']['name'] as $key => $filename) {
                        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                            $fileType = $_FILES['images']['type'][$key];
                            $fileSize = $_FILES['images']['size'][$key];
                            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            
                            if (in_array($fileType, $allowedImageTypes) && in_array($extension, $allowedImageExtensions)) {
                                if ($fileSize <= 10485760) { // 10MB limit
                                    $uniqueFilename = uniqid('product_img_', true) . '.' . $extension;
                                    $filepath = $uploadDir . $uniqueFilename;
                                    
                                    if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $filepath)) {
                                        $uploadedImages[] = $uniqueFilename;
                                        
                                        // Insert into product_media
                                        $stmt = $pdo->prepare("INSERT INTO product_media (product_id, file_path, media_type) VALUES (?, ?, 'image')");
                                        $stmt->execute([$productId, $uniqueFilename]);
                                    }
                                }
                            }
                        }
                    }
                }
                
                // Handle new video uploads
                $uploadedVideos = [];
                if (isset($_FILES['videos']) && !empty($_FILES['videos']['name'][0])) {
                    $uploadDir = '../uploads/products/';
                    
                    $allowedVideoTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
                    $allowedVideoExtensions = ['mp4', 'webm', 'ogg', 'mov'];
                    
                    foreach ($_FILES['videos']['name'] as $key => $filename) {
                        if ($_FILES['videos']['error'][$key] === UPLOAD_ERR_OK) {
                            $fileType = $_FILES['videos']['type'][$key];
                            $fileSize = $_FILES['videos']['size'][$key];
                            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            
                            if (in_array($fileType, $allowedVideoTypes) && in_array($extension, $allowedVideoExtensions)) {
                                if ($fileSize <= 104857600) { // 100MB limit
                                    $uniqueFilename = uniqid('product_video_', true) . '.' . $extension;
                                    $filepath = $uploadDir . $uniqueFilename;
                                    
                                    if (move_uploaded_file($_FILES['videos']['tmp_name'][$key], $filepath)) {
                                        $uploadedVideos[] = $uniqueFilename;
                                        
                                        // Insert into product_media
                                        $stmt = $pdo->prepare("INSERT INTO product_media (product_id, file_path, media_type) VALUES (?, ?, 'video')");
                                        $stmt->execute([$productId, $uniqueFilename]);
                                    }
                                }
                            }
                        }
                    }
                }
                
                $pdo->commit();
                
                // Reload product data
                $stmt = $pdo->prepare("SELECT id, name, slug, short_description, meta_title, meta_description, created_at FROM products WHERE id = ?");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                
                $stmt = $pdo->prepare("SELECT brand_id FROM product_brands WHERE product_id = ?");
                $stmt->execute([$productId]);
                $product['brand_ids'] = array_column($stmt->fetchAll(), 'brand_id');
                
                $stmt = $pdo->prepare("SELECT category_id FROM product_categories WHERE product_id = ?");
                $stmt->execute([$productId]);
                $product['category_ids'] = array_column($stmt->fetchAll(), 'category_id');
                
                $stmt = $pdo->prepare("SELECT id, file_path, media_type FROM product_media WHERE product_id = ? ORDER BY id ASC");
                $stmt->execute([$productId]);
                $product['media'] = $stmt->fetchAll();
                
                $message = 'Product updated successfully.';
            } catch (PDOException $e) {
                $pdo->rollBack();
                
                // Clean up uploaded files on error
                foreach ($uploadedImages as $img) {
                    $filepath = '../uploads/products/' . $img;
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
                foreach ($uploadedVideos as $vid) {
                    $filepath = '../uploads/products/' . $vid;
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
                
                error_log("Product update error: " . $e->getMessage());
                $error = 'Failed to update product. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Edit Product</h2>
        <a href="products.php" class="btn btn-secondary">← Back to Products</a>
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

<div class="admin-card">
    <div class="admin-card-body">
        <form method="POST" enctype="multipart/form-data" id="productForm">
            <!-- Product Details Section -->
            <div style="margin-bottom: 2.5rem;">
                <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--admin-text); margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid var(--admin-primary);">
                    📝 Product Details
                </h3>
                
                <div class="form-group">
                    <label for="name">Product Name <span style="color: var(--admin-danger);">*</span></label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        required 
                        autofocus
                        value="<?php echo htmlspecialchars($product['name']); ?>"
                        placeholder="e.g., iPhone 15 Pro Max"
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
                        value="<?php echo htmlspecialchars($product['slug']); ?>"
                        placeholder="e.g., iphone-15-pro-max"
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: monospace;"
                    >
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        URL-friendly identifier. Auto-generated from name if left empty. Only lowercase letters, numbers, and hyphens.
                    </small>
                </div>
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label for="short_description">Short Description</label>
                    <textarea 
                        id="short_description" 
                        name="short_description" 
                        rows="4"
                        placeholder="Brief description about the product..."
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: inherit; resize: vertical;"
                    ><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <!-- Brands Section -->
            <div style="margin-bottom: 2.5rem;">
                <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--admin-text); margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #6366f1;">
                    🏷️ Brands
                </h3>
                
                <div class="form-group">
                    <label for="brands">Select Brands (Optional)</label>
                    <select 
                        id="brands" 
                        name="brands[]" 
                        multiple
                        size="6"
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg);"
                    >
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['id']; ?>" 
                                <?php echo in_array($brand['id'], $product['brand_ids'] ?? []) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Hold Ctrl (Windows) or Cmd (Mac) to select multiple brands. Leave empty if product has no brand.
                    </small>
                </div>
            </div>
            
            <!-- Categories Section -->
            <div style="margin-bottom: 2.5rem;">
                <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--admin-text); margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #8b5cf6;">
                    📁 Categories
                </h3>
                
                <div class="form-group">
                    <label for="categories">Select Categories (Optional)</label>
                    <select 
                        id="categories" 
                        name="categories[]" 
                        multiple
                        size="6"
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg);"
                    >
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                <?php echo in_array($category['id'], $product['category_ids'] ?? []) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Hold Ctrl (Windows) or Cmd (Mac) to select multiple categories. Leave empty if product has no category.
                    </small>
                </div>
            </div>
            
            <!-- Media Section -->
            <div style="margin-bottom: 2.5rem;">
                <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--admin-text); margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #10b981;">
                    🖼️ Media
                </h3>
                
                <!-- Existing Media -->
                <?php if (!empty($product['media'])): ?>
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.75rem; font-weight: 500;">Existing Media</label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
                            <?php foreach ($product['media'] as $media): ?>
                                <div style="position: relative; border: 1px solid var(--admin-border); border-radius: 8px; padding: 0.5rem; background-color: var(--admin-bg);">
                                    <?php if ($media['media_type'] === 'image'): ?>
                                        <img src="../uploads/products/<?php echo htmlspecialchars($media['file_path']); ?>" 
                                             alt="Product media" 
                                             style="width: 100%; height: 150px; object-fit: cover; border-radius: 4px; margin-bottom: 0.5rem;">
                                    <?php else: ?>
                                        <div style="width: 100%; height: 150px; background-color: var(--admin-border); border-radius: 4px; display: flex; align-items: center; justify-content: center; margin-bottom: 0.5rem;">
                                            <span style="font-size: 2rem;">🎥</span>
                                        </div>
                                    <?php endif; ?>
                                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                                        <input type="checkbox" name="delete_media[]" value="<?php echo $media['id']; ?>" style="cursor: pointer;">
                                        <span style="color: var(--admin-danger);">Delete</span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="images">Add New Product Images</label>
                    <input 
                        type="file" 
                        id="images" 
                        name="images[]" 
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        multiple
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg);"
                    >
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Accepted formats: JPG, PNG, WebP, GIF. Max file size: 10MB per image. You can select multiple images.
                    </small>
                    <div id="imagePreview" style="margin-top: 1rem; display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;"></div>
                </div>
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label for="videos">Add New Product Videos (Optional)</label>
                    <input 
                        type="file" 
                        id="videos" 
                        name="videos[]" 
                        accept="video/mp4,video/webm,video/ogg,video/quicktime"
                        multiple
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg);"
                    >
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Accepted formats: MP4, WebM, OGG, MOV. Max file size: 100MB per video. You can select multiple videos.
                    </small>
                </div>
            </div>
            
            <!-- SEO Section -->
            <div style="margin-bottom: 2.5rem;">
                <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--admin-text); margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #f59e0b;">
                    🔍 SEO
                </h3>
                
                <div class="form-group">
                    <label for="meta_title">SEO Meta Title</label>
                    <input 
                        type="text" 
                        id="meta_title" 
                        name="meta_title" 
                        value="<?php echo htmlspecialchars($product['meta_title'] ?? ''); ?>"
                        placeholder="e.g., iPhone 15 Pro Max - Premium Smartphone"
                        maxlength="60"
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem;"
                    >
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Recommended: 50-60 characters for optimal SEO.
                    </small>
                </div>
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label for="meta_description">SEO Meta Description</label>
                    <textarea 
                        id="meta_description" 
                        name="meta_description" 
                        rows="3"
                        placeholder="Meta description for search engines..."
                        maxlength="160"
                        style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: inherit; resize: vertical;"
                    ><?php echo htmlspecialchars($product['meta_description'] ?? ''); ?></textarea>
                    <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Recommended: 150-160 characters for optimal SEO.
                    </small>
                </div>
            </div>
            
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.875rem 2rem; font-size: 1rem;">
                    ✅ Update Product
                </button>
                <a href="products.php" class="btn btn-secondary" style="padding: 0.875rem 2rem; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center;">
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

// Image preview
document.getElementById('images').addEventListener('change', function(e) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    if (e.target.files && e.target.files.length > 0) {
        Array.from(e.target.files).forEach(file => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.style.position = 'relative';
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.width = '100%';
                    img.style.height = '150px';
                    img.style.objectFit = 'cover';
                    img.style.borderRadius = '8px';
                    img.style.border = '1px solid var(--admin-border)';
                    div.appendChild(img);
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>

