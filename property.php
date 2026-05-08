<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/index.php', 'Property not found.', 'danger');


$stmt = $conn->prepare("SELECT p.*, u.name AS seller_name, u.phone AS seller_phone, u.email AS seller_email
                         FROM properties p
                         JOIN users u ON p.seller_id = u.id
                         WHERE p.id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) redirect(SITE_URL . '/index.php', 'Property not found.', 'danger');


$isMine  = isLoggedIn() && $_SESSION['user_id'] == $p['seller_id'];
$isAdmin = isLoggedIn() && hasRole('admin');
if ($p['status'] !== 'approved' && !$isMine && !$isAdmin) {
    redirect(SITE_URL . '/index.php', 'This property is not available.', 'danger');
}


if (!$isMine && !$isAdmin) {
    $conn->query("UPDATE properties SET views = views + 1 WHERE id = $id");
}


$imgs = $conn->query("SELECT * FROM property_images WHERE property_id = $id ORDER BY is_primary DESC");
$images = $imgs->fetch_all(MYSQLI_ASSOC);


$amen = $conn->query("SELECT * FROM amenities WHERE property_id = $id");
$amenities = $amen->num_rows > 0 ? $amen->fetch_assoc() : [];


$isFav = false;
if (isLoggedIn()) {
    $uid = $_SESSION['user_id'];
    $fav = $conn->query("SELECT id FROM favourites WHERE user_id=$uid AND property_id=$id");
    $isFav = $fav->num_rows > 0;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_fav') {
    requireLogin();
    $uid = $_SESSION['user_id'];
    if ($isFav) {
        $conn->query("DELETE FROM favourites WHERE user_id=$uid AND property_id=$id");
        redirect("property.php?id=$id", 'Removed from favourites.');
    } else {
        $conn->query("INSERT IGNORE INTO favourites (user_id, property_id) VALUES ($uid, $id)");
        redirect("property.php?id=$id", 'Added to favourites!');
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'enquiry') {
    requireLogin();
    $msg     = trim($_POST['message'] ?? '');
    $buyerId = $_SESSION['user_id'];

    if (!$msg) {
        $_SESSION['flash_msg']  = 'Please write a message.';
        $_SESSION['flash_type'] = 'warning';
    } elseif ($buyerId == $p['seller_id']) {
        $_SESSION['flash_msg']  = 'You cannot enquire about your own property.';
        $_SESSION['flash_type'] = 'warning';
    } else {
        $stmt = $conn->prepare("INSERT INTO enquiries (property_id, buyer_id, seller_id, message)
                                VALUES (?, ?, ?, ?)");
        $stmt->bind_param('iiis', $id, $buyerId, $p['seller_id'], $msg);
        $stmt->execute();

        // Notify seller about new enquiry
        $buyerName  = $_SESSION['user_name'];
        $nTitle     = 'New Enquiry Received';
        $nMsg       = $buyerName . ' sent an enquiry on your property "' . $p['title'] . '"';
        $nLink      = 'enquiries.php';
        $sellerId   = $p['seller_id'];
        $nStmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
        $nStmt->bind_param('isss', $sellerId, $nTitle, $nMsg, $nLink);
        $nStmt->execute();

        redirect("property.php?id=$id", 'Enquiry sent! The seller will reply soon.');
    }
    header("Location: property.php?id=$id");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'review') {
    requireLogin();
    $rating  = (int)($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $uid     = $_SESSION['user_id'];

    if ($rating < 1 || $rating > 5) {
        redirect("property.php?id=$id", 'Please select a rating.', 'warning');
    } else {
        $stmt = $conn->prepare("INSERT INTO reviews (property_id, user_id, rating, comment)
                                VALUES (?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment)");
        $stmt->bind_param('iiis', $id, $uid, $rating, $comment);
        $stmt->execute();
        redirect("property.php?id=$id", 'Review submitted!');
    }
}

$revResult = $conn->query("SELECT r.*, u.name FROM reviews r
                            JOIN users u ON r.user_id = u.id
                            WHERE r.property_id = $id
                            ORDER BY r.created_at DESC");
$reviews = $revResult->fetch_all(MYSQLI_ASSOC);
$avgRating = count($reviews) > 0
           ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1)
           : 0;

$pageTitle = $p['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">

       
        <div class="col-lg-8">

           
            <nav aria-label="breadcrumb" class="mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/index.php" class="text-success">Properties</a></li>
                        <li class="breadcrumb-item"><?= e($p['city']) ?></li>
                        <li class="breadcrumb-item active"><?= e($p['title']) ?></li>
                    </ol>
                    <!-- PDF Download Button -->
                    <a href="<?= SITE_URL ?>/property-pdf.php?id=<?= $id ?>" target="_blank"
                       class="btn btn-danger btn-sm">
                        <i class="fa fa-file-pdf me-1"></i> Download PDF
                    </a>
                </div>
            </nav>

           
            <?php if ($isMine || $isAdmin): ?>
            <div class="mb-3">
                <span class="badge badge-<?= $p['status'] ?> fs-6">
                    Status: <?= ucfirst($p['status']) ?>
                </span>
                <?php if ($isMine): ?>
                <a href="<?= SITE_URL ?>/edit-property.php?id=<?= $id ?>"
                   class="btn btn-warning btn-sm ms-2">
                    <i class="fa fa-pen me-1"></i>Edit
                </a>
                <a href="<?= SITE_URL ?>/delete-property.php?id=<?= $id ?>"
                   class="btn btn-danger btn-sm ms-1"
                   onclick="return confirm('Delete this property?')">
                    <i class="fa fa-trash me-1"></i>Delete
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            
            <div class="mb-3">
                <?php if (!empty($images)): ?>
                    <!-- Main image -->
                    <img src="<?= UPLOAD_URL . e($images[0]['image_path']) ?>"
                         class="gallery-img mb-2 w-100" id="mainImg"
                         alt="<?= e($p['title']) ?>">

                    
                    <?php if (count($images) > 1): ?>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php foreach ($images as $idx => $img): ?>
                        <img src="<?= UPLOAD_URL . e($img['image_path']) ?>"
                             class="gallery-thumb <?= $idx === 0 ? 'active' : '' ?>"
                             onclick="document.getElementById('mainImg').src=this.src;
                                      document.querySelectorAll('.gallery-thumb').forEach(t=>t.classList.remove('active'));
                                      this.classList.add('active')"
                             alt="Image <?= $idx + 1 ?>">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="img-placeholder gallery-img">
                        <i class="fa fa-house fa-3x text-success"></i>
                    </div>
                <?php endif; ?>
            </div>

          
            <h2 class="fw-bold mb-1"><?= e($p['title']) ?></h2>
            <p class="text-muted mb-2">
                <i class="fa fa-location-dot text-success me-1"></i>
                <?= e($p['address'] ?: $p['city']) ?>
            </p>
            <div class="mb-3">
                <span class="badge badge-<?= $p['type'] ?> me-1"><?= strtoupper($p['type']) ?></span>
                <span class="badge bg-secondary me-2"><?= ucfirst($p['category']) ?></span>
                <?php if ($avgRating > 0): ?>
                <span class="text-warning">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fa fa-star<?= $i <= $avgRating ? '' : '-o' ?>"></i>
                    <?php endfor; ?>
                    <small class="text-muted">(<?= count($reviews) ?> reviews)</small>
                </span>
                <?php endif; ?>
            </div>

        
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="text-center p-3 bg-light rounded-3">
                        <i class="fa fa-bed text-success fa-lg mb-1"></i>
                        <div class="fw-bold"><?= $p['bedrooms'] ?: '—' ?></div>
                        <small class="text-muted">Bedrooms</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-center p-3 bg-light rounded-3">
                        <i class="fa fa-shower text-success fa-lg mb-1"></i>
                        <div class="fw-bold"><?= $p['bathrooms'] ?: '—' ?></div>
                        <small class="text-muted">Bathrooms</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-center p-3 bg-light rounded-3">
                        <i class="fa fa-ruler-combined text-success fa-lg mb-1"></i>
                        <div class="fw-bold"><?= $p['area_sqft'] ? number_format($p['area_sqft']) : '—' ?></div>
                        <small class="text-muted">Sq.ft</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-center p-3 bg-light rounded-3">
                        <i class="fa fa-eye text-success fa-lg mb-1"></i>
                        <div class="fw-bold"><?= $p['views'] ?></div>
                        <small class="text-muted">Views</small>
                    </div>
                </div>
            </div>

           
            <?php if ($p['description']): ?>
            <div class="mb-4">
                <div class="section-title">Description</div>
                <p class="text-muted" style="white-space: pre-line"><?= e($p['description']) ?></p>
            </div>
            <?php endif; ?>

          
            <?php if (!empty($amenities)): ?>
            <div class="mb-4">
                <div class="section-title">Amenities</div>
                <div>
                    <?php
                    $amenList = [
                        'has_parking'  => ['car',         'Parking'],
                        'has_wifi'     => ['wifi',         'WiFi'],
                        'is_furnished' => ['couch',        'Furnished'],
                        'has_gym'      => ['dumbbell',     'Gym'],
                        'has_pool'     => ['person-swimming','Swimming Pool'],
                        'has_security' => ['shield-halved','Security'],
                    ];
                    foreach ($amenList as $key => [$icon, $label]):
                        if (!empty($amenities[$key])):
                    ?>
                    <span class="amenity-badge">
                        <i class="fa fa-<?= $icon ?>"></i> <?= $label ?>
                    </span>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </div>
            </div>
            <?php endif; ?>

            
            <div class="mb-4">
                <div class="section-title">Reviews (<?= count($reviews) ?>)</div>

                <?php if (isLoggedIn() && !$isMine): ?>
               
                <form method="POST" class="card p-3 mb-3 border-0 bg-light rounded-3">
                    <input type="hidden" name="action" value="review">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Your Rating</label>
                        <div class="d-flex gap-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="rating"
                                       id="r<?= $i ?>" value="<?= $i ?>" required>
                                <label class="form-check-label" for="r<?= $i ?>">
                                    <?= $i ?><i class="fa fa-star text-warning ms-1"></i>
                                </label>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="mb-2">
                        <textarea name="comment" class="form-control" rows="2"
                                  placeholder="Share your experience..."></textarea>
                    </div>
                    <button class="btn btn-success btn-sm">Submit Review</button>
                </form>
                <?php elseif (!isLoggedIn()): ?>
                <p class="text-muted small">
                    <a href="<?= SITE_URL ?>/login.php" class="text-success">Login</a> to write a review.
                </p>
                <?php endif; ?>

                <?php foreach ($reviews as $r): ?>
                <div class="border-bottom py-2">
                    <div class="d-flex justify-content-between">
                        <strong class="small"><?= e($r['name']) ?></strong>
                        <span class="text-warning small">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa fa-star<?= $i <= $r['rating'] ? '' : '-o' ?>"></i>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <p class="small text-muted mb-0"><?= e($r['comment']) ?></p>
                </div>
                <?php endforeach; ?>
                <?php if (empty($reviews)): ?>
                <p class="text-muted small">No reviews yet. Be the first!</p>
                <?php endif; ?>
            </div>

        </div>

        
        <div class="col-lg-4">

         
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-4">
                    <div class="text-success fw-bold fs-3 mb-1">
                        <?= formatPrice($p['price'], $p['type']) ?>
                    </div>
                    <p class="text-muted small mb-3">
                        <?= $p['type'] === 'rent' ? 'Per Month' : 'Total Sale Price' ?> ·
                        <?= e($p['city']) ?>
                    </p>

                    
                    <form method="POST" class="mb-2">
                        <input type="hidden" name="action" value="toggle_fav">
                        <button type="submit" class="btn <?= $isFav ? 'btn-danger' : 'btn-outline-danger' ?> w-100">
                            <i class="fa fa-heart me-2"></i>
                            <?= $isFav ? 'Saved to Favourites' : 'Save to Favourites' ?>
                        </button>
                    </form>
                </div>
            </div>

           
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-3">
                    <div class="section-title">Listed By</div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center"
                             style="width:40px;height:40px;font-size:1.1rem">
                            <?= strtoupper(substr($p['seller_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="fw-semibold"><?= e($p['seller_name']) ?></div>
                            <?php if ($p['seller_phone']): ?>
                            <small class="text-muted">
                                <i class="fa fa-phone me-1"></i><?= e($p['seller_phone']) ?>
                            </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <small class="text-muted">
                        <i class="fa fa-calendar me-1"></i>
                        Listed <?= date('d M Y', strtotime($p['created_at'])) ?>
                    </small>
                </div>
            </div>

           
            <?php if (isLoggedIn() && !$isMine): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-3">
                    <div class="section-title">Send Enquiry</div>
                    <form method="POST">
                        <input type="hidden" name="action" value="enquiry">
                        <textarea name="message" class="form-control mb-2" rows="3"
                                  placeholder="Hi, I'm interested in this property. Is it still available?"
                                  required></textarea>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fa fa-paper-plane me-2"></i>Send Message
                        </button>
                    </form>
                </div>
            </div>
            <?php elseif (!isLoggedIn()): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-3 text-center">
                    <p class="text-muted">
                        <a href="<?= SITE_URL ?>/login.php" class="text-success">Login</a>
                        to contact the seller or save this property.
                    </p>
                </div>
            </div>
            <?php endif; ?>

           
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-3">
                    <div class="section-title">
                        <i class="fa fa-calculator me-1"></i>EMI Calculator
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Property Price (₹)</label>
                        <input type="number" id="emiPrice" class="form-control form-control-sm"
                               value="<?= $p['price'] ?>" oninput="calcEMI()">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label small">Down Payment (₹)</label>
                            <input type="number" id="emiDown" class="form-control form-control-sm"
                                   value="<?= round($p['price'] * 0.2) ?>" oninput="calcEMI()">
                        </div>
                        <div class="col">
                            <label class="form-label small">Rate (%/yr)</label>
                            <input type="number" id="emiRate" class="form-control form-control-sm"
                                   value="8.5" step="0.1" oninput="calcEMI()">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Tenure (years)</label>
                        <input type="range" id="emiYears" class="form-range" min="5" max="30"
                               value="20" oninput="calcEMI(); document.getElementById('yrOut').textContent=this.value">
                        <small class="text-muted"><span id="yrOut">20</span> years</small>
                    </div>
                    <div class="bg-success bg-opacity-10 rounded-3 p-3 text-center">
                        <div class="text-muted small">Monthly EMI</div>
                        <div class="fs-4 fw-bold text-success" id="emiResult">—</div>
                        <div class="small text-muted mt-1">
                            Total Interest: <span id="emiInterest">—</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>

function calcEMI() {
    var P = parseFloat(document.getElementById('emiPrice').value) || 0;
    var D = parseFloat(document.getElementById('emiDown').value)  || 0;
    var r = (parseFloat(document.getElementById('emiRate').value) || 0) / 12 / 100;
    var n = parseInt(document.getElementById('emiYears').value) * 12;
    var loan = Math.max(P - D, 0);

    if (r === 0 || loan === 0) {
        document.getElementById('emiResult').textContent = '—';
        return;
    }

    var emi   = loan * r * Math.pow(1+r,n) / (Math.pow(1+r,n) - 1);
    var total = emi * n;
    var interest = total - loan;

    
    function fmt(x) {
        if (x >= 10000000) return '₹' + (x/10000000).toFixed(2) + ' Cr';
        if (x >= 100000)   return '₹' + (x/100000).toFixed(1) + 'L';
        return '₹' + Math.round(x).toLocaleString('en-IN');
    }

    document.getElementById('emiResult').textContent   = fmt(emi) + '/mo';
    document.getElementById('emiInterest').textContent = fmt(interest);
}


calcEMI();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
