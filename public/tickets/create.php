<?php
$pageTitle = 'Create New Ticket';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Ticket.php';
require_once __DIR__ . '/../../classes/Category.php';

// Require login
requireLogin();

// Initialize classes
$ticketObj = new Ticket($db);
$categoryObj = new Category($db);

// Get active categories
$categories = $categoryObj->getAll(true);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // Validate input
        $subject = sanitize($_POST['subject'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $priority = sanitize($_POST['priority'] ?? PRIORITY_MEDIUM);
        
        if (empty($subject)) {
            $errors[] = 'Subject is required';
        } elseif (strlen($subject) < 5) {
            $errors[] = 'Subject must be at least 5 characters';
        }
        
        if (empty($description)) {
            $errors[] = 'Description is required';
        } elseif (strlen($description) < 20) {
            $errors[] = 'Description must be at least 20 characters';
        }
        
        if (empty($category_id)) {
            $errors[] = 'Please select a category';
        }
        
        if (!in_array($priority, [PRIORITY_LOW, PRIORITY_MEDIUM, PRIORITY_HIGH, PRIORITY_URGENT])) {
            $errors[] = 'Invalid priority selected';
        }
        
        // If no errors, create ticket
        if (empty($errors)) {
            try {
                $ticketData = [
                    'user_id' => $userObj->getCurrentUserId(),
                    'category_id' => $category_id,
                    'subject' => $subject,
                    'description' => $description,
                    'priority' => $priority
                ];
                
                $ticketId = $ticketObj->create($ticketData);
                
                // Handle file upload if present
                if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = handleFileUpload($_FILES['attachment'], $ticketId);
                    
                    if ($uploadResult['success']) {
                        // Save attachment to database
                        $sql = "INSERT INTO attachments (ticket_id, filename, filepath, filesize, uploaded_by) 
                                VALUES (?, ?, ?, ?, ?)";
                        $db->query($sql, [
                            $ticketId,
                            $uploadResult['filename'],
                            $uploadResult['filepath'],
                            $uploadResult['filesize'],
                            $userObj->getCurrentUserId()
                        ]);
                    }
                }
                
                setFlashMessage('Ticket created successfully! Your ticket number is: ' . $ticketData['subject'], 'success');
                redirect('../tickets/view.php?id=' . $ticketId);
                
            } catch (Exception $e) {
                $errors[] = 'Failed to create ticket. Please try again.';
            }
        }
    }
}

// Generate CSRF token
$csrfToken = generateCSRFToken();
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-plus-circle"></i> Create New Ticket</h2>
                    <p class="text-muted">Submit a new IT support request</p>
                </div>
                <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
            </div>
            
            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <h6><i class="bi bi-exclamation-triangle"></i> Please fix the following errors:</h6>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <!-- Ticket Form -->
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        
                        <!-- Subject -->
                        <div class="mb-3">
                            <label for="subject" class="form-label required">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" 
                                   placeholder="Brief description of your issue" 
                                   value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
                                   required minlength="5" maxlength="255">
                            <div class="form-text">
                                Provide a clear, concise summary of your issue
                            </div>
                            <div class="invalid-feedback">
                                Subject must be at least 5 characters long
                            </div>
                        </div>
                        
                        <!-- Category -->
                        <div class="mb-3">
                            <label for="category_id" class="form-label required">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select a category...</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                    <?php if ($category['description']): ?>
                                        - <?php echo htmlspecialchars($category['description']); ?>
                                    <?php endif; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">
                                Please select a category
                            </div>
                        </div>
                        
                        <!-- Priority -->
                        <div class="mb-3">
                            <label for="priority" class="form-label required">Priority</label>
                            <select class="form-select" id="priority" name="priority" required>
                                <option value="<?php echo PRIORITY_LOW; ?>" 
                                        <?php echo (isset($_POST['priority']) && $_POST['priority'] === PRIORITY_LOW) ? 'selected' : ''; ?>>
                                    Low - Can wait, minor inconvenience
                                </option>
                                <option value="<?php echo PRIORITY_MEDIUM; ?>" selected
                                        <?php echo (!isset($_POST['priority']) || $_POST['priority'] === PRIORITY_MEDIUM) ? 'selected' : ''; ?>>
                                    Medium - Normal issue, work can continue
                                </option>
                                <option value="<?php echo PRIORITY_HIGH; ?>"
                                        <?php echo (isset($_POST['priority']) && $_POST['priority'] === PRIORITY_HIGH) ? 'selected' : ''; ?>>
                                    High - Significant impact on work
                                </option>
                                <option value="<?php echo PRIORITY_URGENT; ?>"
                                        <?php echo (isset($_POST['priority']) && $_POST['priority'] === PRIORITY_URGENT) ? 'selected' : ''; ?>>
                                    Urgent - Cannot work, critical issue
                                </option>
                            </select>
                            <div class="form-text">
                                Select the urgency level based on how the issue impacts your work
                            </div>
                        </div>
                        
                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label required">Description</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="8" required minlength="20" maxlength="2000"
                                      placeholder="Provide detailed information about your issue:
- What were you trying to do?
- What happened instead?
- Any error messages?
- Steps to reproduce the issue"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <div class="form-text">
                                The more details you provide, the faster we can help you
                            </div>
                            <div class="invalid-feedback">
                                Description must be at least 20 characters long
                            </div>
                        </div>
                        
                        <!-- File Attachment -->
                        <div class="mb-3">
                            <label for="attachment" class="form-label">Attachment (Optional)</label>
                            <input type="file" class="form-control" id="attachment" name="attachment" 
                                   accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.txt"
                                   onchange="previewFile(this)">
                            <div class="form-text">
                                Max file size: 5MB. Allowed types: JPG, PNG, PDF, DOC, DOCX, TXT
                            </div>
                            <div id="file-preview" class="mt-2"></div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> Submit Ticket
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Help Text -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6><i class="bi bi-info-circle"></i> Tips for Getting Quick Support</h6>
                    <ul class="mb-0 small">
                        <li>Be specific and provide as much detail as possible</li>
                        <li>Include any error messages you see</li>
                        <li>Attach screenshots if they help explain the issue</li>
                        <li>Mention what you've already tried to fix the problem</li>
                        <li>Set the correct priority to help us respond appropriately</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>