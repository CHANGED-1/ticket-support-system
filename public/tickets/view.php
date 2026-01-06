<?php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Ticket.php';
require_once __DIR__ . '/../../classes/Category.php';

// Require login
requireLogin();

// Initialize classes
$ticketObj = new Ticket($db);
$categoryObj = new Category($db);

// Get ticket ID
$ticketId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$ticketId) {
    setFlashMessage('Invalid ticket ID', 'danger');
    redirect('../tickets/list.php');
}

// Get ticket details
$ticket = $ticketObj->getById($ticketId);

if (!$ticket) {
    setFlashMessage('Ticket not found', 'danger');
    redirect('../tickets/list.php');
}

// Check permissions - employees can only view their own tickets
$isITStaff = $userObj->isITStaff();
$currentUserId = $userObj->getCurrentUserId();

if (!$isITStaff && $ticket['user_id'] != $currentUserId) {
    setFlashMessage('You do not have permission to view this ticket', 'danger');
    redirect('../tickets/list.php');
}

// Get ticket comments
$comments = $ticketObj->getComments($ticketId, $isITStaff);

// Get IT staff for assignment dropdown
$itStaff = $userObj->getITStaff();

// Handle form submissions
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        try {
            switch ($action) {
                case 'add_comment':
                    $comment = sanitize($_POST['comment'] ?? '');
                    $isInternal = isset($_POST['is_internal']) && $isITStaff ? 1 : 0;
                    
                    if (empty($comment)) {
                        $errors[] = 'Comment cannot be empty';
                    } elseif (strlen($comment) < 5) {
                        $errors[] = 'Comment must be at least 5 characters';
                    } else {
                        $ticketObj->addComment($ticketId, $currentUserId, $comment, $isInternal);
                        setFlashMessage('Comment added successfully', 'success');
                        redirect('view.php?id=' . $ticketId);
                    }
                    break;
                
                case 'update_status':
                    if (!$isITStaff) {
                        $errors[] = 'Only IT staff can update status';
                    } else {
                        $newStatus = sanitize($_POST['status'] ?? '');
                        $ticketObj->updateStatus($ticketId, $newStatus);
                        
                        // Add system comment
                        $statusComment = "Status changed to: " . ucfirst(str_replace('_', ' ', $newStatus));
                        $ticketObj->addComment($ticketId, $currentUserId, $statusComment, true);
                        
                        setFlashMessage('Status updated successfully', 'success');
                        redirect('view.php?id=' . $ticketId);
                    }
                    break;
                
                case 'assign_ticket':
                    if (!$isITStaff) {
                        $errors[] = 'Only IT staff can assign tickets';
                    } else {
                        $assignTo = (int)($_POST['assign_to'] ?? 0);
                        $ticketObj->assign($ticketId, $assignTo);
                        
                        // Get assigned user name
                        $assignedUser = $userObj->getById($assignTo);
                        $assignComment = "Ticket assigned to: " . $assignedUser['full_name'];
                        $ticketObj->addComment($ticketId, $currentUserId, $assignComment, true);
                        
                        setFlashMessage('Ticket assigned successfully', 'success');
                        redirect('view.php?id=' . $ticketId);
                    }
                    break;
                
                case 'update_priority':
                    if (!$isITStaff) {
                        $errors[] = 'Only IT staff can update priority';
                    } else {
                        $newPriority = sanitize($_POST['priority'] ?? '');
                        $ticketObj->updatePriority($ticketId, $newPriority);
                        
                        // Add system comment
                        $priorityComment = "Priority changed to: " . ucfirst($newPriority);
                        $ticketObj->addComment($ticketId, $currentUserId, $priorityComment, true);
                        
                        setFlashMessage('Priority updated successfully', 'success');
                        redirect('view.php?id=' . $ticketId);
                    }
                    break;
            }
        } catch (Exception $e) {
            $errors[] = 'An error occurred. Please try again.';
        }
    }
    
    // Refresh ticket data after updates
    $ticket = $ticketObj->getById($ticketId);
    $comments = $ticketObj->getComments($ticketId, $isITStaff);
}

// Generate CSRF token
$csrfToken = generateCSRFToken();

$pageTitle = 'Ticket #' . $ticket['ticket_number'];
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/tickets/list.php">Tickets</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($ticket['ticket_number']); ?></li>
                </ol>
            </nav>
            <h2>
                <i class="bi bi-ticket-detailed"></i> 
                Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
            </h2>
        </div>
        <div class="col-auto">
            <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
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
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Ticket Details Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> Ticket Details
                        </h5>
                        <div>
                            <?php echo getStatusBadge($ticket['status']); ?>
                            <?php echo getPriorityBadge($ticket['priority']); ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Subject -->
                    <div class="mb-3">
                        <h4><?php echo htmlspecialchars($ticket['subject']); ?></h4>
                    </div>
                    
                    <!-- Description -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description:</label>
                        <div class="p-3 bg-light rounded">
                            <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                        </div>
                    </div>
                    
                    <!-- Attachments -->
                    <?php
                    $attachmentSql = "SELECT * FROM attachments WHERE ticket_id = ?";
                    $attachments = $db->query($attachmentSql, [$ticketId])->fetchAll();
                    
                    if (!empty($attachments)):
                    ?>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Attachments:</label>
                        <div class="list-group">
                            <?php foreach ($attachments as $attachment): ?>
                            <a href="<?php echo SITE_URL; ?>/../assets/uploads/<?php echo $attachment['filepath']; ?>" 
                               class="list-group-item list-group-item-action" 
                               target="_blank">
                                <i class="bi bi-file-earmark"></i> 
                                <?php echo htmlspecialchars($attachment['filename']); ?>
                                <span class="text-muted">
                                    (<?php echo number_format($attachment['filesize'] / 1024, 2); ?> KB)
                                </span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Comments Section -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-chat-left-text"></i> 
                        Comments & Updates (<?php echo count($comments); ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Existing Comments -->
                    <?php if (empty($comments)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-chat-square-dots" style="font-size: 3rem;"></i>
                            <p class="mt-2">No comments yet. Be the first to comment!</p>
                        </div>
                    <?php else: ?>
                        <div class="comments-list">
                            <?php foreach ($comments as $comment): ?>
                            <div class="comment-box <?php echo $comment['is_internal'] ? 'comment-internal' : ''; ?>">
                                <div class="comment-header">
                                    <div>
                                        <span class="comment-author">
                                            <i class="bi bi-person-circle"></i>
                                            <?php echo htmlspecialchars($comment['user_name']); ?>
                                        </span>
                                        <?php if ($comment['is_internal']): ?>
                                            <span class="badge bg-warning text-dark ms-2">
                                                <i class="bi bi-lock"></i> Internal Note
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($comment['user_role'] === ROLE_IT_STAFF || $comment['user_role'] === ROLE_ADMIN): ?>
                                            <span class="badge bg-info text-dark ms-2">
                                                <i class="bi bi-shield-check"></i> IT Staff
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="comment-time">
                                        <i class="bi bi-clock"></i>
                                        <?php echo timeAgo($comment['created_at']); ?>
                                    </span>
                                </div>
                                <div class="comment-body">
                                    <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Add Comment Form -->
                    <?php if ($ticket['status'] !== STATUS_CLOSED): ?>
                    <div class="mt-4">
                        <h6 class="mb-3">Add Comment</h6>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="action" value="add_comment">
                            
                            <div class="mb-3">
                                <textarea class="form-control" name="comment" rows="4" 
                                          placeholder="Enter your comment..." required minlength="5"></textarea>
                            </div>
                            
                            <?php if ($isITStaff): ?>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="is_internal" id="is_internal">
                                <label class="form-check-label" for="is_internal">
                                    <i class="bi bi-lock"></i> Internal note (visible only to IT staff)
                                </label>
                            </div>
                            <?php endif; ?>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> Post Comment
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info mt-4">
                        <i class="bi bi-info-circle"></i> This ticket is closed. Comments are disabled.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Ticket Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-square"></i> Ticket Information</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small">Ticket Number:</label>
                        <div class="fw-bold"><?php echo htmlspecialchars($ticket['ticket_number']); ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Status:</label>
                        <div><?php echo getStatusBadge($ticket['status']); ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Priority:</label>
                        <div><?php echo getPriorityBadge($ticket['priority']); ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Category:</label>
                        <div>
                            <span class="badge bg-secondary">
                                <?php echo htmlspecialchars($ticket['category_name'] ?? 'Uncategorized'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Created By:</label>
                        <div>
                            <strong><?php echo htmlspecialchars($ticket['user_name']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($ticket['user_email']); ?></small>
                            <?php if ($ticket['user_department']): ?>
                                <br><small class="text-muted">
                                    <i class="bi bi-building"></i> <?php echo htmlspecialchars($ticket['user_department']); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Assigned To:</label>
                        <div>
                            <?php if ($ticket['assigned_name']): ?>
                                <i class="bi bi-person-check text-success"></i>
                                <strong><?php echo htmlspecialchars($ticket['assigned_name']); ?></strong>
                            <?php else: ?>
                                <span class="text-muted">
                                    <i class="bi bi-dash-circle"></i> Not assigned yet
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Created:</label>
                        <div>
                            <?php echo formatDate($ticket['created_at']); ?>
                            <br><small class="text-muted">(<?php echo timeAgo($ticket['created_at']); ?>)</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Last Updated:</label>
                        <div>
                            <?php echo formatDate($ticket['updated_at']); ?>
                            <br><small class="text-muted">(<?php echo timeAgo($ticket['updated_at']); ?>)</small>
                        </div>
                    </div>
                    
                    <?php if ($ticket['resolved_at']): ?>
                    <div class="mb-3">
                        <label class="text-muted small">Resolved:</label>
                        <div>
                            <?php echo formatDate($ticket['resolved_at']); ?>
                            <br><small class="text-muted">(<?php echo timeAgo($ticket['resolved_at']); ?>)</small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- IT Staff Actions -->
            <?php if ($isITStaff): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-tools"></i> IT Staff Actions</h6>
                </div>
                <div class="card-body">
                    <!-- Update Status -->
                    <form method="POST" action="" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="action" value="update_status">
                        
                        <label class="form-label small fw-bold">Update Status:</label>
                        <div class="input-group input-group-sm">
                            <select class="form-select" name="status" required>
                                <option value="<?php echo STATUS_OPEN; ?>" <?php echo $ticket['status'] === STATUS_OPEN ? 'selected' : ''; ?>>
                                    Open
                                </option>
                                <option value="<?php echo STATUS_IN_PROGRESS; ?>" <?php echo $ticket['status'] === STATUS_IN_PROGRESS ? 'selected' : ''; ?>>
                                    In Progress
                                </option>
                                <option value="<?php echo STATUS_RESOLVED; ?>" <?php echo $ticket['status'] === STATUS_RESOLVED ? 'selected' : ''; ?>>
                                    Resolved
                                </option>
                                <option value="<?php echo STATUS_CLOSED; ?>" <?php echo $ticket['status'] === STATUS_CLOSED ? 'selected' : ''; ?>>
                                    Closed
                                </option>
                            </select>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check"></i>
                            </button>
                        </div>
                    </form>
                    
                    <hr>
                    
                    <!-- Assign Ticket -->
                    <form method="POST" action="" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="action" value="assign_ticket">
                        
                        <label class="form-label small fw-bold">Assign To:</label>
                        <div class="input-group input-group-sm">
                            <select class="form-select" name="assign_to" required>
                                <option value="">Select IT Staff...</option>
                                <?php foreach ($itStaff as $staff): ?>
                                <option value="<?php echo $staff['id']; ?>"
                                        <?php echo $ticket['assigned_to'] == $staff['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($staff['full_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-person-plus"></i>
                            </button>
                        </div>
                    </form>
                    
                    <hr>
                    
                    <!-- Update Priority -->
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="action" value="update_priority">
                        
                        <label class="form-label small fw-bold">Update Priority:</label>
                        <div class="input-group input-group-sm">
                            <select class="form-select" name="priority" required>
                                <option value="<?php echo PRIORITY_LOW; ?>" <?php echo $ticket['priority'] === PRIORITY_LOW ? 'selected' : ''; ?>>
                                    Low
                                </option>
                                <option value="<?php echo PRIORITY_MEDIUM; ?>" <?php echo $ticket['priority'] === PRIORITY_MEDIUM ? 'selected' : ''; ?>>
                                    Medium
                                </option>
                                <option value="<?php echo PRIORITY_HIGH; ?>" <?php echo $ticket['priority'] === PRIORITY_HIGH ? 'selected' : ''; ?>>
                                    High
                                </option>
                                <option value="<?php echo PRIORITY_URGENT; ?>" <?php echo $ticket['priority'] === PRIORITY_URGENT ? 'selected' : ''; ?>>
                                    Urgent
                                </option>
                            </select>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <?php if ($isITStaff): ?>
                        <a href="<?php echo SITE_URL; ?>/tickets/list.php?view=all" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-list-task"></i> All Tickets
                        </a>
                        <a href="<?php echo SITE_URL; ?>/tickets/list.php?assigned_to=me" class="btn btn-outline-warning btn-sm">
                            <i class="bi bi-person-check"></i> My Assigned
                        </a>
                        <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-list-task"></i> My Tickets
                        </a>
                        <a href="<?php echo SITE_URL; ?>/tickets/create.php" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-plus-circle"></i> New Ticket
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>