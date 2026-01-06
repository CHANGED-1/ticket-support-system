<?php
/**
 * Authentication middleware
 */

// Initialize classes if not already done
if (!isset($db)) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/constants.php';
    require_once __DIR__ . '/../classes/Database.php';
    require_once __DIR__ . '/../classes/User.php';
    
    $db = new Database();
    $userObj = new User($db);
}

/**
 * Require login - redirect to login page if not authenticated
 */
function requireLogin() {
    global $userObj;
    
    if (!$userObj->isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect('../public/login.php');
    }
}

/**
 * Require IT staff role
 */
function requireITStaff() {
    global $userObj;
    
    requireLogin();
    
    if (!$userObj->isITStaff()) {
        setFlashMessage('Access denied. IT staff only.', 'danger');
        redirect('../index.php');
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    global $userObj;
    
    requireLogin();
    
    if (!$userObj->hasRole(ROLE_ADMIN)) {
        setFlashMessage('Access denied. Administrator only.', 'danger');
        redirect('../index.php');
    }
}

/**
 * Redirect if already logged in
 */
function redirectIfLoggedIn() {
    global $userObj;
    
    if ($userObj->isLoggedIn()) {
        redirect('index.php');
    }
}