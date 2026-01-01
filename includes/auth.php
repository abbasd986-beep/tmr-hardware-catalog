<?php
/**
 * Secure session configuration
 * Starts a session with security best practices
 */
function startSecureSession() {
    // Configure session settings before starting
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    
    // Regenerate session ID periodically to prevent session fixation
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        
        // Regenerate session ID every request for additional security
        if (!isset($_SESSION['created'])) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > 1800) {
            // Regenerate every 30 minutes
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * Check if admin is logged in
 * @return bool True if admin is logged in, false otherwise
 */
function isAdminLoggedIn() {
    if (session_status() === PHP_SESSION_NONE) {
        startSecureSession();
    }
    
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require admin login
 * Redirects to login page if admin is not logged in
 * @param string $loginPage Path to login page (default: 'login.php')
 */
function requireAdminLogin($loginPage = 'login.php') {
    if (!isAdminLoggedIn()) {
        // Store the current page to redirect back after login
        if (isset($_SERVER['REQUEST_URI'])) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        }
        
        // Redirect to login page
        header('Location: ' . $loginPage);
        exit();
    }
}

/**
 * Set admin as logged in
 * Call this function after successful authentication
 * @param int $adminId Optional admin ID to store in session
 * @param string $adminName Optional admin name to store in session
 */
function setAdminLoggedIn($adminId = null, $adminName = null) {
    if (session_status() === PHP_SESSION_NONE) {
        startSecureSession();
    }
    
    $_SESSION['admin_logged_in'] = true;
    if ($adminId !== null) {
        $_SESSION['admin_id'] = $adminId;
    }
    if ($adminName !== null) {
        $_SESSION['admin_name'] = $adminName;
    }
}

/**
 * Log out admin
 * Destroys the session and clears all session data
 */
function logoutAdmin() {
    if (session_status() === PHP_SESSION_NONE) {
        startSecureSession();
    }
    
    $_SESSION = array();
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

