<?php
// Start session on every page
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Custom styles -->
    <link href="<?= SITE_URL ?>/assets/style.css" rel="stylesheet">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand fw-bold" href="<?= SITE_URL ?>/index.php">
            <i class="fa-solid fa-house-chimney me-2 text-success"></i><?= SITE_NAME ?>
        </a>

        <!-- Mobile toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= SITE_URL ?>/index.php">
                        <i class="fa fa-search me-1"></i> Browse Properties
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= SITE_URL ?>/finance-tools.php">
                        <i class="fa fa-calculator me-1"></i> Finance Tools
                    </a>
                </li>
                <?php if (isLoggedIn() && (hasRole('seller') || hasRole('admin'))): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= SITE_URL ?>/post-property.php">
                        <i class="fa fa-plus me-1"></i> Post Property
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav">
                <?php if (isLoggedIn()):
                    // Get unread notification count
                    $uid = $_SESSION['user_id'];
                    $nRes = $conn->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_id=$uid AND is_read=0");
                    $nCount = $nRes->fetch_assoc()['cnt'];
                ?>
                    <!-- Notification Bell -->
                    <li class="nav-item dropdown me-1">
                        <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" title="Notifications">
                            <i class="fa fa-bell" style="font-size:1.1rem;"></i>
                            <?php if ($nCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                  style="font-size:10px;">
                                <?= $nCount > 9 ? '9+' : $nCount ?>
                            </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width:320px;max-height:400px;overflow-y:auto;">
                            <li class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom">
                                <strong>Notifications</strong>
                                <?php if ($nCount > 0): ?>
                                <a href="<?= SITE_URL ?>/mark-read.php" class="text-muted small text-decoration-none">
                                    Mark all read
                                </a>
                                <?php endif; ?>
                            </li>
                            <?php
                            $notifs = $conn->query("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 15");
                            if ($notifs->num_rows === 0):
                            ?>
                            <li class="px-3 py-4 text-center text-muted small">
                                <i class="fa fa-bell-slash fa-2x mb-2 d-block opacity-25"></i>
                                No notifications yet
                            </li>
                            <?php else: while ($n = $notifs->fetch_assoc()): ?>
                            <li>
                                <a href="<?= $n['link'] ? SITE_URL . '/' . e($n['link']) : '#' ?>"
                                   class="dropdown-item py-2 px-3 <?= !$n['is_read'] ? 'bg-light' : '' ?>"
                                   onclick="markRead(<?= $n['id'] ?>)">
                                    <div class="d-flex gap-2 align-items-start">
                                        <div class="mt-1">
                                            <?php if (!$n['is_read']): ?>
                                            <span class="bg-success rounded-circle d-inline-block" style="width:8px;height:8px;"></span>
                                            <?php else: ?>
                                            <span class="bg-secondary rounded-circle d-inline-block opacity-25" style="width:8px;height:8px;"></span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="min-width:0;">
                                            <div class="fw-semibold small text-dark"><?= e($n['title']) ?></div>
                                            <div class="text-muted small text-wrap"><?= e($n['message']) ?></div>
                                            <div class="text-muted" style="font-size:10px;"><?= date('d M, h:i A', strtotime($n['created_at'])) ?></div>
                                        </div>
                                    </div>
                                </a>
                            </li>
                            <?php endwhile; endif; ?>
                        </ul>
                    </li>

                    <!-- User dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fa fa-user-circle me-1"></i>
                            <?= e($_SESSION['user_name']) ?>
                            <span class="badge bg-success ms-1"><?= e($_SESSION['user_role']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (hasRole('seller')): ?>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/seller-dashboard.php">
                                <i class="fa fa-chart-bar me-2"></i>Seller Dashboard
                            </a></li>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/enquiries.php">
                                <i class="fa fa-envelope me-2"></i>My Enquiries
                            </a></li>
                            <?php endif; ?>
                            <?php if (hasRole('admin')): ?>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/admin/index.php">
                                <i class="fa fa-shield-halved me-2"></i>Admin Panel
                            </a></li>
                            <?php endif; ?>
                            <!-- My Enquiries for buyers -->
                            <?php if (hasRole('buyer')): ?>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/my-enquiries.php">
                                <i class="fa fa-envelope me-2"></i>My Enquiries
                            </a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/favourites.php">
                                <i class="fa fa-heart me-2"></i>Saved Properties
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php">
                                <i class="fa fa-right-from-bracket me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-success btn-sm my-1 ms-2" href="<?= SITE_URL ?>/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>

<script>
function markRead(id) {
    fetch('<?= SITE_URL ?>/mark-read.php?id=' + id);
}
</script>
        </div>
    </div>
</nav>

<!-- ===== FLASH MESSAGE (shown once, then cleared) ===== -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
<div class="alert alert-<?= $_SESSION['flash_type'] ?? 'success' ?> alert-dismissible fade show m-0 rounded-0" role="alert">
    <div class="container">
        <?= e($_SESSION['flash_msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php
    // Clear after showing
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
endif;
?>

<!-- Page content starts below navbar -->
