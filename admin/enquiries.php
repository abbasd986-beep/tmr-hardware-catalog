<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Require admin login
requireAdminLogin('login.php');

$page_title = 'Enquiries Management';

$message = '';
$error = '';

// Handle query parameters for messages
if (isset($_GET['message'])) {
    $message = $_GET['message'];
}
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

// Fetch all enquiries
try {
    $stmt = $pdo->query("
        SELECT 
            id, 
            name, 
            email, 
            phone, 
            status, 
            created_at
        FROM enquiries
        ORDER BY created_at DESC
    ");
    $enquiries = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Enquiries fetch error: " . $e->getMessage());
    $enquiries = [];
    if (empty($error)) {
        $error = 'Failed to load enquiries.';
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
        <h2>Enquiries Management</h2>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <span style="color: var(--admin-text-light); font-size: 0.875rem;">
                Total: <?php echo count($enquiries); ?>
            </span>
        </div>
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

<?php if (empty($enquiries)): ?>
    <div class="admin-card">
        <div class="admin-card-body" style="text-align: center; padding: 3rem;">
            <p style="font-size: 1.125rem; color: var(--admin-text-light); margin-bottom: 1.5rem;">No enquiries found.</p>
            <p style="color: var(--admin-text-light);">New enquiries will appear here when submitted.</p>
        </div>
    </div>
<?php else: ?>
    <div class="admin-card">
        <div class="admin-card-body" style="overflow-x: auto; padding: 0;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--admin-border); background-color: var(--admin-bg);">
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: var(--admin-text);">Name</th>
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: var(--admin-text);">Email</th>
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: var(--admin-text);">Phone</th>
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: var(--admin-text);">Status</th>
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: var(--admin-text);">Date</th>
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600; color: var(--admin-text);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enquiries as $enquiry): ?>
                        <tr style="border-bottom: 1px solid var(--admin-border); transition: background-color 0.2s;">
                            <td style="padding: 0.75rem 1rem; font-weight: 500;">
                                <?php echo htmlspecialchars($enquiry['name']); ?>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <a href="mailto:<?php echo htmlspecialchars($enquiry['email']); ?>" 
                                   style="color: var(--admin-primary); text-decoration: none;">
                                    <?php echo htmlspecialchars($enquiry['email']); ?>
                                </a>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <?php if (!empty($enquiry['phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($enquiry['phone']); ?>" 
                                       style="color: var(--admin-text); text-decoration: none;">
                                        <?php echo htmlspecialchars($enquiry['phone']); ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light); font-style: italic;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <span style="display: inline-block; padding: 0.375rem 0.75rem; border-radius: 6px; font-size: 0.875rem; font-weight: 500; <?php echo getStatusBadgeStyle($enquiry['status']); ?>">
                                    <?php echo htmlspecialchars(ucfirst($enquiry['status'])); ?>
                                </span>
                            </td>
                            <td style="padding: 0.75rem 1rem; color: var(--admin-text-light); font-size: 0.875rem;">
                                <?php echo date('M d, Y', strtotime($enquiry['created_at'])); ?>
                                <br>
                                <span style="font-size: 0.75rem; opacity: 0.8;">
                                    <?php echo date('h:i A', strtotime($enquiry['created_at'])); ?>
                                </span>
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <a href="enquiry-view.php?id=<?php echo $enquiry['id']; ?>" 
                                   class="btn btn-primary" 
                                   style="padding: 0.5rem 1rem; font-size: 0.875rem;">
                                    👁️ View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

