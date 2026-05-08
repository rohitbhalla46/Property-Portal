<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/seller-dashboard.php', 'Invalid property.', 'danger');


$stmt = $conn->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) redirect(SITE_URL . '/seller-dashboard.php', 'Property not found.', 'danger');


if ($p['seller_id'] != $_SESSION['user_id'] && !hasRole('admin')) {
    redirect(SITE_URL . '/seller-dashboard.php', 'Access denied.', 'danger');
}


$amenRes = $conn->query("SELECT * FROM amenities WHERE property_id = $id");
$amenities = $amenRes->num_rows > 0 ? $amenRes->fetch_assoc() : [];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $type        = $_POST['type']     ?? '';
    $category    = $_POST['category'] ?? '';
    $price       = (float)($_POST['price']    ?? 0);
    $city        = trim($_POST['city']        ?? '');
    $address     = trim($_POST['address']     ?? '');
    $area        = (int)($_POST['area']       ?? 0);
    $bedrooms    = (int)($_POST['bedrooms']   ?? 0);
    $bathrooms   = (int)($_POST['bathrooms']  ?? 0);
    $parking     = isset($_POST['parking'])  ? 1 : 0;
    $wifi        = isset($_POST['wifi'])     ? 1 : 0;
    $gym         = isset($_POST['gym'])      ? 1 : 0;
    $pool        = isset($_POST['pool'])     ? 1 : 0;
    $furnished   = isset($_POST['furnished']) ? 1 : 0;
    $security    = isset($_POST['security']) ? 1 : 0;

    if (!$title || !$type || !$category || !$price || !$city) {
        $error = 'Please fill in all required fields.';
    } else {
        // Update property — reset to pending so admin re-approves
        $stmt = $conn->prepare("UPDATE properties SET
            title=?, description=?, type=?, category=?, price=?,
            city=?, address=?, area_sqft=?, bedrooms=?, bathrooms=?,
            status='pending'
            WHERE id=?");
        $stmt->bind_param('ssssdsssiii',
            $title, $description, $type, $category, $price,
            $city, $address, $area, $bedrooms, $bathrooms, $id
        );
        $stmt->execute();

        // Update or insert amenities
        $astmt = $conn->prepare("INSERT INTO amenities
            (property_id, has_parking, has_wifi, has_gym, has_pool, is_furnished, has_security)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            has_parking=?, has_wifi=?, has_gym=?, has_pool=?, is_furnished=?, has_security=?");
        $astmt->bind_param('iiiiiiiiiiiii',
            $id, $parking, $wifi, $gym, $pool, $furnished, $security,
            $parking, $wifi, $gym, $pool, $furnished, $security
        );
        $astmt->execute();

        
        if (!empty($_FILES['images']['name'][0])) {
            // Delete old images from DB (keep files for simplicity)
            $conn->query("DELETE FROM property_images WHERE property_id = $id");

            foreach ($_FILES['images']['tmp_name'] as $idx => $tmpName) {
                if (!$tmpName || $_FILES['images']['error'][$idx] !== 0) continue;
                $ext     = strtolower(pathinfo($_FILES['images']['name'][$idx], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
                $fname   = uniqid('prop_') . '.' . $ext;
                if (move_uploaded_file($tmpName, UPLOAD_PATH . $fname)) {
                    $isPrimary = $idx === 0 ? 1 : 0;
                    $istmt = $conn->prepare("INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?,?,?)");
                    $istmt->bind_param('isi', $id, $fname, $isPrimary);
                    $istmt->execute();
                }
                if ($idx >= 4) break;
            }
        }

        redirect(SITE_URL . '/seller-dashboard.php', 'Property updated! Awaiting admin approval again.');
    }
}


$val = function($field) use ($p) {
    return e($_POST[$field] ?? $p[$field] ?? '');
};

$pageTitle = 'Edit Property';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h2><i class="fa fa-pen-to-square text-warning me-2"></i>Edit Property</h2>
        <p class="text-muted mb-0"><?= e($p['title']) ?></p>
    </div>
</div>

<div class="container py-3 pb-5">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="alert alert-info">
        <i class="fa fa-info-circle me-2"></i>
        After editing, the property status will reset to <strong>Pending</strong> for admin review.
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            <div class="col-lg-8">

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="section-title mb-3">Basic Information</div>

                        <div class="mb-3">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control"
                                   value="<?= $val('title') ?>" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-select">
                                    <option value="rent" <?= $val('type') === 'rent' ? 'selected' : '' ?>>Rent</option>
                                    <option value="sale" <?= $val('type') === 'sale' ? 'selected' : '' ?>>Sale</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-select">
                                    <?php foreach (['apartment','house','villa','plot','commercial'] as $cat): ?>
                                    <option value="<?= $cat ?>" <?= $val('category') === $cat ? 'selected' : '' ?>>
                                        <?= ucfirst($cat) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Price (₹)</label>
                                <input type="number" name="price" class="form-control"
                                       value="<?= $val('price') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"><?= $val('description') ?></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" value="<?= $val('city') ?>">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Address</label>
                                <input type="text" name="address" class="form-control" value="<?= $val('address') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="section-title mb-3">Details & Amenities</div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Area (sq.ft)</label>
                                <input type="number" name="area" class="form-control" value="<?= $val('area_sqft') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bedrooms</label>
                                <select name="bedrooms" class="form-select">
                                    <?php for ($i = 0; $i <= 6; $i++): ?>
                                    <option value="<?= $i ?>" <?= $val('bedrooms') == $i ? 'selected' : '' ?>>
                                        <?= $i === 0 ? 'Studio' : $i . ' BHK' ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bathrooms</label>
                                <select name="bathrooms" class="form-select">
                                    <?php for ($i = 0; $i <= 5; $i++): ?>
                                    <option value="<?= $i ?>" <?= $val('bathrooms') == $i ? 'selected' : '' ?>><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                       
                        <div class="row g-2">
                            <?php
                            $amenMap = [
                                'parking'   => ['has_parking',  'car',           'Parking'],
                                'wifi'      => ['has_wifi',     'wifi',          'WiFi'],
                                'furnished' => ['is_furnished', 'couch',         'Furnished'],
                                'gym'       => ['has_gym',      'dumbbell',      'Gym'],
                                'pool'      => ['has_pool',     'person-swimming','Swimming Pool'],
                                'security'  => ['has_security', 'shield-halved', 'Security'],
                            ];
                            foreach ($amenMap as $name => [$dbKey, $icon, $label]):
                                $checked = isset($_POST[$name])
                                         ? isset($_POST[$name])
                                         : (!empty($amenities[$dbKey]));
                            ?>
                            <div class="col-6 col-md-4">
                                <div class="form-check border rounded-3 p-2">
                                    <input class="form-check-input" type="checkbox"
                                           name="<?= $name ?>" id="e<?= $name ?>"
                                           <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="e<?= $name ?>">
                                        <i class="fa fa-<?= $icon ?> text-success me-1"></i><?= $label ?>
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top:80px">
                    <div class="card-body p-4">
                        <div class="section-title mb-2">Update Photos</div>
                        <p class="small text-muted">Upload new images to replace existing ones. Leave blank to keep current images.</p>
                        <input type="file" name="images[]" class="form-control mb-3"
                               accept="image/jpeg,image/png,image/webp" multiple>
                        <hr>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-warning">
                                <i class="fa fa-save me-2"></i>Save Changes
                            </button>
                            <a href="<?= SITE_URL ?>/property.php?id=<?= $id ?>" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
