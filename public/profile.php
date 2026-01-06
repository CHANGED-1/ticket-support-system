<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';

// Require login
requireLogin();

$currentUserId = $userObj->getCurrentUserId();
$user = $userObj->getById($currentUserId);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $fullName = sanitize($_POST['full_name'] ?? '');
            $department = sanitize($_POST['department'] ?? '');
            
            if (empty($fullName)) {
                $errors[] = 'Full name is required';
            }
            
            if (empty($errors)) {
                try {
                    $sql = "UPDATE users SET full_name = ?, department = ? WHERE id = ?";
                    $db->query($sql, [$fullName, $department, $currentUserId]);
                    
                    $_SESSION['user_name'] = $fullName;
                    setFlashMessage('Profile updated successfully', 'success');
                    redirect('profile.php');
                } catch (Exception $e) {
                    $errors[] = 'Failed to update profile';
                }
            }
        } elseif ($action === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                $errors[] = 'All password fields are required';
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = 'New passwords do not match';
            } elseif (strlen($newPassword) < 6) {
                $errors[] = 'Password must be at least 6 characters';
            } else {
                // Verify current password
                $sql = "SELECT password FROM users WHERE id = ?";
                $stmt = $db->query($sql, [$currentUserId]);
                $userData = $stmt->fetch();
                
                if (!password_verify($currentPassword, $userData['password'])) {
                    $errors[] = 'Current password is incorrect';
                } else {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET password = ? WHERE id = ?";
                    $db->query($sql, [$hashedPassword, $currentUserId]);
                    
                    setFlashMessage('Password changed successfully', 'success');
                    redirect('profile.php');
                }
            }
        }
    }
    
    // Refresh user data
    $user = $userObj->getById($currentUserId);
}

// Get user's ticket statistics
require_once __DIR__ . '/../classes/Ticket.php';
$ticketObj = new Ticket($db);
$stats = $ticketObj->getStats($currentUserId, false);

// Generate CSRF token
$csrfToken = generateCSRFToken();
?>

<div class="container">
    <div class="row">
        <!-- Page Header -->
        <div class="col-12 mb-4">
            <h2><i class="bi bi-person-circle"></i> My Profile</h2>
            <p class="text-muted">Manage your account settings and information</p>
        </div>
    </div>
    
    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <h6><i class="bi bi-exclamation-triangle"></i> Error:</h6>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-person-circle text-primary" style="font-size: 5rem;"></i>
                    </div>
                    <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                    <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="badge bg-primary"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span>
                    
                    <hr>
                    
                    <div class="text-start">
                        <div class="mb-2">
                            <small class="text-muted">Employee ID:</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($user['employee_id']); ?></div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Department:</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($user['department'] ?? 'Not set'); ?></div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Member Since:</small>
                            <div class="fw-bold"><?php echo formatDate($user['created_at'], 'M d, Y'); ?></div>
                        </div>
                        <div>
                            <small class="text-muted">Last Login:</small>
                            <div class="fw-bold">
                                <?php echo $user['last_login'] ? timeAgo($user['last_login']) : 'Never'; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Ticket Statistics -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-bar-chart"></i> My Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span>Total Tickets:</span>
                        <strong><?php echo $stats['total_tickets'] ?? 0; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Open:</span>
                        <strong class="text-info"><?php echo $stats['open_tickets'] ?? 0; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>In Progress:</span>
                        <strong class="text-warning"><?php echo $stats['in_progress'] ?? 0; ?></strong>
                        </div>
                    <div class="d-flex justify-content-between">
                        <span>Resolved:</span>
                        <strong class="text-success"><?php echo $stats['resolved'] ?? 0; ?></strong>
                    </div>
                </div>
            </div>
        </div>
        <!-- Edit Forms -->
    <div class="col-lg-8">
        <!-- Update Profile -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Update Profile</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label required">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small class="form-text text-muted">Email cannot be changed</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id" class="form-label">Employee ID</label>
                            <input type="text" class="form-control" id="employee_id" 
                                   value="<?php echo htmlspecialchars($user['employee_id']); ?>" disabled>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" name="department" 
                                   value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-key"></i> Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label required">Current Password</label>
                        <input type="password" class="form-control" id="current_password" 
                               name="current_password" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label required">New Password</label>
                            <input type="password" class="form-control" id="new_password" 
                                   name="new_password" required minlength="6">
                            <small class="form-text text-muted">At least 6 characters</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label required">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" required minlength="6">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-shield-lock"></i> Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>