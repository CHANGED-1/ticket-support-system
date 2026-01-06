<?php
http_response_code(404);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6 text-center">
            <div class="py-5">
                <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size: 8rem;"></i>
                <h1 class="display-1 fw-bold mt-4">404</h1>
                <h2 class="mb-4">Page Not Found</h2>
                <p class="lead text-muted mb-4">
                    Oops! The page you are looking for doesn't exist or has been moved.
                </p>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                    <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-house"></i> Go to Dashboard
                    </a>
                    <a href="<?php echo SITE_URL; ?>/tickets/create.php" class="btn btn-outline-primary btn-lg">
                        <i class="bi bi-plus-circle"></i> Create Ticket
                    </a>
                </div>
                
                <div class="mt-5">
                    <h5>You might want to:</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <a href="<?php echo SITE_URL; ?>/tickets/list.php" class="text-decoration-none">
                                <i class="bi bi-ticket-detailed"></i> View All Tickets
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="<?php echo SITE_URL; ?>/profile.php" class="text-decoration-none">
                                <i class="bi bi-person"></i> View Your Profile
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="javascript:history.back()" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Go Back
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>