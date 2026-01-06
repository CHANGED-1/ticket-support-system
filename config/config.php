<?php
// General site configuration
define('SITE_NAME', 'IT Support System');
define('SITE_URL', 'http://localhost:8001/public');  // Adjust to your URL
define('ADMIN_EMAIL', 'admin@company.com');

// File upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'txt']);
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');

// Pagination
define('ITEMS_PER_PAGE', 20);

// Session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

// Timezone
date_default_timezone_set('Africa/Kampala');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}