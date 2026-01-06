<?php
http_response_code(403);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6 text-center">
            <div class="py-5">
                <i class="bi bi-shield-exclamation text-danger" style="font-size: 8rem;"></i>
                <h1 class="display-1 fw-bold mt-4">403</h1>
                <h2 class="mb-4">Access Denied</h2>
                <p class="lead text-muted mb-4">
                    You don't have permission to access this resource.
                </p>
                
                <div class="alert alert-warning" role="alert">
                    <i class="bi bi-info-circle"></i> 
                    This page is restricted to authorized personnel only.
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-center mt-4">
                    <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-house"></i> Go to Dashboard
                    </a>
                    <a href="javascript:history.back()" class="btn btn-outline-secondary btn-lg">
                        <i class="bi bi-arrow-left"></i> Go Back
                    </a>
                </div>
                
                <div class="mt-5">
                    <p class="text-muted">
                        If you believe you should have access to this page, please contact your system administrator.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

