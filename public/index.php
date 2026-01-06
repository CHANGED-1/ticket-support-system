<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Ticket.php';

// Require login
requireLogin();

// Initialize ticket class
$ticketObj = new Ticket($db);

// Get dashboard statistics
$isITStaff = $userObj->isITStaff();
$currentUserId = $userObj->getCurrentUserId();

if ($isITStaff) {
    $stats = $ticketObj->getStats(null, true);
    $recentTickets = $ticketObj->getAll(['limit' => 10, 'offset' => 0]);
} else {
    $stats = $ticketObj->getStats($currentUserId, false);
    $recentTickets = $ticketObj->getAll([
        'user_id' => $currentUserId,
        'limit' => 10,
        'offset' => 0
    ]);
}
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-speedometer2"></i> Dashboard</h2>
            <p class="text-muted">Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</p>
        </div>
        <div class="col-auto">
            <a href="<?php echo SITE_URL; ?>/tickets/create.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Create New Ticket
            </a>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <?php if ($isITStaff): ?>
            <!-- IT Staff Statistics -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-primary border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">Open Tickets</div>
                                <div class="h3 mb-0"><?php echo $stats['open_tickets'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-primary">
                                    <i class="bi bi-ticket-detailed"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-warning border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">In Progress</div>
                                <div class="h3 mb-0"><?php echo $stats['in_progress'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-warning">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-success border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">Resolved Today</div>
                                <div class="h3 mb-0"><?php echo $stats['resolved_today'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-success">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-danger border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">Urgent Tickets</div>
                                <div class="h3 mb-0"><?php echo $stats['urgent_tickets'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-danger">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Employee Statistics -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-primary border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">Open Tickets</div>
                                <div class="h3 mb-0"><?php echo $stats['open_tickets'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-primary">
                                    <i class="bi bi-ticket-detailed"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-warning border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">In Progress</div>
                                <div class="h3 mb-0"><?php echo $stats['in_progress'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-warning">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-success border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">Resolved</div>
                                <div class="h3 mb-0"><?php echo $stats['resolved'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-success">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-start border-info border-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <div class="text-uppercase text-muted small mb-1">Total Tickets</div>
                                <div class="h3 mb-0"><?php echo $stats['total_tickets'] ?? 0; ?></div>
                            </div>
                            <div class="col-auto">
                                <div class="stat-icon bg-info">
                                    <i class="bi bi-list-task"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Tickets -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history"></i> Recent Tickets
                    </h5>
                    <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="btn btn-sm btn-outline-primary">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentTickets)): ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5>No Tickets Yet</h5>
                            <p>You haven't created any support tickets yet.</p>
                            <a href="<?php echo SITE_URL; ?>/tickets/create.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Create Your First Ticket
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Ticket #</th>
                                        <th>Subject</th>
                                        <?php if ($isITStaff): ?>
                                        <th>Created By</th>
                                        <?php endif; ?>
                                        <th>Category</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <?php if ($isITStaff): ?>
                                        <th>Assigned To</th>
                                        <?php endif; ?>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentTickets as $ticket): ?>
                                    <tr class="ticket-row" onclick="goToTicket(<?php echo $ticket['id']; ?>)">
                                        <td>
                                            <span class="ticket-number">
                                                <?php echo htmlspecialchars($ticket['ticket_number']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 300px;">
                                                <?php echo htmlspecialchars($ticket['subject']); ?>
                                            </div>
                                        </td>
                                        <?php if ($isITStaff): ?>
                                        <td>
                                            <?php echo htmlspecialchars($ticket['user_name']); ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($ticket['department'] ?? 'N/A'); ?></small>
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
                                                <?php echo htmlspecialchars($ticket['assigned_name']); ?>
                                            <?php else: ?>
                                                <span class="text-muted"><i class="bi bi-dash-circle"></i> Unassigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php endif; ?>
                                        <td>
                                            <small><?php echo timeAgo($ticket['created_at']); ?></small>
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
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($isITStaff): ?>
    <!-- Quick Actions for IT Staff -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="<?php echo SITE_URL; ?>/tickets/list.php?status=open" class="btn btn-outline-primary w-100 mb-2">
                                <i class="bi bi-ticket-detailed"></i> View Open Tickets
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?php echo SITE_URL; ?>/tickets/list.php?assigned_to=me" class="btn btn-outline-warning w-100 mb-2">
                                <i class="bi bi-person-check"></i> My Assigned Tickets
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?php echo SITE_URL; ?>/tickets/list.php?priority=urgent" class="btn btn-outline-danger w-100 mb-2">
                                <i class="bi bi-exclamation-triangle"></i> Urgent Tickets
                            </a>
                        </div>
                        <?php if ($userObj->hasRole(ROLE_ADMIN)): ?>
                        <div class="col-md-3">
                            <a href="<?php echo SITE_URL; ?>/admin/reports.php" class="btn btn-outline-success w-100 mb-2">
                                <i class="bi bi-graph-up"></i> View Reports
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>