<?php
// admin/index.php — Admin Control Panel

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../db.php';

requireLogin();
if (!hasRole('admin')) {
    redirect(SITE_URL . '/index.php', 'Access denied.', 'danger');
}

// ---- Handle Approve / Reject ----
if (isset($_GET['action']) && isset($_GET['id'])) {
    $propId = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        $conn->query("UPDATE properties SET status='approved' WHERE id=$propId");

        // Notify seller
        $propInfo = $conn->query("SELECT seller_id, title FROM properties WHERE id=$propId")->fetch_assoc();
        if ($propInfo) {
            $nTitle = 'Property Approved! 🎉';
            $nMsg   = 'Your property "' . $propInfo['title'] . '" has been approved and is now live on GharDhundo!';
            $nLink  = 'property.php?id=' . $propId;
            $sId    = $propInfo['seller_id'];
            $conn->query("INSERT INTO notifications (user_id, title, message, link)
                          VALUES ($sId, '$nTitle', '$nMsg', '$nLink')");
        }
        redirect(SITE_URL . '/admin/index.php', 'Property approved and now live!');
    }
    if ($action === 'reject') {
        $conn->query("UPDATE properties SET status='rejected' WHERE id=$propId");
        redirect(SITE_URL . '/admin/index.php', 'Property rejected.', 'warning');
    }
    if ($action === 'delete') {
        $conn->query("DELETE FROM property_images WHERE property_id=$propId");
        $conn->query("DELETE FROM amenities WHERE property_id=$propId");
        $conn->query("DELETE FROM favourites WHERE property_id=$propId");
        $conn->query("DELETE FROM enquiries WHERE property_id=$propId");
        $conn->query("DELETE FROM reviews WHERE property_id=$propId");
        $conn->query("DELETE FROM properties WHERE id=$propId");
        redirect(SITE_URL . '/admin/index.php', 'Property deleted.');
    }
}

// ---- Stats ----
$totalProperties = $conn->query("SELECT COUNT(*) as c FROM properties")->fetch_assoc()['c'];
$pendingCount    = $conn->query("SELECT COUNT(*) as c FROM properties WHERE status='pending'")->fetch_assoc()['c'];
$approvedCount   = $conn->query("SELECT COUNT(*) as c FROM properties WHERE status='approved'")->fetch_assoc()['c'];
$totalUsers      = $conn->query("SELECT COUNT(*) as c FROM users WHERE role != 'admin'")->fetch_assoc()['c'];
$sellerCount     = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='seller'")->fetch_assoc()['c'];
$buyerCount      = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='buyer'")->fetch_assoc()['c'];
$totalEnquiries  = $conn->query("SELECT COUNT(*) as c FROM enquiries")->fetch_assoc()['c'];

// ---- Filter for properties list ----
$statusFilter = $_GET['status'] ?? 'pending';
$filterWhere  = $statusFilter !== 'all' ? "WHERE p.status = '$statusFilter'" : '';

$propsRes = $conn->query("SELECT p.*, u.name as seller_name, u.email as seller_email
    FROM properties p
    JOIN users u ON p.seller_id = u.id
    $filterWhere
    ORDER BY p.created_at DESC
    LIMIT 50");

$pageTitle = 'Admin Panel';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fa fa-shield-halved text-success me-2"></i>Admin Panel</h2>
            <p class="text-muted mb-0">Manage properties, users, and site activity</p>
        </div>
        <a href="<?= SITE_URL ?>/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa fa-globe me-1"></i>View Site
        </a>
    </div>
</div>

<div class="container py-3 pb-5">

    <!-- ===== STATS ===== -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="card text-center p-3 border-0 bg-primary text-white rounded-4">
                <div class="fs-2 fw-bold"><?= $totalProperties ?></div>
                <div class="small">All Properties</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center p-3 border-0 bg-warning rounded-4">
                <div class="fs-2 fw-bold"><?= $pendingCount ?></div>
                <div class="small">Pending Review</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center p-3 border-0 bg-success text-white rounded-4">
                <div class="fs-2 fw-bold"><?= $approvedCount ?></div>
                <div class="small">Approved</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center p-3 border-0 bg-dark text-white rounded-4">
                <div class="fs-2 fw-bold"><?= $totalUsers ?></div>
                <div class="small">Total Users</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center p-3 border-0 bg-info text-white rounded-4">
                <div class="fs-2 fw-bold"><?= $sellerCount ?></div>
                <div class="small">Sellers</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center p-3 border-0 bg-secondary text-white rounded-4">
                <div class="fs-2 fw-bold"><?= $totalEnquiries ?></div>
                <div class="small">Enquiries</div>
            </div>
        </div>
    </div>

    <!-- ===== PROPERTIES TABLE ===== -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="section-title mb-0">Manage Properties</div>
                <!-- Filter buttons -->
                <div class="btn-group btn-group-sm">
                    <a href="index.php?status=pending"
                       class="btn btn-<?= $statusFilter === 'pending' ? 'warning' : 'outline-warning' ?>">
                       Pending <?= $pendingCount > 0 ? "<span class='badge bg-danger'>$pendingCount</span>" : '' ?>
                    </a>
                    <a href="index.php?status=approved"
                       class="btn btn-<?= $statusFilter === 'approved' ? 'success' : 'outline-success' ?>">Approved</a>
                    <a href="index.php?status=rejected"
                       class="btn btn-<?= $statusFilter === 'rejected' ? 'danger' : 'outline-danger' ?>">Rejected</a>
                    <a href="index.php?status=all"
                       class="btn btn-<?= $statusFilter === 'all' ? 'secondary' : 'outline-secondary' ?>">All</a>
                </div>
            </div>

            <?php if ($propsRes->num_rows === 0): ?>
            <div class="text-center py-5 text-muted">
                <i class="fa fa-check-circle fa-3x mb-3 text-success"></i>
                <p>No <?= $statusFilter !== 'all' ? $statusFilter : '' ?> properties found.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Property</th>
                            <th>Seller</th>
                            <th>Price</th>
                            <th>City</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $propsRes->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold small">
                                    <a href="<?= SITE_URL ?>/property.php?id=<?= $row['id'] ?>"
                                       class="text-dark text-decoration-none" target="_blank">
                                        <?= e(substr($row['title'], 0, 40)) ?>
                                        <?= strlen($row['title']) > 40 ? '...' : '' ?>
                                    </a>
                                </div>
                                <small class="text-muted">
                                    <?= ucfirst($row['type']) ?> · <?= ucfirst($row['category']) ?>
                                </small>
                            </td>
                            <td>
                                <div class="small"><?= e($row['seller_name']) ?></div>
                                <small class="text-muted"><?= e($row['seller_email']) ?></small>
                            </td>
                            <td class="text-success fw-semibold small">
                                <?= formatPrice($row['price'], $row['type']) ?>
                            </td>
                            <td class="small"><?= e($row['city']) ?></td>
                            <td>
                                <span class="badge badge-<?= $row['status'] ?>">
                                    <?= ucfirst($row['status']) ?>
                                </span>
                            </td>
                            <td class="small text-muted">
                                <?= date('d M Y', strtotime($row['created_at'])) ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php if ($row['status'] !== 'approved'): ?>
                                    <a href="index.php?action=approve&id=<?= $row['id'] ?>"
                                       class="btn btn-success btn-sm"
                                       onclick="return confirm('Approve this listing?')">
                                        <i class="fa fa-check"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($row['status'] !== 'rejected'): ?>
                                    <a href="index.php?action=reject&id=<?= $row['id'] ?>"
                                       class="btn btn-warning btn-sm"
                                       onclick="return confirm('Reject this listing?')">
                                        <i class="fa fa-xmark"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="index.php?action=delete&id=<?= $row['id'] ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Permanently delete this property?')">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== USERS TABLE ===== -->
    <div class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-body p-0">
            <div class="p-3 border-bottom">
                <div class="section-title mb-0">Recent Users</div>
            </div>
            <div class="table-responsive">
                <?php
                $users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 20");
                ?>
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted small"><?= $u['id'] ?></td>
                            <td class="fw-semibold small"><?= e($u['name']) ?></td>
                            <td class="small"><?= e($u['email']) ?></td>
                            <td class="small text-muted"><?= e($u['phone'] ?: '—') ?></td>
                            <td>
                                <?php
                                $roleColors = ['admin' => 'danger', 'seller' => 'success', 'buyer' => 'info'];
                                $color = $roleColors[$u['role']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $color ?>"><?= ucfirst($u['role']) ?></span>
                            </td>
                            <td class="small text-muted">
                                <?= date('d M Y', strtotime($u['created_at'])) ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
