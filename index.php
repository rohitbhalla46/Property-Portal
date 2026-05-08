<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

$pageTitle = 'Browse Properties';


$search   = trim($_GET['search']   ?? '');
$type     = $_GET['type']     ?? '';  // rent or sale
$category = $_GET['category'] ?? '';  // apartment, house, villa, plot, commercial
$bedrooms = $_GET['bedrooms'] ?? '';  // 1,2,3,4+
$priceMin = $_GET['price_min'] ?? '';
$priceMax = $_GET['price_max'] ?? '';
$city     = trim($_GET['city'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 9;
$offset   = ($page - 1) * $perPage;


$where = ["p.status = 'approved'"];
$params = [];
$types  = '';

if ($search) {
    $where[] = "(p.title LIKE ? OR p.city LIKE ? OR p.address LIKE ?)";
    $s = "%$search%";
    array_push($params, $s, $s, $s);
    $types .= 'sss';
}
if ($type) {
    $where[] = "p.type = ?";
    $params[] = $type;
    $types .= 's';
}
if ($category) {
    $where[] = "p.category = ?";
    $params[] = $category;
    $types .= 's';
}
if ($city) {
    $where[] = "p.city LIKE ?";
    $params[] = "%$city%";
    $types .= 's';
}
if ($bedrooms) {
    if ($bedrooms === '4+') {
        $where[] = "p.bedrooms >= 4";
    } else {
        $where[] = "p.bedrooms = ?";
        $params[] = (int)$bedrooms;
        $types .= 'i';
    }
}
if ($priceMin !== '') {
    $where[] = "p.price >= ?";
    $params[] = (float)$priceMin;
    $types .= 'd';
}
if ($priceMax !== '') {
    $where[] = "p.price <= ?";
    $params[] = (float)$priceMax;
    $types .= 'd';
}

$whereStr = implode(' AND ', $where);


$countSQL  = "SELECT COUNT(*) as total FROM properties p WHERE $whereStr";
$countStmt = $conn->prepare($countSQL);
if ($params) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalRows  = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $perPage);


$sql  = "SELECT p.*, u.name AS seller_name,
                (SELECT image_path FROM property_images WHERE property_id=p.id AND is_primary=1 LIMIT 1) AS img
         FROM properties p
         JOIN users u ON p.seller_id = u.id
         WHERE $whereStr
         ORDER BY p.created_at DESC
         LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$properties = $stmt->get_result();

include __DIR__ . '/includes/header.php';
?>


<div class="search-section">
    <div class="container">
        <h1 class="mb-1"><i class="fa fa-magnifying-glass me-2"></i>Find Your Dream Property</h1>
        <p class="mb-4 text-light opacity-75">Search from hundreds of properties across Punjab</p>

        <form method="GET" action="index.php">
            <!-- Row 1: Search + City + Type -->
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Keyword (area, title...)"
                           value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <input type="text" name="city" class="form-control" placeholder="City (Ludhiana, Chandigarh...)"
                           value="<?= e($city) ?>">
                </div>
                <div class="col-md-2">
                    <select name="type" class="form-select">
                        <option value="">Any Type</option>
                        <option value="rent"  <?= $type === 'rent'  ? 'selected' : '' ?>>Rent</option>
                        <option value="sale"  <?= $type === 'sale'  ? 'selected' : '' ?>>Sale</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="category" class="form-select">
                        <option value="">Any Category</option>
                        <option value="apartment"  <?= $category === 'apartment'  ? 'selected' : '' ?>>Apartment</option>
                        <option value="house"      <?= $category === 'house'      ? 'selected' : '' ?>>House</option>
                        <option value="villa"      <?= $category === 'villa'      ? 'selected' : '' ?>>Villa</option>
                        <option value="plot"       <?= $category === 'plot'       ? 'selected' : '' ?>>Plot</option>
                        <option value="commercial" <?= $category === 'commercial' ? 'selected' : '' ?>>Commercial</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
            </div>

            
            <div class="row g-2">
                <div class="col-auto">
                    <select name="bedrooms" class="form-select form-select-sm">
                        <option value="">Any BHK</option>
                        <option value="1"  <?= $bedrooms === '1'  ? 'selected' : '' ?>>1 BHK</option>
                        <option value="2"  <?= $bedrooms === '2'  ? 'selected' : '' ?>>2 BHK</option>
                        <option value="3"  <?= $bedrooms === '3'  ? 'selected' : '' ?>>3 BHK</option>
                        <option value="4+" <?= $bedrooms === '4+' ? 'selected' : '' ?>>4+ BHK</option>
                    </select>
                </div>
                <div class="col-auto">
                    <input type="number" name="price_min" class="form-control form-control-sm" placeholder="Min Price (₹)"
                           value="<?= e($priceMin) ?>" style="width:150px">
                </div>
                <div class="col-auto">
                    <input type="number" name="price_max" class="form-control form-control-sm" placeholder="Max Price (₹)"
                           value="<?= e($priceMax) ?>" style="width:150px">
                </div>
                <?php if ($search || $type || $category || $city || $bedrooms || $priceMin || $priceMax): ?>
                <div class="col-auto">
                    <a href="index.php" class="btn btn-outline-light btn-sm">Clear Filters</a>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>


<div class="container my-4">

    <!-- Results count -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-muted mb-0">
            <strong><?= $totalRows ?></strong> properties found
            <?= $search ? 'for "<strong>' . e($search) . '</strong>"' : '' ?>
        </p>
        <?php if (isLoggedIn() && (hasRole('seller') || hasRole('admin'))): ?>
        <a href="<?= SITE_URL ?>/post-property.php" class="btn btn-success btn-sm">
            <i class="fa fa-plus me-1"></i> Post Property
        </a>
        <?php endif; ?>
    </div>

  
    <div class="row g-4">
        <?php if ($properties->num_rows === 0): ?>
            <div class="col-12 text-center py-5">
                <i class="fa fa-house-crack fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No properties found</h5>
                <p class="text-muted">Try changing your search filters</p>
                <a href="index.php" class="btn btn-outline-success">Clear & Browse All</a>
            </div>
        <?php else: ?>
            <?php while ($p = $properties->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card property-card h-100">

                    <!-- Property image or placeholder -->
                    <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>">
                        <?php if ($p['img']): ?>
                            <img src="<?= UPLOAD_URL . e($p['img']) ?>"
                                 class="card-img-top" alt="<?= e($p['title']) ?>">
                        <?php else: ?>
                            <div class="img-placeholder">
                                <i class="fa fa-house"></i>
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="card-body d-flex flex-column">
                        <!-- Type + Category badges -->
                        <div class="mb-2">
                            <span class="badge badge-<?= $p['type'] ?> me-1">
                                <?= strtoupper($p['type']) ?>
                            </span>
                            <span class="badge bg-secondary">
                                <?= ucfirst($p['category']) ?>
                            </span>
                        </div>

                        <!-- Title -->
                        <h6 class="card-title mb-1">
                            <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>"
                               class="text-dark text-decoration-none">
                                <?= e($p['title']) ?>
                            </a>
                        </h6>

                        <!-- Location -->
                        <p class="text-muted small mb-2">
                            <i class="fa fa-location-dot me-1 text-success"></i>
                            <?= e($p['city']) ?>
                            <?= $p['area_sqft'] ? ' · ' . number_format($p['area_sqft']) . ' sq.ft' : '' ?>
                        </p>

                        <!-- Features: bed, bath -->
                        <?php if ($p['bedrooms'] || $p['bathrooms']): ?>
                        <p class="text-muted small mb-2">
                            <?php if ($p['bedrooms']): ?>
                                <i class="fa fa-bed me-1"></i><?= $p['bedrooms'] ?> BHK&nbsp;&nbsp;
                            <?php endif; ?>
                            <?php if ($p['bathrooms']): ?>
                                <i class="fa fa-shower me-1"></i><?= $p['bathrooms'] ?> Bath
                            <?php endif; ?>
                        </p>
                        <?php endif; ?>

                        <!-- Price + View button at bottom -->
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                            <strong class="text-success fs-5">
                                <?= formatPrice($p['price'], $p['type']) ?>
                            </strong>
                            <div class="d-flex gap-1">
                                <a href="<?= SITE_URL ?>/property.php?id=<?= $p['id'] ?>"
                                   class="btn btn-outline-success btn-sm">
                                    View
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Views count -->
                    <div class="card-footer text-muted small bg-transparent">
                        <i class="fa fa-eye me-1"></i><?= $p['views'] ?> views ·
                        By <?= e($p['seller_name']) ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

  
    <?php if ($totalPages > 1): ?>
    <nav class="mt-4 d-flex justify-content-center">
        <ul class="pagination">
            <?php
            // Build current query params (minus page)
            $queryParams = $_GET;
            for ($i = 1; $i <= $totalPages; $i++):
                $queryParams['page'] = $i;
                $url = 'index.php?' . http_build_query($queryParams);
            ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $url ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>


