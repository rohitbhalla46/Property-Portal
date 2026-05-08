<?php

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

requireLogin();
if (!hasRole('seller') && !hasRole('admin')) {
    redirect(SITE_URL . '/index.php', 'Access denied.', 'danger');
}

$uid = $_SESSION['user_id'];

// ---- Stats ----
$totalListings = $conn->query("SELECT COUNT(*) as c FROM properties WHERE seller_id=$uid")->fetch_assoc()['c'];
$approved      = $conn->query("SELECT COUNT(*) as c FROM properties WHERE seller_id=$uid AND status='approved'")->fetch_assoc()['c'];
$pending       = $conn->query("SELECT COUNT(*) as c FROM properties WHERE seller_id=$uid AND status='pending'")->fetch_assoc()['c'];
$totalViews    = $conn->query("SELECT SUM(views) as v FROM properties WHERE seller_id=$uid")->fetch_assoc()['v'] ?? 0;
$enquiryCount  = $conn->query("SELECT COUNT(*) as c FROM enquiries WHERE seller_id=$uid")->fetch_assoc()['c'];
$totalFavs     = $conn->query("SELECT COUNT(*) as c FROM favourites f
                                JOIN properties p ON f.property_id=p.id
                                WHERE p.seller_id=$uid")->fetch_assoc()['c'];


$propertiesRes = $conn->query("SELECT p.*,
    (SELECT image_path FROM property_images WHERE property_id=p.id AND is_primary=1 LIMIT 1) as img
    FROM properties p
    WHERE p.seller_id=$uid
    ORDER BY p.created_at DESC");


$enquiriesRes = $conn->query("SELECT e.*, p.title as prop_title, u.name as buyer_name, u.phone as buyer_phone
    FROM enquiries e
    JOIN properties p ON e.property_id = p.id
    JOIN users u ON e.buyer_id = u.id
    WHERE e.seller_id = $uid
    ORDER BY e.created_at DESC
    LIMIT 5");

$pageTitle = 'Seller Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fa fa-chart-line text-success me-2"></i>Seller Dashboard</h2>
            <p class="text-muted mb-0">Welcome, <?= e($_SESSION['user_name']) ?></p>
        </div>
        <a href="<?= SITE_URL ?>/post-property.php" class="btn btn-success">
            <i class="fa fa-plus me-2"></i>Post New Property
        </a>
    </div>
</div>

<div class="container py-3 pb-5">

    
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="card stat-card text-center p-3 bg-success text-white">
                <div class="fs-2 fw-bold"><?= $totalListings ?></div>
                <div class="small opacity-75">Total Listings</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card stat-card text-center p-3 bg-primary text-white">
                <div class="fs-2 fw-bold"><?= $approved ?></div>
                <div class="small opacity-75">Approved</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card stat-card text-center p-3 bg-warning">
                <div class="fs-2 fw-bold"><?= $pending ?></div>
                <div class="small opacity-75">Pending</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card stat-card text-center p-3 bg-info text-white">
                <div class="fs-2 fw-bold"><?= number_format($totalViews) ?></div>
                <div class="small opacity-75">Total Views</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card stat-card text-center p-3 bg-dark text-white">
                <div class="fs-2 fw-bold"><?= $enquiryCount ?></div>
                <div class="small opacity-75">Enquiries</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card stat-card text-center p-3 bg-danger text-white">
                <div class="fs-2 fw-bold"><?= $totalFavs ?></div>
                <div class="small opacity-75">Saved by Users</div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div class="section-title mb-0">My Properties</div>
                        <a href="<?= SITE_URL ?>/post-property.php" class="btn btn-success btn-sm">
                            <i class="fa fa-plus me-1"></i>Add New
                        </a>
                    </div>

                    <?php if ($propertiesRes->num_rows === 0): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa fa-house fa-3x mb-3"></i>
                        <p>You haven't posted any properties yet.</p>
                        <a href="<?= SITE_URL ?>/post-property.php" class="btn btn-success btn-sm">Post Your First Property</a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Property</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Views</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $propertiesRes->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <!-- Thumbnail -->
                                            <?php if ($row['img']): ?>
                                            <img src="<?= UPLOAD_URL . e($row['img']) ?>"
                                                 style="width:50px;height:40px;object-fit:cover;border-radius:6px">
                                            <?php else: ?>
                                            <div style="width:50px;height:40px;background:#e8f5e9;border-radius:6px;display:flex;align-items:center;justify-content:center">
                                                <i class="fa fa-house text-success small"></i>
                                            </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold small"><?= e($row['title']) ?></div>
                                                <small class="text-muted">
                                                    <?= e($row['city']) ?> ·
                                                    <span class="badge badge-<?= $row['type'] ?>"><?= $row['type'] ?></span>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-success fw-semibold small">
                                        <?= formatPrice($row['price'], $row['type']) ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $row['status'] ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small">
                                        <i class="fa fa-eye me-1"></i><?= $row['views'] ?>
                                    </td>
                                    <td>
                                        <a href="<?= SITE_URL ?>/property.php?id=<?= $row['id'] ?>"
                                           class="btn btn-sm btn-outline-secondary" title="View">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a href="<?= SITE_URL ?>/edit-property.php?id=<?= $row['id'] ?>"
                                           class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="fa fa-pen"></i>
                                        </a>
                                        <a href="<?= SITE_URL ?>/delete-property.php?id=<?= $row['id'] ?>"
                                           class="btn btn-sm btn-outline-danger" title="Delete"
                                           onclick="return confirm('Delete this property?')">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div class="section-title mb-0">Recent Enquiries</div>
                        <a href="<?= SITE_URL ?>/enquiries.php" class="btn btn-outline-success btn-sm">View All</a>
                    </div>

                    <?php if ($enquiriesRes->num_rows === 0): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fa fa-envelope-open fa-2x mb-2"></i>
                        <p class="small">No enquiries yet.</p>
                    </div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php while ($enq = $enquiriesRes->fetch_assoc()): ?>
                        <div class="list-group-item px-3 py-3">
                            <div class="d-flex justify-content-between mb-1">
                                <strong class="small"><?= e($enq['buyer_name']) ?></strong>
                                <small class="text-muted"><?= date('d M', strtotime($enq['created_at'])) ?></small>
                            </div>
                            <div class="small text-muted mb-1">
                                Re: <?= e(substr($enq['prop_title'], 0, 35)) ?>...
                            </div>
                            <p class="small mb-1"><?= e(substr($enq['message'], 0, 60)) ?>...</p>
                            <?php if ($enq['reply']): ?>
                            <span class="badge bg-success">Replied</span>
                            <?php else: ?>
                            <a href="<?= SITE_URL ?>/enquiries.php#enq-<?= $enq['id'] ?>"
                               class="badge bg-warning text-dark">Reply</a>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
