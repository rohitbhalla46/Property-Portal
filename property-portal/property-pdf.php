<?php
// property-pdf.php — Generate printable/downloadable property report
// No external library needed — uses browser's built-in Print to PDF

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: index.php"); exit(); }

// Fetch property
$stmt = $conn->prepare("SELECT p.*, u.name AS seller_name, u.phone AS seller_phone, u.email AS seller_email
                         FROM properties p JOIN users u ON p.seller_id = u.id
                         WHERE p.id = ? AND p.status = 'approved'");
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) { header("Location: index.php"); exit(); }

// Fetch primary image
$imgRes = $conn->query("SELECT image_path FROM property_images WHERE property_id=$id AND is_primary=1 LIMIT 1");
$imgRow = $imgRes->num_rows > 0 ? $imgRes->fetch_assoc() : null;
$imgUrl = $imgRow ? UPLOAD_URL . $imgRow['image_path'] : null;

// Fetch amenities
$amenRes = $conn->query("SELECT * FROM amenities WHERE property_id=$id");
$amenities = $amenRes->num_rows > 0 ? $amenRes->fetch_assoc() : [];

// Fetch reviews
$revRes = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as cnt FROM reviews WHERE property_id=$id");
$revData = $revRes->fetch_assoc();
$avgRating = round($revData['avg_rating'] ?? 0, 1);
$revCount  = $revData['cnt'] ?? 0;

// EMI calculation (20yr, 8.5%, 20% down)
$loanAmt = $p['price'] * 0.8;
$r       = 8.5 / 12 / 100;
$n       = 240;
$emi     = $loanAmt > 0 && $r > 0 ? round($loanAmt * $r * pow(1+$r,$n) / (pow(1+$r,$n)-1)) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($p['title']) ?> — Property Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f5f5f5;
            color: #222;
        }

        /* Print button bar — hidden when printing */
        .print-bar {
            background: #1b5e20;
            color: white;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .print-bar h4 { margin: 0; font-size: 1rem; }
        .btn-print {
            background: white;
            color: #1b5e20;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .btn-back {
            background: transparent;
            color: white;
            border: 1px solid rgba(255,255,255,0.5);
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
        }

        /* Main PDF page */
        .pdf-page {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        /* Header */
        .pdf-header {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: white;
            padding: 28px 32px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .pdf-header h1 { font-size: 1.5rem; margin-bottom: 4px; }
        .pdf-header p  { opacity: 0.85; font-size: 0.9rem; }
        .pdf-logo { font-size: 1.2rem; font-weight: 700; opacity: 0.9; }
        .pdf-date { font-size: 0.8rem; opacity: 0.75; text-align: right; }

        /* Property image */
        .pdf-image {
            width: 100%;
            height: 280px;
            object-fit: cover;
        }
        .pdf-no-image {
            width: 100%;
            height: 180px;
            background: #e8f5e9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: #4caf50;
        }

        /* Content */
        .pdf-body { padding: 28px 32px; }

        /* Price banner */
        .price-banner {
            background: #e8f5e9;
            border-left: 5px solid #2e7d32;
            padding: 14px 20px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .price-value { font-size: 1.8rem; font-weight: 700; color: #1b5e20; }
        .price-type  { font-size: 0.85rem; color: #555; }
        .badge-type  {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            background: #1b5e20;
            color: white;
        }

        /* Section title */
        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1b5e20;
            border-bottom: 2px solid #e8f5e9;
            padding-bottom: 6px;
            margin-bottom: 14px;
            margin-top: 22px;
        }

        /* Key facts grid */
        .facts-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 8px;
        }
        .fact-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
        }
        .fact-icon { font-size: 1.4rem; margin-bottom: 4px; }
        .fact-val  { font-size: 1.1rem; font-weight: 700; color: #222; }
        .fact-lbl  { font-size: 0.75rem; color: #888; }

        /* Info table */
        .info-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .info-table td { padding: 8px 12px; border-bottom: 1px solid #f0f0f0; }
        .info-table td:first-child { font-weight: 600; color: #555; width: 35%; }

        /* Amenities */
        .amenities-grid { display: flex; flex-wrap: wrap; gap: 8px; }
        .amenity-tag {
            background: #e8f5e9;
            color: #1b5e20;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.82rem;
            font-weight: 500;
        }

        /* EMI box */
        .emi-box {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border-radius: 10px;
            padding: 18px 22px;
        }
        .emi-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; margin-top: 12px; }
        .emi-item { text-align: center; }
        .emi-val  { font-size: 1.1rem; font-weight: 700; color: #0d47a1; }
        .emi-lbl  { font-size: 0.75rem; color: #555; }

        /* Seller box */
        .seller-box {
            background: #fff8e1;
            border-radius: 10px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .seller-avatar {
            width: 50px; height: 50px;
            border-radius: 50%;
            background: #1b5e20;
            color: white;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; font-weight: 700;
            flex-shrink: 0;
        }

        /* Footer */
        .pdf-footer {
            background: #f8f9fa;
            padding: 16px 32px;
            text-align: center;
            font-size: 0.8rem;
            color: #888;
            border-top: 1px solid #eee;
        }

        /* Disclaimer */
        .disclaimer {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 12px 16px;
            border-radius: 0 8px 8px 0;
            font-size: 0.8rem;
            color: #555;
            margin-top: 20px;
        }

        /* ===== PRINT STYLES ===== */
        @media print {
            body { background: white; }
            .print-bar { display: none !important; }
            .pdf-page {
                max-width: 100%;
                margin: 0;
                box-shadow: none;
                border-radius: 0;
            }
            @page { margin: 0.5cm; }
        }
    </style>
</head>
<body>

<!-- Top bar with Print button -->
<div class="print-bar">
    <div style="display:flex;align-items:center;gap:12px;">
        <a href="<?= SITE_URL ?>/property.php?id=<?= $id ?>" class="btn-back">← Back</a>
        <h4>🏠 Property Report — <?= e($p['title']) ?></h4>
    </div>
    <button class="btn-print" onclick="window.print()">
        🖨️ Download / Print PDF
    </button>
</div>

<!-- PDF Page Content -->
<div class="pdf-page">

    <!-- Header -->
    <div class="pdf-header">
        <div>
            <h1><?= e($p['title']) ?></h1>
            <p>📍 <?= e($p['address'] ?: $p['city']) ?>, <?= e($p['city']) ?></p>
        </div>
        <div style="text-align:right;">
            <div class="pdf-logo">🏠 <?= SITE_NAME ?></div>
            <div class="pdf-date">
                Generated: <?= date('d M Y, h:i A') ?><br>
                Property ID: #<?= $p['id'] ?>
            </div>
        </div>
    </div>

    <!-- Property Image -->
    <?php if ($imgUrl): ?>
        <img src="<?= $imgUrl ?>" class="pdf-image" alt="<?= e($p['title']) ?>">
    <?php else: ?>
        <div class="pdf-no-image">🏠</div>
    <?php endif; ?>

    <div class="pdf-body">

        <!-- Price Banner -->
        <div class="price-banner">
            <div>
                <div class="price-value"><?= formatPrice($p['price'], $p['type']) ?></div>
                <div class="price-type">
                    <?= $p['type'] === 'rent' ? 'Monthly Rent' : 'Sale Price' ?> ·
                    <?= ucfirst($p['category']) ?>
                </div>
            </div>
            <span class="badge-type"><?= strtoupper($p['type']) ?></span>
        </div>

        <!-- Key Facts -->
        <div class="section-title">Property Overview</div>
        <div class="facts-grid">
            <div class="fact-box">
                <div class="fact-icon">🛏️</div>
                <div class="fact-val"><?= $p['bedrooms'] ?: '—' ?></div>
                <div class="fact-lbl">Bedrooms</div>
            </div>
            <div class="fact-box">
                <div class="fact-icon">🚿</div>
                <div class="fact-val"><?= $p['bathrooms'] ?: '—' ?></div>
                <div class="fact-lbl">Bathrooms</div>
            </div>
            <div class="fact-box">
                <div class="fact-icon">📐</div>
                <div class="fact-val"><?= $p['area_sqft'] ? number_format($p['area_sqft']) : '—' ?></div>
                <div class="fact-lbl">Sq.ft Area</div>
            </div>
            <div class="fact-box">
                <div class="fact-icon">👁️</div>
                <div class="fact-val"><?= number_format($p['views']) ?></div>
                <div class="fact-lbl">Total Views</div>
            </div>
        </div>

        <!-- Property Details Table -->
        <div class="section-title">Property Details</div>
        <table class="info-table">
            <tr><td>Property Type</td><td><?= ucfirst($p['category']) ?></td></tr>
            <tr><td>Listing Type</td><td><?= ucfirst($p['type']) ?></td></tr>
            <tr><td>City</td><td><?= e($p['city']) ?></td></tr>
            <tr><td>Full Address</td><td><?= e($p['address'] ?: 'Not provided') ?></td></tr>
            <tr><td>Area</td><td><?= $p['area_sqft'] ? number_format($p['area_sqft']) . ' sq.ft' : 'Not specified' ?></td></tr>
            <tr><td>Listed On</td><td><?= date('d M Y', strtotime($p['created_at'])) ?></td></tr>
            <?php if ($avgRating > 0): ?>
            <tr><td>Rating</td><td><?= $avgRating ?>/5 ⭐ (<?= $revCount ?> reviews)</td></tr>
            <?php endif; ?>
        </table>

        <!-- Description -->
        <?php if ($p['description']): ?>
        <div class="section-title">Description</div>
        <p style="color:#444;font-size:.9rem;line-height:1.7;"><?= e($p['description']) ?></p>
        <?php endif; ?>

        <!-- Amenities -->
        <?php if (!empty($amenities)): ?>
        <div class="section-title">Amenities</div>
        <div class="amenities-grid">
            <?php
            $amenMap = [
                'has_parking'  => '🚗 Parking',
                'has_wifi'     => '📶 WiFi',
                'is_furnished' => '🛋️ Furnished',
                'has_gym'      => '💪 Gym',
                'has_pool'     => '🏊 Swimming Pool',
                'has_security' => '🔒 Security',
            ];
            foreach ($amenMap as $key => $label) {
                if (!empty($amenities[$key])) {
                    echo '<span class="amenity-tag">' . $label . '</span>';
                }
            }
            ?>
        </div>
        <?php endif; ?>

        <!-- EMI Calculation -->
        <?php if ($p['type'] === 'sale' && $emi > 0): ?>
        <div class="section-title">EMI Estimation</div>
        <div class="emi-box">
            <div style="font-size:.85rem;color:#555;">
                Based on 20% down payment, 8.5% interest rate, 20 year tenure
            </div>
            <div class="emi-grid">
                <div class="emi-item">
                    <div class="emi-val"><?= formatPrice($p['price'] * 0.2) ?></div>
                    <div class="emi-lbl">Down Payment (20%)</div>
                </div>
                <div class="emi-item">
                    <div class="emi-val"><?= formatPrice($emi) ?>/mo</div>
                    <div class="emi-lbl">Monthly EMI</div>
                </div>
                <div class="emi-item">
                    <div class="emi-val"><?= formatPrice($p['price'] * 0.8) ?></div>
                    <div class="emi-lbl">Loan Amount</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Seller Info -->
        <div class="section-title">Listed By</div>
        <div class="seller-box">
            <div class="seller-avatar"><?= strtoupper(substr($p['seller_name'], 0, 1)) ?></div>
            <div>
                <div style="font-weight:700;font-size:1rem;"><?= e($p['seller_name']) ?></div>
                <?php if ($p['seller_phone']): ?>
                <div style="color:#555;font-size:.9rem;">📞 <?= e($p['seller_phone']) ?></div>
                <?php endif; ?>
                <div style="color:#555;font-size:.9rem;">✉️ <?= e($p['seller_email']) ?></div>
                <div style="color:#888;font-size:.8rem;margin-top:2px;">
                    Listed on <?= date('d M Y', strtotime($p['created_at'])) ?>
                </div>
            </div>
        </div>

        <!-- Disclaimer -->
        <div class="disclaimer">
            ⚠️ <strong>Disclaimer:</strong> This report is generated for reference purposes only.
            Property details, pricing, and availability are subject to change.
            Please verify all information directly with the seller before making any decisions.
            <?= SITE_NAME ?> is not responsible for any discrepancies.
        </div>

    </div><!-- end pdf-body -->

    <!-- Footer -->
    <div class="pdf-footer">
        <strong><?= SITE_NAME ?></strong> — Property Report
        &nbsp;|&nbsp; Generated on <?= date('d M Y') ?>
        &nbsp;|&nbsp; Property ID: #<?= $p['id'] ?>
        &nbsp;|&nbsp; <?= SITE_URL ?>
    </div>

</div><!-- end pdf-page -->

<!-- Auto open print dialog -->
<script>
    // Small delay then show print dialog automatically
    window.onload = function() {
        // Uncomment below line if you want print to open automatically:
        // setTimeout(function(){ window.print(); }, 500);
    };
</script>

</body>
</html>
