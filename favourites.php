<?php
// favourites.php — Buyer's Saved Properties

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

requireLogin();

$uid = $_SESSION['user_id'];

// ---- Remove from favourites ----
if (isset($_GET['remove'])) {
    $propId = (int)$_GET['remove'];
    $stmt = $conn->prepare("DELETE FROM favourites WHERE user_id=? AND property_id=?");
    $stmt->bind_param('ii', $uid, $propId);
    $stmt->execute();
    redirect(SITE_URL . '/favourites.php', 'Removed from favourites.');
}

// ---- Fetch saved properties ----
$favsRes = $conn->query("SELECT p.*, f.saved_at,
    (SELECT image_path FROM property_images WHERE property_id=p.id AND is_primary=1 LIMIT 1) as img,
    u.name as seller_name
    FROM favourites f
    JOIN properties p ON f.property_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE f.user_id = $uid
    ORDER BY f.saved_at DESC");

$pageTitle = 'Saved Properties';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h2><i class="fa fa-heart text-danger me-2"></i>Saved Properties</h2>
        <p class="text-muted mb-0">Properties you've bookmarked</p>
    </div>
</div>

<div class="container py-4">

    <?php if ($favsRes->num_rows === 0): ?>
    <div class="text-center py-5">
        <i class="fa fa-heart-crack fa-4x text-muted mb-3"></i>
        <h4 class="text-muted">No saved properties yet</h4>
        <p class="text-muted">Browse properties and click "Save to Favourites" on ones you like.</p>
        <a href="<?= SITE_URL ?>/index.php" class="btn btn-success">
            <i class="fa fa-search me-2"></i>Browse Properties
        </a>
    </div>
    <?php else: ?>

    <p class="text-muted mb-4"><?= $favsRes->num_rows ?> saved properties</p>

    <div class="row g-4">
        <?php while ($p = $favsRes->fetch_assoc()): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card property-card h-100">

                <!-- Image -->
                <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>">
                    <?php if ($p['img']): ?>
                    <img src="<?= UPLOAD_URL . e($p['img']) ?>"
                         class="card-img-top" alt="<?= e($p['title']) ?>">
                    <?php else: ?>
                    <div class="img-placeholder"><i class="fa fa-house"></i></div>
                    <?php endif; ?>
                </a>

                <div class="card-body d-flex flex-column">
                    <div class="mb-2">
                        <span class="badge badge-<?= $p['type'] ?> me-1"><?= strtoupper($p['type']) ?></span>
                        <span class="badge bg-secondary"><?= ucfirst($p['category']) ?></span>
                    </div>
                    <h6 class="card-title mb-1">
                        <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>"
                           class="text-dark text-decoration-none"><?= e($p['title']) ?></a>
                    </h6>
                    <p class="text-muted small mb-1">
                        <i class="fa fa-location-dot text-success me-1"></i><?= e($p['city']) ?>
                    </p>
                    <?php if ($p['bedrooms']): ?>
                    <p class="text-muted small mb-2">
                        <i class="fa fa-bed me-1"></i><?= $p['bedrooms'] ?> BHK
                        <?= $p['area_sqft'] ? ' · ' . number_format($p['area_sqft']) . ' sq.ft' : '' ?>
                    </p>
                    <?php endif; ?>

                    <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                        <strong class="text-success"><?= formatPrice($p['price'], $p['type']) ?></strong>
                        <div class="d-flex gap-1">
                            <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>"
                               class="btn btn-outline-success btn-sm">View</a>
                            <a href="favourites.php?remove=<?= $p['id'] ?>"
                               class="btn btn-outline-danger btn-sm"
                               onclick="return confirm('Remove from favourites?')" title="Remove">
                                <i class="fa fa-heart-crack"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-footer text-muted small bg-transparent">
                    <i class="fa fa-clock me-1"></i>
                    Saved <?= date('d M Y', strtotime($p['saved_at'])) ?>
                    · By <?= e($p['seller_name']) ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
