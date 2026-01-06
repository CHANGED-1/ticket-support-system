<?php
// Status constants
define('STATUS_OPEN', 'open');
define('STATUS_IN_PROGRESS', 'in_progress');
define('STATUS_RESOLVED', 'resolved');
define('STATUS_CLOSED', 'closed');

// Priority constants
define('PRIORITY_LOW', 'low');
define('PRIORITY_MEDIUM', 'medium');
define('PRIORITY_HIGH', 'high');
define('PRIORITY_URGENT', 'urgent');

// Role constants
define('ROLE_EMPLOYEE', 'employee');
define('ROLE_IT_STAFF', 'it_staff');
define('ROLE_ADMIN', 'admin');

// Status display names and colors
$STATUS_LABELS = [
    STATUS_OPEN => ['name' => 'Open', 'color' => 'info'],
    STATUS_IN_PROGRESS => ['name' => 'In Progress', 'color' => 'warning'],
    STATUS_RESOLVED => ['name' => 'Resolved', 'color' => 'success'],
    STATUS_CLOSED => ['name' => 'Closed', 'color' => 'secondary']
];

// Priority display names and colors
$PRIORITY_LABELS = [
    PRIORITY_LOW => ['name' => 'Low', 'color' => 'success'],
    PRIORITY_MEDIUM => ['name' => 'Medium', 'color' => 'info'],
    PRIORITY_HIGH => ['name' => 'High', 'color' => 'warning'],
    PRIORITY_URGENT => ['name' => 'Urgent', 'color' => 'danger']
];