<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Create New Brand';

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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDescription = trim($_POST['meta_description'] ?? '');
    
    // Auto-generate slug if empty
    if (empty($slug) && !empty($name)) {
        $slug = generateSlug($name);
    }
    
    // Validate slug format
    if (!empty($slug)) {
        $slug = generateSlug($slug); // Clean the slug
    }
    
    if (empty($name)) {
        $error = 'Brand name is required.';
    } elseif (empty($slug)) {
        $error = 'Slug is required. Please enter a valid slug.';
    } else {
        // Check if slug already exists
        try {
            $stmt = $pdo->prepare("SELECT id FROM brands WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                $error = 'A brand with this slug already exists. Please use a different slug.';
            }
        } catch (PDOException $e) {
            error_log("Slug check error: " . $e->getMessage());
        }
        
        if (empty($error)) {
            $logoFilename = null;
            
            // Handle logo upload
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                // Validate file
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $fileType = $_FILES['logo']['type'];
                $fileSize = $_FILES['logo']['size'];
                $extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                
                if (!in_array($fileType, $allowedTypes) || !in_array($extension, $allowedExtensions)) {
                    $error = 'Invalid file type. Only JPG, PNG, and WebP images are allowed.';
                } elseif ($fileSize > 5242880) { // 5MB limit
                    $error = 'File size exceeds 5MB limit.';
                } else {
                    // Create uploads/brands directory if it doesn't exist
                    $uploadDir = '../uploads/brands/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $logoFilename = uniqid('brand_', true) . '.' . $extension;
                    $filepath = $uploadDir . $logoFilename;
                    
                    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $filepath)) {
                        $error = 'Failed to upload logo file.';
                    }
                }
            } else {
                $error = 'Logo file is required.';
            }
            
            // Insert into database if no errors
            if (empty($error)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO brands (name, slug, logo, description, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $slug, $logoFilename, $description, $metaTitle, $metaDescription]);
                    
                    // Redirect to brands list with success message
                    header('Location: brands.php?message=' . urlencode('Brand created successfully.'));
                    exit();
                } catch (PDOException $e) {
                    // Delete uploaded file if database insert fails
                    if ($logoFilename) {
                        $filepath = '../uploads/brands/' . $logoFilename;
                        if (file_exists($filepath)) {
                            unlink($filepath);
                        }
                    }
                    error_log("Brand insert error: " . $e->getMessage());
                    $error = 'Failed to create brand. Please try again.';
                }
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Create New Brand</h2>
        <a href="brands.php" class="btn btn-secondary">← Back to Brands</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="admin-card" style="background-color: #fee2e2; border-left: 4px solid var(--admin-danger);">
        <p style="color: #991b1b; margin: 0;"><?php echo htmlspecialchars($error); ?></p>
    </div>
<?php endif; ?>

<div class="admin-card">
    <div class="admin-card-body">
        <form method="POST" enctype="multipart/form-data" id="brandForm">
            <div class="form-group">
                <label for="name">Brand Name <span style="color: var(--admin-danger);">*</span></label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    required 
                    autofocus
                    value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>"
                    placeholder="e.g., Apple, Samsung, Nike"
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
                    placeholder="e.g., apple, samsung, nike"
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: monospace;"
                >
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    URL-friendly identifier. Auto-generated from name if left empty. Only lowercase letters, numbers, and hyphens.
                </small>
            </div>
            
            <div class="form-group" style="margin-top: 1.5rem;">
                <label for="logo">Logo Image <span style="color: var(--admin-danger);">*</span></label>
                <input 
                    type="file" 
                    id="logo" 
                    name="logo" 
                    accept="image/jpeg,image/png,image/webp"
                    required
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg);"
                >
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    Accepted formats: JPG, PNG, WebP. Max file size: 5MB.
                </small>
                <div id="logoPreview" style="margin-top: 1rem; display: none;">
                    <img id="logoPreviewImg" src="" alt="Logo preview" style="max-width: 200px; max-height: 150px; border-radius: 8px; border: 1px solid var(--admin-border);">
                </div>
            </div>
            
            <div class="form-group" style="margin-top: 1.5rem;">
                <label for="description">Short Description</label>
                <textarea 
                    id="description" 
                    name="description" 
                    rows="4"
                    placeholder="Brief description about the brand..."
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; font-family: inherit; resize: vertical;"
                ><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
            </div>
            
            <div class="form-group" style="margin-top: 1.5rem;">
                <label for="meta_title">SEO Meta Title</label>
                <input 
                    type="text" 
                    id="meta_title" 
                    name="meta_title" 
                    value="<?php echo isset($_POST['meta_title']) ? htmlspecialchars($_POST['meta_title']) : ''; ?>"
                    placeholder="e.g., Apple - Premium Technology Products"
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
                ><?php echo isset($_POST['meta_description']) ? htmlspecialchars($_POST['meta_description']) : ''; ?></textarea>
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    Recommended: 150-160 characters for optimal SEO.
                </small>
            </div>
            
            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.875rem 2rem; font-size: 1rem;">
                    ✅ Create Brand
                </button>
                <a href="brands.php" class="btn btn-secondary" style="padding: 0.875rem 2rem; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center;">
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

// Logo preview
document.getElementById('logo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logoPreviewImg').src = e.target.result;
            document.getElementById('logoPreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('logoPreview').style.display = 'none';
    }
});
</script>

<?php include 'includes/footer.php'; ?>

