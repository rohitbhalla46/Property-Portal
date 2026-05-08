<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

requireLogin();
if (!hasRole('seller') && !hasRole('admin')) {
    redirect(SITE_URL . '/index.php', 'Only sellers can post properties.', 'warning');
}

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

    // Amenities (checkboxes — if checked value is 1, else 0)
    $parking  = isset($_POST['parking'])  ? 1 : 0;
    $wifi     = isset($_POST['wifi'])     ? 1 : 0;
    $gym      = isset($_POST['gym'])      ? 1 : 0;
    $pool     = isset($_POST['pool'])     ? 1 : 0;
    $furnished = isset($_POST['furnished']) ? 1 : 0;
    $security = isset($_POST['security']) ? 1 : 0;

    if (!$title || !$type || !$category || !$price || !$city) {
        $error = 'Please fill in all required fields (Title, Type, Category, Price, City).';
    } else {
        $sellerId = $_SESSION['user_id'];

       
        $stmt = $conn->prepare("INSERT INTO properties
            (seller_id, title, description, type, category, price, city, address, area_sqft, bedrooms, bathrooms)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('issssdsssii',
            $sellerId, $title, $description, $type, $category,
            $price, $city, $address, $area, $bedrooms, $bathrooms
        );
        if (!$stmt->execute()) {
            $error = 'Database error: ' . $stmt->error . ' — ' . $conn->error;
        } else {
        $propId = $conn->insert_id;

     
        $astmt = $conn->prepare("INSERT INTO amenities
            (property_id, has_parking, has_wifi, has_gym, has_pool, is_furnished, has_security)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $astmt->bind_param('iiiiiii', $propId, $parking, $wifi, $gym, $pool, $furnished, $security);
        $astmt->execute();

        
        if (!empty($_FILES['images']['name'][0])) {
            $first = true;
            foreach ($_FILES['images']['tmp_name'] as $idx => $tmpName) {
                if (!$tmpName || $_FILES['images']['error'][$idx] !== 0) continue;

                $ext      = strtolower(pathinfo($_FILES['images']['name'][$idx], PATHINFO_EXTENSION));
                $allowed  = ['jpg','jpeg','png','webp'];

                if (!in_array($ext, $allowed)) continue;

               
                $filename = uniqid('prop_') . '.' . $ext;
                $dest     = UPLOAD_PATH . $filename;

                if (move_uploaded_file($tmpName, $dest)) {
                    $isPrimary = $first ? 1 : 0;
                    $istmt = $conn->prepare("INSERT INTO property_images (property_id, image_path, is_primary)
                                            VALUES (?, ?, ?)");
                    $istmt->bind_param('isi', $propId, $filename, $isPrimary);
                    $istmt->execute();
                    $first = false;
                }

                if ($idx >= 4) break; // max 5 images
            }
        }

        redirect(SITE_URL . '/seller-dashboard.php',
                 'Property posted! It will be visible after admin approval.');
        } 
    }
}

$pageTitle = 'Post Property';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h2><i class="fa fa-house-circle-plus text-success me-2"></i>Post New Property</h2>
        <p class="text-muted mb-0">Fill in the details below. Your listing will go live after admin approval.</p>
    </div>
</div>

<div class="container py-2 pb-5">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">

         
            <div class="col-lg-8">

               
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="section-title mb-3">Basic Information</div>

                        <div class="mb-3">
                            <label class="form-label">Property Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control"
                                   placeholder="e.g. 2 BHK Apartment in Model Town, Ludhiana"
                                   value="<?= e($_POST['title'] ?? '') ?>" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Listing Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-select" required>
                                    <option value="">-- Select --</option>
                                    <option value="rent" <?= (($_POST['type'] ?? '') === 'rent') ? 'selected' : '' ?>>For Rent</option>
                                    <option value="sale" <?= (($_POST['type'] ?? '') === 'sale') ? 'selected' : '' ?>>For Sale</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                <select name="category" class="form-select" required>
                                    <option value="">-- Select --</option>
                                    <?php foreach (['apartment','house','villa','plot','commercial'] as $cat): ?>
                                    <option value="<?= $cat ?>" <?= (($_POST['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                                        <?= ucfirst($cat) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Price (₹) <span class="text-danger">*</span></label>
                                <input type="number" name="price" class="form-control"
                                       placeholder="e.g. 4500000"
                                       value="<?= e($_POST['price'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"
                                      placeholder="Describe the property — location benefits, nearby landmarks, special features..."><?= e($_POST['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

              
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="section-title mb-3">Location</div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" class="form-control"
                                       placeholder="Ludhiana"
                                       value="<?= e($_POST['city'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Full Address</label>
                                <input type="text" name="address" class="form-control"
                                       placeholder="Street, Sector, Colony..."
                                       value="<?= e($_POST['address'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

               
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="section-title mb-3">Property Details</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Area (sq.ft)</label>
                                <input type="number" name="area" class="form-control"
                                       value="<?= e($_POST['area'] ?? '') ?>" placeholder="e.g. 1200">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bedrooms (BHK)</label>
                                <select name="bedrooms" class="form-select">
                                    <option value="0">Studio / N/A</option>
                                    <?php for ($i = 1; $i <= 6; $i++): ?>
                                    <option value="<?= $i ?>" <?= (($_POST['bedrooms'] ?? 0) == $i) ? 'selected' : '' ?>>
                                        <?= $i ?> BHK
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bathrooms</label>
                                <select name="bathrooms" class="form-select">
                                    <?php for ($i = 0; $i <= 5; $i++): ?>
                                    <option value="<?= $i ?>" <?= (($_POST['bathrooms'] ?? 0) == $i) ? 'selected' : '' ?>>
                                        <?= $i ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

              
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="section-title mb-3">Amenities</div>
                        <div class="row g-2">
                            <?php
                            $amenitiesList = [
                                'parking'   => ['car',          'Parking'],
                                'wifi'      => ['wifi',          'WiFi'],
                                'furnished' => ['couch',         'Furnished'],
                                'gym'       => ['dumbbell',      'Gym'],
                                'pool'      => ['person-swimming','Swimming Pool'],
                                'security'  => ['shield-halved', 'Security Guard'],
                            ];
                            foreach ($amenitiesList as $name => [$icon, $label]):
                            ?>
                            <div class="col-6 col-md-4">
                                <div class="form-check border rounded-3 p-2">
                                    <input class="form-check-input" type="checkbox"
                                           name="<?= $name ?>" id="<?= $name ?>"
                                           <?= isset($_POST[$name]) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="<?= $name ?>">
                                        <i class="fa fa-<?= $icon ?> text-success me-1"></i>
                                        <?= $label ?>
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </div>

          
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 mb-4 sticky-top" style="top:80px">
                    <div class="card-body p-4">

                        
                        <div class="section-title mb-3">Property Photos</div>
                        <div class="mb-3">
                            <label class="form-label small text-muted">
                                Upload up to 5 photos (JPG, PNG). First image will be the cover photo.
                            </label>
                            <input type="file" name="images[]" class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple onchange="previewImages(this)">
                        </div>

                        
                        <div id="imgPreview" class="d-flex flex-wrap gap-2 mb-3"></div>

                        <hr>

                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fa fa-paper-plane me-2"></i>Submit Listing
                            </button>
                            <a href="<?= SITE_URL ?>/seller-dashboard.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>

                        <p class="text-muted small mt-2 mb-0 text-center">
                            <i class="fa fa-info-circle me-1"></i>
                            Your listing will be reviewed by admin before going live.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>

function previewImages(input) {
    var preview = document.getElementById('imgPreview');
    preview.innerHTML = '';
    var files = Array.from(input.files).slice(0, 5); // max 5
    files.forEach(function(file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.createElement('img');
            img.src = e.target.result;
            img.style = 'width:70px;height:60px;object-fit:cover;border-radius:6px;';
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>