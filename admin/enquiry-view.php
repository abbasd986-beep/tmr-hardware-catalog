<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'View Enquiry';

$message = '';
$error = '';
$enquiry = null;

// Handle query parameters for messages
if (isset($_GET['message'])) {
    $message = $_GET['message'];
}
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

// Get enquiry ID
$enquiryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($enquiryId <= 0) {
    header('Location: enquiries.php?error=' . urlencode('Invalid enquiry ID.'));
    exit();
}

// Fetch enquiry data
try {
    $stmt = $pdo->prepare("SELECT id, name, email, phone, message, status, created_at FROM enquiries WHERE id = ?");
    $stmt->execute([$enquiryId]);
    $enquiry = $stmt->fetch();
    
    if (!$enquiry) {
        header('Location: enquiries.php?error=' . urlencode('Enquiry not found.'));
        exit();
    }
} catch (PDOException $e) {
    error_log("Enquiry fetch error: " . $e->getMessage());
    header('Location: enquiries.php?error=' . urlencode('Failed to load enquiry.'));
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = trim($_POST['status'] ?? '');
    
    // Validate status
    $allowedStatuses = ['new', 'contacted', 'closed'];
    if (!in_array(strtolower($newStatus), $allowedStatuses)) {
        $error = 'Invalid status selected.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE enquiries SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $enquiryId]);
            
            // Update local enquiry data
            $enquiry['status'] = $newStatus;
            
            $message = 'Enquiry status updated successfully.';
        } catch (PDOException $e) {
            error_log("Enquiry status update error: " . $e->getMessage());
            $error = 'Failed to update enquiry status. Please try again.';
        }
    }
}

// Helper function to get status badge style
function getStatusBadgeStyle($status) {
    switch (strtolower($status)) {
        case 'new':
            return 'background-color: #dbeafe; color: #1e40af;';
        case 'contacted':
            return 'background-color: #fef3c7; color: #92400e;';
        case 'closed':
            return 'background-color: #d1fae5; color: #065f46;';
        default:
            return 'background-color: #e5e7eb; color: #374151;';
    }
}

include 'includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Enquiry Details</h2>
        <a href="enquiries.php" class="btn btn-secondary">← Back to Enquiries</a>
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
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <div>
                <label style="display: block; font-weight: 500; color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Name</label>
                <p style="font-size: 1rem; color: var(--admin-text); font-weight: 500; margin: 0;">
                    <?php echo htmlspecialchars($enquiry['name']); ?>
                </p>
            </div>
            
            <div>
                <label style="display: block; font-weight: 500; color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Email</label>
                <p style="font-size: 1rem; color: var(--admin-text); margin: 0;">
                    <a href="mailto:<?php echo htmlspecialchars($enquiry['email']); ?>" 
                       style="color: var(--admin-primary); text-decoration: none;">
                        <?php echo htmlspecialchars($enquiry['email']); ?>
                    </a>
                </p>
            </div>
            
            <div>
                <label style="display: block; font-weight: 500; color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Phone</label>
                <p style="font-size: 1rem; color: var(--admin-text); margin: 0;">
                    <?php if (!empty($enquiry['phone'])): ?>
                        <a href="tel:<?php echo htmlspecialchars($enquiry['phone']); ?>" 
                           style="color: var(--admin-text); text-decoration: none;">
                            <?php echo htmlspecialchars($enquiry['phone']); ?>
                        </a>
                    <?php else: ?>
                        <span style="color: var(--admin-text-light); font-style: italic;">Not provided</span>
                    <?php endif; ?>
                </p>
            </div>
            
            <div>
                <label style="display: block; font-weight: 500; color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Status</label>
                <p style="margin: 0;">
                    <span style="display: inline-block; padding: 0.375rem 0.75rem; border-radius: 6px; font-size: 0.875rem; font-weight: 500; <?php echo getStatusBadgeStyle($enquiry['status']); ?>">
                        <?php echo htmlspecialchars(ucfirst($enquiry['status'])); ?>
                    </span>
                </p>
            </div>
            
            <div>
                <label style="display: block; font-weight: 500; color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Date Submitted</label>
                <p style="font-size: 1rem; color: var(--admin-text); margin: 0;">
                    <?php echo date('F d, Y', strtotime($enquiry['created_at'])); ?>
                    <br>
                    <span style="font-size: 0.875rem; color: var(--admin-text-light);">
                        <?php echo date('h:i A', strtotime($enquiry['created_at'])); ?>
                    </span>
                </p>
            </div>
        </div>
        
        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--admin-border);">
            <label style="display: block; font-weight: 500; color: var(--admin-text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">Message</label>
            <div style="background-color: var(--admin-bg); padding: 1.25rem; border-radius: 8px; border: 1px solid var(--admin-border); min-height: 150px;">
                <p style="color: var(--admin-text); line-height: 1.7; margin: 0; white-space: pre-wrap;">
                    <?php echo htmlspecialchars($enquiry['message']); ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h2>Update Status</h2>
    </div>
    <div class="admin-card-body">
        <form method="POST" id="statusForm">
            <input type="hidden" name="action" value="update_status">
            
            <div class="form-group">
                <label for="status">Status <span style="color: var(--admin-danger);">*</span></label>
                <select 
                    id="status" 
                    name="status" 
                    required
                    style="width: 100%; padding: 0.75rem; border: 1px solid var(--admin-border); border-radius: 8px; font-size: 1rem; margin-top: 0.5rem; background-color: var(--admin-card-bg); color: var(--admin-text);"
                >
                    <option value="new" <?php echo strtolower($enquiry['status']) === 'new' ? 'selected' : ''; ?>>New</option>
                    <option value="contacted" <?php echo strtolower($enquiry['status']) === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                    <option value="closed" <?php echo strtolower($enquiry['status']) === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
                <small style="color: var(--admin-text-light); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                    Select the current status of this enquiry.
                </small>
            </div>
            
            <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.875rem 2rem; font-size: 1rem;">
                    💾 Update Status
                </button>
                <a href="enquiries.php" class="btn btn-secondary" style="padding: 0.875rem 2rem; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

