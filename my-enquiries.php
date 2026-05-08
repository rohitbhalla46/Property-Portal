<?php
// my-enquiries.php — Buyer's Enquiry Inbox (see all sent enquiries + replies)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

requireLogin();

$uid = (int)$_SESSION['user_id'];

// Mark related notifications as read
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid AND title LIKE '%Enquiry%'");

// Fetch all enquiries sent by this buyer
$enqRes = $conn->query("
    SELECT e.*,
           p.title  AS prop_title,
           p.id     AS prop_id,
           p.city   AS prop_city,
           p.type   AS prop_type,
           u.name   AS seller_name,
           u.phone  AS seller_phone,
           (SELECT image_path FROM property_images WHERE property_id=p.id AND is_primary=1 LIMIT 1) AS img
    FROM enquiries e
    JOIN properties p ON e.property_id = p.id
    JOIN users u      ON e.seller_id   = u.id
    WHERE e.buyer_id = $uid
    ORDER BY e.created_at DESC
");

$pageTitle = 'My Enquiries';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fa fa-envelope text-success me-2"></i>My Enquiries</h2>
            <p class="text-muted mb-0">Track all your property enquiries and seller replies</p>
        </div>
        <a href="<?= SITE_URL ?>/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa fa-arrow-left me-1"></i>Browse Properties
        </a>
    </div>
</div>

<div class="container py-3 pb-5">

    <?php if ($enqRes->num_rows === 0): ?>
    <div class="text-center py-5">
        <i class="fa fa-envelope-open fa-4x text-muted mb-3"></i>
        <h4 class="text-muted">No enquiries yet</h4>
        <p class="text-muted">When you enquire about a property, it will appear here.</p>
        <a href="<?= SITE_URL ?>/index.php" class="btn btn-success">
            <i class="fa fa-search me-2"></i>Browse Properties
        </a>
    </div>
    <?php else: ?>

    <p class="text-muted mb-4">
        <strong><?= $enqRes->num_rows ?></strong> enquiries sent
    </p>

    <div class="row g-3">
        <?php while ($enq = $enqRes->fetch_assoc()): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4
                <?= $enq['reply'] ? 'border-start border-success border-3' : 'border-start border-warning border-3' ?>">
                <div class="card-body p-4">
                    <div class="row g-3">

                        <!-- Property image + info -->
                        <div class="col-md-3">
                            <a href="<?= SITE_URL ?>/property.php?id=<?= $enq['prop_id'] ?>">
                                <?php if ($enq['img']): ?>
                                <img src="<?= UPLOAD_URL . e($enq['img']) ?>"
                                     style="width:100%;height:120px;object-fit:cover;border-radius:10px;"
                                     alt="<?= e($enq['prop_title']) ?>">
                                <?php else: ?>
                                <div style="width:100%;height:120px;background:#e8f5e9;border-radius:10px;
                                            display:flex;align-items:center;justify-content:center;font-size:2rem;">🏠</div>
                                <?php endif; ?>
                            </a>
                        </div>

                        <!-- Enquiry details -->
                        <div class="col-md-9">
                            <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                <div>
                                    <h5 class="mb-1">
                                        <a href="<?= SITE_URL ?>/property.php?id=<?= $enq['prop_id'] ?>"
                                           class="text-dark text-decoration-none">
                                            <?= e($enq['prop_title']) ?>
                                        </a>
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        <i class="fa fa-location-dot text-success me-1"></i><?= e($enq['prop_city']) ?>
                                        &nbsp;·&nbsp;
                                        <i class="fa fa-user me-1"></i>Seller: <?= e($enq['seller_name']) ?>
                                        <?= $enq['seller_phone'] ? ' · 📞 ' . e($enq['seller_phone']) : '' ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <?php if ($enq['reply']): ?>
                                    <span class="badge bg-success"><i class="fa fa-check me-1"></i>Replied</span>
                                    <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="fa fa-clock me-1"></i>Awaiting Reply</span>
                                    <?php endif; ?>
                                    <div class="text-muted small mt-1">
                                        <?= date('d M Y, h:i A', strtotime($enq['created_at'])) ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Your message -->
                            <div class="bg-light rounded-3 p-3 mb-2">
                                <div class="small text-muted mb-1">
                                    <i class="fa fa-comment me-1 text-primary"></i>
                                    <strong>Your Message:</strong>
                                </div>
                                <p class="mb-0 small"><?= e($enq['message']) ?></p>
                            </div>

                            <!-- Seller reply -->
                            <?php if ($enq['reply']): ?>
                            <div class="bg-success bg-opacity-10 rounded-3 p-3 border-start border-success border-2">
                                <div class="small text-success mb-1">
                                    <i class="fa fa-reply me-1"></i>
                                    <strong><?= e($enq['seller_name']) ?>'s Reply:</strong>
                                </div>
                                <p class="mb-0 small"><?= e($enq['reply']) ?></p>
                            </div>
                            <?php else: ?>
                            <div class="text-muted small fst-italic">
                                <i class="fa fa-hourglass-half me-1 text-warning"></i>
                                Waiting for seller to reply...
                            </div>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
