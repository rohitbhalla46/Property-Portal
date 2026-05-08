<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

requireLogin();
if (!hasRole('seller') && !hasRole('admin')) {
    redirect(SITE_URL . '/index.php', 'Access denied.', 'danger');
}

$uid = $_SESSION['user_id'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enquiry_id'])) {
    $enqId = (int)$_POST['enquiry_id'];
    $reply = trim($_POST['reply'] ?? '');

    if ($reply) {
        // Make sure this enquiry belongs to current seller
        $stmt = $conn->prepare("UPDATE enquiries SET reply=? WHERE id=? AND seller_id=?");
        $stmt->bind_param('sii', $reply, $enqId, $uid);
        $stmt->execute();

        // Get enquiry details to send notification to buyer
        $enqInfo = $conn->prepare("SELECT e.buyer_id, p.title, p.id as prop_id
                                   FROM enquiries e
                                   JOIN properties p ON e.property_id = p.id
                                   WHERE e.id = ?");
        $enqInfo->bind_param('i', $enqId);
        $enqInfo->execute();
        $enqData = $enqInfo->get_result()->fetch_assoc();

        if ($enqData) {
            // Create notification for buyer
            $buyerId    = $enqData['buyer_id'];
            $propTitle  = $enqData['title'];
            $propId     = $enqData['prop_id'];
            $sellerName = $_SESSION['user_name'];
            $notifTitle = 'Reply to your enquiry';
            $notifMsg   = $sellerName . ' replied to your enquiry on "' . $propTitle . '"';
            $notifLink  = 'property.php?id=' . $propId;

            $nStmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
            $nStmt->bind_param('isss', $buyerId, $notifTitle, $notifMsg, $notifLink);
            $nStmt->execute();
        }

        redirect(SITE_URL . '/enquiries.php', 'Reply sent successfully!');
    } else {
        redirect(SITE_URL . '/enquiries.php', 'Reply cannot be empty.', 'warning');
    }
}


$filter = $_GET['filter'] ?? 'all'; 
$whereExtra = '';
if ($filter === 'pending') $whereExtra = "AND e.reply IS NULL";
if ($filter === 'replied') $whereExtra = "AND e.reply IS NOT NULL";

$enqRes = $conn->query("SELECT e.*, p.title as prop_title, p.id as prop_id,
                                u.name as buyer_name, u.email as buyer_email, u.phone as buyer_phone
                         FROM enquiries e
                         JOIN properties p ON e.property_id = p.id
                         JOIN users u ON e.buyer_id = u.id
                         WHERE e.seller_id = $uid $whereExtra
                         ORDER BY e.created_at DESC");

$pendingCount = $conn->query("SELECT COUNT(*) as c FROM enquiries WHERE seller_id=$uid AND reply IS NULL")->fetch_assoc()['c'];

$pageTitle = 'My Enquiries';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fa fa-envelope text-success me-2"></i>Enquiries Inbox</h2>
            <p class="text-muted mb-0">
                <?= $pendingCount ?> pending <?= $pendingCount === 1 ? 'reply' : 'replies' ?> needed
            </p>
        </div>
        <a href="<?= SITE_URL ?>/seller-dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="fa fa-arrow-left me-1"></i>Dashboard
        </a>
    </div>
</div>

<div class="container py-3 pb-5">

    <!-- Filter tabs -->
    <div class="btn-group mb-4">
        <a href="enquiries.php?filter=all"
           class="btn btn-<?= $filter === 'all' ? 'success' : 'outline-success' ?>">All</a>
        <a href="enquiries.php?filter=pending"
           class="btn btn-<?= $filter === 'pending' ? 'warning' : 'outline-warning' ?>">
           Pending <?= $pendingCount > 0 ? "<span class='badge bg-danger ms-1'>$pendingCount</span>" : '' ?>
        </a>
        <a href="enquiries.php?filter=replied"
           class="btn btn-<?= $filter === 'replied' ? 'success' : 'outline-success' ?>">Replied</a>
    </div>

    <?php if ($enqRes->num_rows === 0): ?>
    <div class="text-center py-5 text-muted">
        <i class="fa fa-inbox fa-3x mb-3"></i>
        <h5>No enquiries found</h5>
        <p>When buyers message you, they will appear here.</p>
    </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php while ($enq = $enqRes->fetch_assoc()): ?>
        <div class="col-12" id="enq-<?= $enq['id'] ?>">
            <div class="card border-0 shadow-sm rounded-4 <?= !$enq['reply'] ? 'border-start border-warning border-3' : '' ?>">
                <div class="card-body p-4">

                    <div class="row g-3">

                        <!-- Left: Enquiry info -->
                        <div class="col-md-8">
                            <!-- Buyer info -->
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold"
                                     style="width:36px;height:36px;font-size:0.9rem;flex-shrink:0">
                                    <?= strtoupper(substr($enq['buyer_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-semibold"><?= e($enq['buyer_name']) ?></div>
                                    <div class="small text-muted">
                                        <?= e($enq['buyer_email']) ?>
                                        <?= $enq['buyer_phone'] ? ' · ' . e($enq['buyer_phone']) : '' ?>
                                    </div>
                                </div>
                                <div class="ms-auto">
                                    <small class="text-muted">
                                        <?= date('d M Y, h:i A', strtotime($enq['created_at'])) ?>
                                    </small>
                                </div>
                            </div>

                          
                            <p class="small text-muted mb-2">
                                <i class="fa fa-house me-1 text-success"></i>
                                Re: <a href="<?= SITE_URL ?>/property.php?id=<?= $enq['prop_id'] ?>"
                                        class="text-success"><?= e($enq['prop_title']) ?></a>
                            </p>

                         
                            <div class="bg-light rounded-3 p-3 mb-3">
                                <small class="text-muted d-block mb-1">
                                    <i class="fa fa-comment me-1"></i>Buyer's Message:
                                </small>
                                <p class="mb-0"><?= e($enq['message']) ?></p>
                            </div>

                     
                            <?php if ($enq['reply']): ?>
                            <div class="bg-success bg-opacity-10 rounded-3 p-3 border-start border-success border-2">
                                <small class="text-success d-block mb-1">
                                    <i class="fa fa-reply me-1"></i>Your Reply:
                                </small>
                                <p class="mb-0"><?= e($enq['reply']) ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                   
                        <div class="col-md-4">
                            <?php if (!$enq['reply']): ?>
                            <form method="POST">
                                <input type="hidden" name="enquiry_id" value="<?= $enq['id'] ?>">
                                <label class="form-label small fw-semibold text-warning">
                                    <i class="fa fa-reply me-1"></i>Send Reply
                                </label>
                                <textarea name="reply" class="form-control mb-2" rows="4"
                                          placeholder="Type your reply to the buyer..."
                                          required></textarea>
                                <button type="submit" class="btn btn-success w-100 btn-sm">
                                    <i class="fa fa-paper-plane me-1"></i>Send Reply
                                </button>
                            </form>
                            <?php else: ?>
                            <div class="text-center py-3">
                                <span class="badge bg-success p-2 fs-6">
                                    <i class="fa fa-check me-1"></i>Replied
                                </span>
                                <p class="small text-muted mt-2">You've already replied to this enquiry.</p>
                            </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
