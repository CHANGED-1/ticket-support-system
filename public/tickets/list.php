<?php
$pageTitle = 'Tickets';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Ticket.php';
require_once __DIR__ . '/../../classes/Category.php';

// Require login
requireLogin();

// Initialize classes
$ticketObj = new Ticket($db);
$categoryObj = new Category($db);

$isITStaff = $userObj->isITStaff();
$currentUserId = $userObj->getCurrentUserId();

// Get filter parameters
$filters = [];
$view = $_GET['view'] ?? 'my';
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$search = $_GET['search'] ?? '';
$assignedTo = $_GET['assigned_to'] ?? '';

// Apply filters based on user role
if ($isITStaff) {
    if ($view === 'all') {
        // Show all tickets for IT staff
        $pageTitle = 'All Tickets';
    } elseif ($assignedTo === 'me') {
        // Show only tickets assigned to current user
        $filters['assigned_to'] = $currentUserId;
        $pageTitle = 'My Assigned Tickets';
    }
} else {
    // Regular employees can only see their own tickets
    $filters['user_id'] = $currentUserId;
    $pageTitle = 'My Tickets';
}

// Apply additional filters
if (!empty($status)) {
    $filters['status'] = $status;
}

if (!empty($priority)) {
    $filters['priority'] = $priority;
}

if (!empty($category_id)) {
    $filters['category_id'] = $category_id;
}

if (!empty($search)) {
    $filters['search'] = $search;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$filters['limit'] = $perPage;
$filters['offset'] = $offset;

// Get tickets
$tickets = $ticketObj->getAll($filters);

// Get total count for pagination
$totalTickets = $ticketObj->count(array_diff_key($filters, ['limit' => '', 'offset' => '']));
$totalPages = ceil($totalTickets / $perPage);

// Get categories for filter
$categories = $categoryObj->getAll(true);
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-ticket-detailed"></i> <?php echo $pageTitle; ?></h2>
            <p class="text-muted">
                <?php echo $totalTickets; ?> ticket<?php echo $totalTickets !== 1 ? 's' : ''; ?> found
            </p>
        </div>
        <div class="col-auto">
            <a href="<?php echo SITE_URL; ?>/tickets/create.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Create New Ticket
            </a>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <?php if ($isITStaff): ?>
                <!-- View Toggle -->
                <div class="col-md-3">
                    <label class="form-label">View</label>
                    <select name="view" class="form-select" onchange="this.form.submit()">
                        <option value="my" <?php echo $view === 'my' ? 'selected' : ''; ?>>My Tickets</option>
                        <option value="all" <?php echo $view === 'all' ? 'selected' : ''; ?>>All Tickets</option>
                    </select>
                </div>
                
                <!-- Assigned To -->
                <div class="col-md-3">
                    <label class="form-label">Assignment</label>
                    <select name="assigned_to" class="form-select" onchange="this.form.submit()">
                        <option value="">All Assignments</option>
                        <option value="me" <?php echo $assignedTo === 'me' ? 'selected' : ''; ?>>Assigned to Me</option>
                    <option value="unassigned" <?php echo $assignedTo === 'unassigned' ? 'selected' : ''; ?>>Unassigned</option>
                </select>
            </div>
            <?php endif; ?>
            
            <!-- Status Filter -->
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="<?php echo STATUS_OPEN; ?>" <?php echo $status === STATUS_OPEN ? 'selected' : ''; ?>>Open</option>
                    <option value="<?php echo STATUS_IN_PROGRESS; ?>" <?php echo $status === STATUS_IN_PROGRESS ? 'selected' : ''; ?>>In Progress</option>
                    <option value="<?php echo STATUS_RESOLVED; ?>" <?php echo $status === STATUS_RESOLVED ? 'selected' : ''; ?>>Resolved</option>
                    <option value="<?php echo STATUS_CLOSED; ?>" <?php echo $status === STATUS_CLOSED ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            
            <!-- Priority Filter -->
            <div class="col-md-3">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select" onchange="this.form.submit()">
                    <option value="">All Priorities</option>
                    <option value="<?php echo PRIORITY_LOW; ?>" <?php echo $priority === PRIORITY_LOW ? 'selected' : ''; ?>>Low</option>
                    <option value="<?php echo PRIORITY_MEDIUM; ?>" <?php echo $priority === PRIORITY_MEDIUM ? 'selected' : ''; ?>>Medium</option>
                    <option value="<?php echo PRIORITY_HIGH; ?>" <?php echo $priority === PRIORITY_HIGH ? 'selected' : ''; ?>>High</option>
                    <option value="<?php echo PRIORITY_URGENT; ?>" <?php echo $priority === PRIORITY_URGENT ? 'selected' : ''; ?>>Urgent</option>
                </select>
            </div>
            
            <!-- Category Filter -->
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                            <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Search -->
            <div class="col-md-6">
                <label class="form-label">Search</label>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by ticket #, subject, or description..."
                           value="<?php echo htmlspecialchars($search); ?>"
                           onkeyup="searchTickets(this)">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>
            
            <!-- Clear Filters -->
            <div class="col-md-3 d-flex align-items-end">
                <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="btn btn-outline-danger w-100">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tickets Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($tickets)): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h5>No Tickets Found</h5>
                <p>No tickets match your current filters.</p>
                <?php if (!empty($search) || !empty($status) || !empty($priority) || !empty($category_id)): ?>
                <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="btn btn-primary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
                <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/tickets/create.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create Your First Ticket
                </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Subject</th>
                            <?php if ($isITStaff && $view === 'all'): ?>
                            <th>Created By</th>
                            <?php endif; ?>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <?php if ($isITStaff): ?>
                            <th>Assigned To</th>
                            <?php endif; ?>
                            <th>Created</th>
                            <th>Updated</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                        <tr class="ticket-row" onclick="goToTicket(<?php echo $ticket['id']; ?>)">
                            <td>
                                <span class="ticket-number">
                                    <?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 350px;">
                                    <strong><?php echo htmlspecialchars($ticket['subject']); ?></strong>
                                </div>
                            </td>
                            <?php if ($isITStaff && $view === 'all'): ?>
                            <td>
                                <div>
                                    <?php echo htmlspecialchars($ticket['user_name']); ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($ticket['department'] ?? 'N/A'); ?>
                                </small>
                            </td>
                            <?php endif; ?>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo htmlspecialchars($ticket['category_name'] ?? 'Uncategorized'); ?>
                                </span>
                            </td>
                            <td><?php echo getPriorityBadge($ticket['priority']); ?></td>
                            <td><?php echo getStatusBadge($ticket['status']); ?></td>
                            <?php if ($isITStaff): ?>
                            <td>
                                <?php if ($ticket['assigned_name']): ?>
                                    <i class="bi bi-person-check text-success"></i> 
                                    <small><?php echo htmlspecialchars($ticket['assigned_name']); ?></small>
                                <?php else: ?>
                                    <span class="text-muted">
                                        <i class="bi bi-dash-circle"></i> Unassigned
                                    </span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td>
                                <small><?php echo timeAgo($ticket['created_at']); ?></small>
                            </td>
                            <td>
                                <small><?php echo timeAgo($ticket['updated_at']); ?></small>
                            </td>
                            <td>
                                <a href="<?php echo SITE_URL; ?>/tickets/view.php?id=<?php echo $ticket['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" 
                                   onclick="event.stopPropagation();">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="card-footer">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <!-- Previous Page -->
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                <i class="bi bi-chevron-left"></i> Previous
                            </a>
                        </li>
                        
                        <!-- Page Numbers -->
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        if ($startPage > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=1&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">1</a>
                            </li>
                            <?php if ($startPage > 2): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $totalPages; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                    <?php echo $totalPages; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Next Page -->
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_diff_key($_GET, ['page' => ''])); ?>">
                                Next <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</div>
<script>
// Add click handler for ticket rows
document.addEventListener('DOMContentLoaded', function() {
    const ticketRows = document.querySelectorAll('.ticket-row');
    ticketRows.forEach(function(row) {
        row.style.cursor = 'pointer';
    });
});
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>