<?php
$pageTitle = 'Reports & Analytics';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Ticket.php';
require_once __DIR__ . '/../../classes/Category.php';

// Require admin access
requireAdmin();

// Initialize classes
$ticketObj = new Ticket($db);
$categoryObj = new Category($db);

// Get date range filters
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Overall Statistics
$overallStatsSql = "SELECT 
    COUNT(*) as total_tickets,
    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as open_tickets,
    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress_tickets,
    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as resolved_tickets,
    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed_tickets,
    SUM(CASE WHEN priority = ? THEN 1 ELSE 0 END) as urgent_tickets,
    SUM(CASE WHEN priority = ? THEN 1 ELSE 0 END) as high_tickets,
    SUM(CASE WHEN DATE(created_at) BETWEEN ? AND ? THEN 1 ELSE 0 END) as tickets_in_range
FROM tickets";

$overallStats = $db->query($overallStatsSql, [
    STATUS_OPEN, STATUS_IN_PROGRESS, STATUS_RESOLVED, STATUS_CLOSED,
    PRIORITY_URGENT, PRIORITY_HIGH, $startDate, $endDate
])->fetch();

// Tickets by Category
$categoryStatsSql = "SELECT c.name, COUNT(t.id) as ticket_count
    FROM categories c
    LEFT JOIN tickets t ON c.id = t.category_id
    WHERE DATE(t.created_at) BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY ticket_count DESC";

$categoryStats = $db->query($categoryStatsSql, [$startDate, $endDate])->fetchAll();

// Tickets by Status
$statusStatsSql = "SELECT status, COUNT(*) as count
    FROM tickets
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY status";

$statusStats = $db->query($statusStatsSql, [$startDate, $endDate])->fetchAll();

// Tickets by Priority
$priorityStatsSql = "SELECT priority, COUNT(*) as count
    FROM tickets
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY priority
    ORDER BY FIELD(priority, 'urgent', 'high', 'medium', 'low')";

$priorityStats = $db->query($priorityStatsSql, [$startDate, $endDate])->fetchAll();

// Top Users by Ticket Count
$topUsersSql = "SELECT u.full_name, u.department, COUNT(t.id) as ticket_count
    FROM users u
    LEFT JOIN tickets t ON u.id = t.user_id
    WHERE DATE(t.created_at) BETWEEN ? AND ?
    GROUP BY u.id, u.full_name, u.department
    ORDER BY ticket_count DESC
    LIMIT 10";

$topUsers = $db->query($topUsersSql, [$startDate, $endDate])->fetchAll();

// IT Staff Performance
$itStaffPerformanceSql = "SELECT 
    u.full_name,
    COUNT(DISTINCT t.id) as assigned_tickets,
    SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as resolved_count,
    SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as closed_count,
    AVG(CASE 
        WHEN t.resolved_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, t.created_at, t.resolved_at) 
        ELSE NULL 
    END) as avg_resolution_hours
    FROM users u
    LEFT JOIN tickets t ON u.id = t.assigned_to AND DATE(t.created_at) BETWEEN ? AND ?
    WHERE u.role IN (?, ?)
    GROUP BY u.id, u.full_name
    ORDER BY resolved_count DESC";

$itStaffPerformance = $db->query($itStaffPerformanceSql, [
    STATUS_RESOLVED, STATUS_CLOSED, $startDate, $endDate, ROLE_IT_STAFF, ROLE_ADMIN
])->fetchAll();

// Daily Ticket Trend (Last 30 days)
$trendSql = "SELECT DATE(created_at) as date, COUNT(*) as count
    FROM tickets
    WHERE DATE(created_at) BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE()
    GROUP BY DATE(created_at)
    ORDER BY date ASC";

$trendData = $db->query($trendSql)->fetchAll();

// Average Resolution Time
$avgResolutionSql = "SELECT 
    AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours
    FROM tickets
    WHERE resolved_at IS NOT NULL 
    AND DATE(created_at) BETWEEN ? AND ?";

$avgResolution = $db->query($avgResolutionSql, [$startDate, $endDate])->fetch();
$avgResolutionHours = round($avgResolution['avg_hours'] ?? 0, 1);
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-graph-up"></i> Reports & Analytics</h2>
            <p class="text-muted">View system statistics and performance metrics</p>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Report
            </button>
        </div>
    </div>
    
    <!-- Date Range Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" 
                           value="<?php echo $startDate; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" 
                           value="<?php echo $endDate; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Apply Filter
                    </button>
                    <a href="reports.php" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Overall Statistics -->
    <div class="row mb-4">
        <div class="col-12">
            <h4 class="mb-3">Overall Statistics</h4>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-primary border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Total Tickets</div>
                            <div class="h3 mb-0"><?php echo $overallStats['total_tickets']; ?></div>
                            <small class="text-muted">
                                <?php echo $overallStats['tickets_in_range']; ?> in selected range
                            </small>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-ticket-detailed text-primary" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-info border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Open</div>
                            <div class="h3 mb-0"><?php echo $overallStats['open_tickets']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-folder-open text-info" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-warning border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">In Progress</div>
                            <div class="h3 mb-0"><?php echo $overallStats['in_progress_tickets']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-hourglass-split text-warning" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Resolved</div>
                            <div class="h3 mb-0"><?php echo $overallStats['resolved_tickets']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Additional Metrics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-danger border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Urgent Tickets</div>
                            <div class="h3 mb-0"><?php echo $overallStats['urgent_tickets']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-exclamation-triangle text-danger" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-warning border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">High Priority</div>
                            <div class="h3 mb-0"><?php echo $overallStats['high_tickets']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-arrow-up-circle text-warning" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-info border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Avg Resolution</div>
                            <div class="h3 mb-0"><?php echo $avgResolutionHours; ?></div>
                            <small class="text-muted">hours</small>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-clock-history text-info" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stat-card border-start border-secondary border-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="text-uppercase text-muted small mb-1">Closed</div>
                            <div class="h3 mb-0"><?php echo $overallStats['closed_tickets']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="bi bi-folder-x text-secondary" style="font-size: 2rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Tickets by Category -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Tickets by Category</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($categoryStats)): ?>
                        <p class="text-muted text-center py-4">No data available for selected date range</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalCategoryTickets = array_sum(array_column($categoryStats, 'ticket_count'));
                                    foreach ($categoryStats as $stat): 
                                        $percentage = $totalCategoryTickets > 0 ? ($stat['ticket_count'] / $totalCategoryTickets) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($stat['name']); ?></td>
                                        <td><strong><?php echo $stat['ticket_count']; ?></strong></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo $percentage; ?>%"
                                                     aria-valuenow="<?php echo $percentage; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo round($percentage, 1); ?>%
                                                </div>
                                            </div>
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
        
        <!-- Tickets by Status -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Tickets by Status</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($statusStats)): ?>
                        <p class="text-muted text-center py-4">No data available for selected date range</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalStatusTickets = array_sum(array_column($statusStats, 'count'));
                                    foreach ($statusStats as $stat): 
                                        $percentage = $totalStatusTickets > 0 ? ($stat['count'] / $totalStatusTickets) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo getStatusBadge($stat['status']); ?></td>
                                        <td><strong><?php echo $stat['count']; ?></strong></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?php 
                                                    echo $stat['status'] === STATUS_OPEN ? 'info' : 
                                                        ($stat['status'] === STATUS_IN_PROGRESS ? 'warning' : 
                                                        ($stat['status'] === STATUS_RESOLVED ? 'success' : 'secondary')); 
                                                ?>" role="progressbar" 
                                                     style="width: <?php echo $percentage; ?>%">
                                                    <?php echo round($percentage, 1); ?>%
                                                </div>
                                            </div>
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
        
        <!-- Tickets by Priority -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-speedometer"></i> Tickets by Priority</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($priorityStats)): ?>
                        <p class="text-muted text-center py-4">No data available for selected date range</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Priority</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalPriorityTickets = array_sum(array_column($priorityStats, 'count'));
                                    foreach ($priorityStats as $stat): 
                                        $percentage = $totalPriorityTickets > 0 ? ($stat['count'] / $totalPriorityTickets) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo getPriorityBadge($stat['priority']); ?></td>
                                        <td><strong><?php echo $stat['count']; ?></strong></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?php 
                                                    echo $stat['priority'] === PRIORITY_URGENT ? 'danger' : 
                                                        ($stat['priority'] === PRIORITY_HIGH ? 'warning' : 
                                                        ($stat['priority'] === PRIORITY_MEDIUM ? 'info' : 'success')); 
                                                ?>" role="progressbar" 
                                                     style="width: <?php echo $percentage; ?>%">
                                                    <?php echo round($percentage, 1); ?>%
                                                </div>
                                            </div>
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
        
        <!-- Top Users -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 10 Users by Tickets</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($topUsers)): ?>
                        <p class="text-muted text-center py-4">No data available for selected date range</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Department</th>
                                        <th>Tickets</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topUsers as $index => $user): ?>
                                    <tr>
                                        <td>
                                            <?php if ($index < 3): ?>
                                                <i class="bi bi-award-fill text-warning"></i>
                                            <?php else: ?>
                                                <?php echo $index + 1; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $user['ticket_count']; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- IT Staff Performance -->
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person-badge"></i> IT Staff Performance</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($itStaffPerformance)): ?>
                        <p class="text-muted text-center py-4">No data available for selected date range</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Staff Member</th>
                                        <th>Assigned Tickets</th>
                                        <th>Resolved</th>
                                        <th>Closed</th>
                                        <th>Avg Resolution Time</th>
                                        <th>Resolution Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($itStaffPerformance as $staff): 
                                        $resolutionRate = $staff['assigned_tickets'] > 0 
                                            ? ($staff['resolved_count'] / $staff['assigned_tickets']) * 100 
                                            : 0;
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($staff['full_name']); ?></strong></td>
                                        <td><span class="badge bg-info"><?php echo $staff['assigned_tickets']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $staff['resolved_count']; ?></span></td>
                                        <td><span class="badge bg-secondary"><?php echo $staff['closed_count']; ?></span></td>
                                        <td>
                                            <?php if ($staff['avg_resolution_hours']): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <?php echo round($staff['avg_resolution_hours'], 1); ?> hrs
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 25px;">
                                                <div class="progress-bar <?php echo $resolutionRate >= 80 ? 'bg-success' : ($resolutionRate >= 50 ? 'bg-warning' : 'bg-danger'); ?>" 
                                                     role="progressbar" 
                                                     style="width: <?php echo $resolutionRate; ?>%">
                                                    <?php echo round($resolutionRate, 1); ?>%
                                                </div>
                                            </div>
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
        
        <!-- Ticket Trend Chart -->
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Ticket Trend (Last 30 Days)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($trendData)): ?>
                        <p class="text-muted text-center py-4">No data available</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Tickets Created</th>
                                        <th>Visual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $maxCount = max(array_column($trendData, 'count'));
                                    foreach ($trendData as $trend): 
                                        $barWidth = $maxCount > 0 ? ($trend['count'] / $maxCount) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo formatDate($trend['date'], 'M d, Y'); ?></td>
                                        <td><strong><?php echo $trend['count']; ?></strong></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-primary" role="progressbar" 
                                                     style="width: <?php echo $barWidth; ?>%">
                                                </div>
                                            </div>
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
</div>

<style>
@media print {
    .navbar, .btn, .form-control, .form-select, .breadcrumb, .no-print {
        display: none !important;
    }
    
    .card {
        border: 1px solid #000 !important;
        page-break-inside: avoid;
    }
    
    .card-header {
        background-color: #f8f9fa !important;
        border-bottom: 2px solid #000 !important;
    }
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>