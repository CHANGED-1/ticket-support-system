<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';

// Require admin access
requireAdmin();

$errors = [];
$success = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        try {
            if ($action === 'create_user') {
                $employeeId = sanitize($_POST['employee_id'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $fullName = sanitize($_POST['full_name'] ?? '');
                $department = sanitize($_POST['department'] ?? '');
                $role = sanitize($_POST['role'] ?? ROLE_EMPLOYEE);
                $password = $_POST['password'] ?? '';
                
                // Validation
                if (empty($employeeId) || empty($email) || empty($fullName) || empty($password)) {
                    $errors[] = 'All required fields must be filled';
                } elseif (!isValidEmail($email)) {
                    $errors[] = 'Invalid email address';
                } elseif (strlen($password) < 6) {
                    $errors[] = 'Password must be at least 6 characters';
                } else {
                    // Check if email or employee ID already exists
                    $checkSql = "SELECT id FROM users WHERE email = ? OR employee_id = ?";
                    $check = $db->query($checkSql, [$email, $employeeId])->fetch();
                    
                    if ($check) {
                        $errors[] = 'Email or Employee ID already exists';
                    } else {
                        $userData = [
                            'employee_id' => $employeeId,
                            'email' => $email,
                            'password' => $password,
                            'full_name' => $fullName,
                            'department' => $department,
                            'role' => $role
                        ];
                        
                        $userObj->create($userData);
                        setFlashMessage('User created successfully', 'success');
                        redirect('users.php');
                    }
                }
            } elseif ($action === 'toggle_status') {
                $userId = (int)($_POST['user_id'] ?? 0);
                $isActive = (int)($_POST['is_active'] ?? 0);
                
                $sql = "UPDATE users SET is_active = ? WHERE id = ?";
                $db->query($sql, [$isActive, $userId]);
                
                setFlashMessage('User status updated successfully', 'success');
                redirect('users.php');
            } elseif ($action === 'update_role') {
                $userId = (int)($_POST['user_id'] ?? 0);
                $newRole = sanitize($_POST['role'] ?? '');
                
                $sql = "UPDATE users SET role = ? WHERE id = ?";
                $db->query($sql, [$newRole, $userId]);
                
                setFlashMessage('User role updated successfully', 'success');
                redirect('users.php');
            } elseif ($action === 'reset_password') {
                $userId = (int)($_POST['user_id'] ?? 0);
                $newPassword = $_POST['new_password'] ?? '';
                
                if (strlen($newPassword) < 6) {
                    $errors[] = 'Password must be at least 6 characters';
                } else {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET password = ? WHERE id = ?";
                    $db->query($sql, [$hashedPassword, $userId]);
                    
                    setFlashMessage('Password reset successfully', 'success');
                    redirect('users.php');
                }
            }
        } catch (Exception $e) {
            $errors[] = 'An error occurred: ' . $e->getMessage();
        }
    }
}

// Get all users
$searchQuery = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($searchQuery)) {
    $sql .= " AND (full_name LIKE ? OR email LIKE ? OR employee_id LIKE ?)";
    $searchTerm = "%{$searchQuery}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($roleFilter)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC";

$users = $db->query($sql, $params)->fetchAll();

// Count users by role
$statsSql = "SELECT 
                SUM(CASE WHEN role = ? THEN 1 ELSE 0 END) as employees,
                SUM(CASE WHEN role = ? THEN 1 ELSE 0 END) as it_staff,
                SUM(CASE WHEN role = ? THEN 1 ELSE 0 END) as admins,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
             FROM users";
$userStats = $db->query($statsSql, [ROLE_EMPLOYEE, ROLE_IT_STAFF, ROLE_ADMIN])->fetch();

// Generate CSRF token
$csrfToken = generateCSRFToken();
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-people"></i> User Management</h2>
            <p class="text-muted">Manage system users and permissions</p>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                <i class="bi bi-person-plus"></i> Add New User
            </button>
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
    
    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stat-card border-start border-primary border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Total Users</div>
                            <div class="h3 mb-0"><?php echo count($users); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-people text-primary" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card border-start border-info border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Employees</div>
                            <div class="h3 mb-0"><?php echo $userStats['employees'] ?? 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-person text-info" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card border-start border-warning border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">IT Staff</div>
                            <div class="h3 mb-0"><?php echo $userStats['it_staff'] ?? 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-shield-check text-warning" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Active</div>
                            <div class="h3 mb-0"><?php echo $userStats['active'] ?? 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by name, email, or employee ID..."
                           value="<?php echo htmlspecialchars($searchQuery); ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        <option value="<?php echo ROLE_EMPLOYEE; ?>" <?php echo $roleFilter === ROLE_EMPLOYEE ? 'selected' : ''; ?>>Employee</option>
                        <option value="<?php echo ROLE_IT_STAFF; ?>" <?php echo $roleFilter === ROLE_IT_STAFF ? 'selected' : ''; ?>>IT Staff</option>
                        <option value="<?php echo ROLE_ADMIN; ?>" <?php echo $roleFilter === ROLE_ADMIN ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Search
                    </button>
                    <a href="users.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">All Users</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($user['employee_id']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
                            <td>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" class="form-select form-select-sm" 
                                            onchange="if(confirm('Change user role?')) this.form.submit();"
                                            <?php echo $user['id'] == $currentUserId ? 'disabled' : ''; ?>>
                                        <option value="<?php echo ROLE_EMPLOYEE; ?>" 
                                                <?php echo $user['role'] === ROLE_EMPLOYEE ? 'selected' : ''; ?>>
                                            Employee
                                        </option>
                                        <option value="<?php echo ROLE_IT_STAFF; ?>" 
                                                <?php echo $user['role'] === ROLE_IT_STAFF ? 'selected' : ''; ?>>
                                            IT Staff
                                        </option>
                                        <option value="<?php echo ROLE_ADMIN; ?>" 
                                                <?php echo $user['role'] === ROLE_ADMIN ? 'selected' : ''; ?>>
                                            Admin
                                        </option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small>
                                    <?php echo $user['last_login'] ? timeAgo($user['last_login']) : 'Never'; ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <!-- Toggle Status -->
                                    <?php if ($user['id'] != $currentUserId): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="is_active" value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                                        <button type="submit" class="btn btn-outline-<?php echo $user['is_active'] ? 'danger' : 'success'; ?>"
                                                onclick="return confirm('<?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?> this user?');">
                                            <i class="bi bi-<?php echo $user['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
                                        </button>
                                    </form>
                                    
                                    <!-- Reset Password -->
                                    <button type="button" class="btn btn-outline-warning" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#resetPasswordModal<?php echo $user['id']; ?>">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Reset Password Modal -->
                        <div class="modal fade" id="resetPasswordModal<?php echo $user['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Reset Password</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            
                                            <p>Reset password for: <strong><?php echo htmlspecialchars($user['full_name']); ?></strong></p>
                                            
                                            <div class="mb-3">
                                                <label class="form-label required">New Password</label>
                                                <input type="password" class="form-control" name="new_password" 
                                                       required minlength="6">
                                                <small class="form-text text-muted">At least 6 characters</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-warning">Reset Password</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus"></i> Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="create_user">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id" class="form-label required">Employee ID</label>
                            <input type="text" class="form-control" id="employee_id" name="employee_id" 
                                   placeholder="EMP001" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label required">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="user@company.com" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label required">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   placeholder="John Doe" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" name="department" 
                                   placeholder="IT, Sales, HR, etc.">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label required">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="<?php echo ROLE_EMPLOYEE; ?>">Employee</option>
                                <option value="<?php echo ROLE_IT_STAFF; ?>">IT Staff</option>
                                <option value="<?php echo ROLE_ADMIN; ?>">Admin</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label required">Password</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   required minlength="6">
                            <small class="form-text text-muted">At least 6 characters</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>