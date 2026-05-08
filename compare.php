<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

$pageTitle = 'Compare Properties';

// Parse IDs (max 3)
$rawIds = $_GET['ids'] ?? '';
$ids = array_filter(array_map('intval', explode(',', $rawIds)));
$ids = array_slice(array_unique($ids), 0, 3);

$properties = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $sql = "SELECT p.*, u.name AS seller_name,
                   (SELECT image_path FROM property_images WHERE property_id=p.id AND is_primary=1 LIMIT 1) AS img
            FROM properties p
            JOIN users u ON p.seller_id = u.id
            WHERE p.id IN ($placeholders) AND p.status = 'approved'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $properties[$row['id']] = $row;
    }
    // Preserve requested order
    $ordered = [];
    foreach ($ids as $id) {
        if (isset($properties[$id])) $ordered[] = $properties[$id];
    }
    $properties = $ordered;
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header" style="background:#f8f9fa;border-bottom:1px solid #e0e0e0;padding:1.5rem 0;">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1 class="mb-0 fs-3"><i class="fa fa-scale-balanced me-2 text-success"></i>Property Comparison</h1>
                <p class="text-muted mb-0 mt-1">Side-by-side comparison of <?= count($properties) ?> properties</p>
            </div>
            <a href="<?= SITE_URL ?>/index.php" class="btn btn-outline-success btn-sm">
                <i class="fa fa-arrow-left me-1"></i>Back to Listings
            </a>
        </div>
    </div>
</div>

<div class="container my-4">

<?php if (count($properties) < 2): ?>
    <div class="alert alert-warning text-center py-5">
        <i class="fa fa-triangle-exclamation fa-3x mb-3 d-block"></i>
        <h5>Please select at least 2 properties to compare.</h5>
        <a href="<?= SITE_URL ?>/index.php" class="btn btn-success mt-2">Browse Properties</a>
    </div>
<?php else: ?>

    <?php
    // Helper: highlight the best value for numeric fields
    function bestIdx(array $props, string $field, bool $higherIsBetter = false): ?int {
        $vals = array_column($props, $field);
        $vals = array_map('floatval', $vals);
        $nonZero = array_filter($vals, fn($v) => $v > 0);
        if (empty($nonZero)) return null;
        return $higherIsBetter
            ? array_search(max($nonZero), $vals)
            : array_search(min($nonZero), $vals);
    }
    $cheapestIdx = bestIdx($properties, 'price', false);
    $biggestIdx  = bestIdx($properties, 'area_sqft', true);
    $mostBedsIdx = bestIdx($properties, 'bedrooms', true);
    ?>

    <div class="table-responsive">
        <table class="table table-bordered compare-table align-middle">

            <!-- Property images + title header -->
            <thead>
                <tr>
                    <th style="width:18%;" class="feature-label align-middle">Property</th>
                    <?php foreach ($properties as $i => $p): ?>
                    <th style="text-align:center;vertical-align:top;padding:16px;">
                        <?php if ($p['img']): ?>
                            <img src="<?= UPLOAD_URL . e($p['img']) ?>" alt="<?= e($p['title']) ?>"
                                 style="width:100%;max-width:220px;height:150px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
                        <?php else: ?>
                            <div style="width:100%;max-width:220px;height:150px;background:#e9ecef;border-radius:8px;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;">
                                <i class="fa fa-house fa-2x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div style="font-weight:600;font-size:.95rem;"><?= e($p['title']) ?></div>
                        <div class="mt-1">
                            <span class="badge badge-<?= $p['type'] ?>"><?= strtoupper($p['type']) ?></span>
                            <span class="badge bg-secondary ms-1"><?= ucfirst($p['category']) ?></span>
                        </div>
                        <div class="mt-2">
                            <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>" class="btn btn-success btn-sm">
                                <i class="fa fa-eye me-1"></i>View Details
                            </a>
                        </div>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody>
                <!-- Price -->
                <tr>
                    <td class="feature-label"><i class="fa fa-indian-rupee-sign me-2 text-success"></i>Price</td>
                    <?php foreach ($properties as $i => $p): ?>
                    <td class="text-center <?= $i === $cheapestIdx ? 'compare-winner' : '' ?>">
                        <strong><?= formatPrice($p['price'], $p['type']) ?></strong>
                        <?php if ($i === $cheapestIdx): ?>
                            <div><span class="badge bg-success mt-1">Best Price</span></div>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Location -->
                <tr>
                    <td class="feature-label"><i class="fa fa-location-dot me-2 text-success"></i>Location</td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center">
                        <?= e($p['city']) ?>
                        <?php if ($p['address']): ?>
                            <div class="text-muted small"><?= e($p['address']) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Area -->
                <tr>
                    <td class="feature-label"><i class="fa fa-ruler-combined me-2 text-success"></i>Area</td>
                    <?php foreach ($properties as $i => $p): ?>
                    <td class="text-center <?= $i === $biggestIdx ? 'compare-winner' : '' ?>">
                        <?= $p['area_sqft'] ? number_format($p['area_sqft']) . ' sq.ft' : '<span class="text-muted">—</span>' ?>
                        <?php if ($i === $biggestIdx && $p['area_sqft']): ?>
                            <div><span class="badge bg-success mt-1">Largest</span></div>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Bedrooms -->
                <tr>
                    <td class="feature-label"><i class="fa fa-bed me-2 text-success"></i>Bedrooms</td>
                    <?php foreach ($properties as $i => $p): ?>
                    <td class="text-center <?= $i === $mostBedsIdx ? 'compare-winner' : '' ?>">
                        <?= $p['bedrooms'] ? $p['bedrooms'] . ' BHK' : '<span class="text-muted">—</span>' ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Bathrooms -->
                <tr>
                    <td class="feature-label"><i class="fa fa-shower me-2 text-success"></i>Bathrooms</td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center">
                        <?= $p['bathrooms'] ? $p['bathrooms'] : '<span class="text-muted">—</span>' ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Furnishing -->
                <tr>
                    <td class="feature-label"><i class="fa fa-couch me-2 text-success"></i>Furnishing</td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center">
                        <?php
                        $f = $p['furnishing'] ?? '';
                        $badge = match($f) {
                            'furnished'         => ['success', 'Furnished'],
                            'semi-furnished'    => ['warning',  'Semi-Furnished'],
                            'unfurnished'       => ['secondary','Unfurnished'],
                            default             => ['light',    '—'],
                        };
                        echo "<span class='badge bg-{$badge[0]}'>{$badge[1]}</span>";
                        ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Parking -->
                <tr>
                    <td class="feature-label"><i class="fa fa-car me-2 text-success"></i>Parking</td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center">
                        <?php if (!empty($p['parking'])): ?>
                            <i class="fa fa-circle-check text-success"></i> Yes
                        <?php else: ?>
                            <i class="fa fa-circle-xmark text-muted"></i> No
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- Seller -->
                <tr>
                    <td class="feature-label"><i class="fa fa-user me-2 text-success"></i>Listed By</td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center text-muted small"><?= e($p['seller_name']) ?></td>
                    <?php endforeach; ?>
                </tr>

                <!-- Views -->
                <tr>
                    <td class="feature-label"><i class="fa fa-eye me-2 text-success"></i>Views</td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center text-muted"><?= number_format($p['views']) ?></td>
                    <?php endforeach; ?>
                </tr>

                <!-- Description -->
                <tr>
                    <td class="feature-label"><i class="fa fa-align-left me-2 text-success"></i>Description</td>
                    <?php foreach ($properties as $p): ?>
                    <td style="font-size:.85rem;color:#555;vertical-align:top;padding:12px;">
                        <?= $p['description'] ? nl2br(e(substr($p['description'], 0, 200))) . (strlen($p['description']) > 200 ? '…' : '') : '<span class="text-muted">No description</span>' ?>
                    </td>
                    <?php endforeach; ?>
                </tr>

                <!-- CTA row -->
                <tr style="background:#f8fdf8;">
                    <td class="feature-label"></td>
                    <?php foreach ($properties as $p): ?>
                    <td class="text-center py-3">
                        <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>" class="btn btn-success">
                            <i class="fa fa-eye me-1"></i>View Full Details
                        </a>
                    </td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="text-center mt-3">
        <a href="<?= SITE_URL ?>/index.php" class="btn btn-outline-success">
            <i class="fa fa-scale-balanced me-1"></i>Compare Different Properties
        </a>
    </div>

<?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
