<?php
$pageTitle = 'Category Management';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Category.php';

// Require admin access
requireAdmin();

// Initialize category class
$categoryObj = new Category($db);

$errors = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        try {
            if ($action === 'create_category') {
                $name = sanitize($_POST['name'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                
                if (empty($name)) {
                    $errors[] = 'Category name is required';
                } else {
                    $categoryObj->create($name, $description);
                    setFlashMessage('Category created successfully', 'success');
                    redirect('categories.php');
                }
            } elseif ($action === 'update_category') {
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $name = sanitize($_POST['name'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                
                if (empty($name)) {
                    $errors[] = 'Category name is required';
                } else {
                    $categoryObj->update($categoryId, $name, $description);
                    setFlashMessage('Category updated successfully', 'success');
                    redirect('categories.php');
                }
            } elseif ($action === 'toggle_status') {
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $isActive = (int)($_POST['is_active'] ?? 0);
                
                $sql = "UPDATE categories SET is_active = ? WHERE id = ?";
                $db->query($sql, [$isActive, $categoryId]);
                
                setFlashMessage('Category status updated successfully', 'success');
                redirect('categories.php');
            }
        } catch (Exception $e) {
            $errors[] = 'An error occurred: ' . $e->getMessage();
        }
    }
}

// Get all categories
$categories = $categoryObj->getAll(false);

// Get ticket count per category
$ticketCountSql = "SELECT category_id, COUNT(*) as count 
                   FROM tickets 
                   GROUP BY category_id";
$ticketCounts = $db->query($ticketCountSql)->fetchAll(PDO::FETCH_KEY_PAIR);

// Generate CSRF token
$csrfToken = generateCSRFToken();
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-tags"></i> Category Management</h2>
            <p class="text-muted">Manage ticket categories</p>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                <i class="bi bi-plus-circle"></i> Add New Category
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
        <div class="col-md-4">
            <div class="card stat-card border-start border-primary border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Total Categories</div>
                            <div class="h3 mb-0"><?php echo count($categories); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-tags text-primary" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Active Categories</div>
                            <div class="h3 mb-0">
                                <?php echo count(array_filter($categories, function($cat) { return $cat['is_active']; })); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card stat-card border-start border-info border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Total Tickets</div>
                            <div class="h3 mb-0"><?php echo array_sum($ticketCounts); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-ticket-detailed text-info" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Categories Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">All Categories</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Ticket Count</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><strong><?php echo $category['id']; ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($category['description'] ?? 'No description'); ?>
                            </td>
                            <td>
                                <span class="badge bg-info">
                                    <?php echo $ticketCounts[$category['id']] ?? 0; ?> tickets
                                </span>
                            </td>
                            <td>
                                <?php if ($category['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <!-- Edit -->
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editCategoryModal<?php echo $category['id']; ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    
                                    <!-- Toggle Status -->
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                        <input type="hidden" name="is_active" value="<?php echo $category['is_active'] ? 0 : 1; ?>">
                                        <button type="submit" class="btn btn-outline-<?php echo $category['is_active'] ? 'danger' : 'success'; ?>"
                                                onclick="return confirm('<?php echo $category['is_active'] ? 'Deactivate' : 'Activate'; ?> this category?');">
                                            <i class="bi bi-<?php echo $category['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
</button>
</form>
</div>
</td>
</tr>
<!-- 

</tbody>
</table>
</div> -->

<!-- Edit Category Modal -->
                    <div class="modal fade" id="editCategoryModal<?php echo $category['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Category</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                        <input type="hidden" name="action" value="update_category">
                                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label required">Category Name</label>
                                            <input type="text" class="form-control" name="name" 
                                                   value="<?php echo htmlspecialchars($category['name']); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Update Category</button>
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
<!-- Create Category Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Create New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="create_category">
                    <div class="mb-3">
                    <label for="name" class="form-label required">Category Name</label>
                    <input type="text" class="form-control" id="name" name="name" 
                           placeholder="e.g., Hardware, Software, Network" required>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"
                              placeholder="Brief description of this category"></textarea>
                    <small class="form-text text-muted">Optional: Describe what type of tickets belong to this category</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Category</button>
            </div>
        </form>
    </div>
</div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>