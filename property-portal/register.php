<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $phone    = trim($_POST['phone']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');
    $role     = in_array($_POST['role'] ?? '', ['buyer','seller']) ? $_POST['role'] : 'buyer';

   
    if (!$name || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
       
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'This email is already registered. Please login instead.';
        } else {
            
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role)
                                    VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssss', $name, $email, $hash, $phone, $role);
            $stmt->execute();

            
            $newId = $conn->insert_id;
            $_SESSION['user_id']   = $newId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = $role;

            $msg = $role === 'seller'
                 ? 'Account created! You can now post properties.'
                 : 'Account created! Start browsing properties.';
            redirect(SITE_URL . '/index.php', $msg);
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <h3 class="text-center mb-1 fw-bold">
                        <i class="fa fa-user-plus text-success me-2"></i>Create Account
                    </h3>
                    <p class="text-center text-muted mb-4">Join <?= SITE_NAME ?> today</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">I want to</label>
                            <div class="d-flex gap-3">
                                <div class="form-check flex-fill border rounded-3 p-3">
                                    <input class="form-check-input" type="radio" name="role"
                                           value="buyer" id="roleBuyer"
                                           <?= (($_POST['role'] ?? 'buyer') === 'buyer') ? 'checked' : '' ?>>
                                    <label class="form-check-label w-100" for="roleBuyer">
                                        <i class="fa fa-magnifying-glass text-success me-2"></i>
                                        <strong>Buy / Rent</strong><br>
                                        <small class="text-muted">Search and enquire about properties</small>
                                    </label>
                                </div>
                                <div class="form-check flex-fill border rounded-3 p-3">
                                    <input class="form-check-input" type="radio" name="role"
                                           value="seller" id="roleSeller"
                                           <?= (($_POST['role'] ?? '') === 'seller') ? 'checked' : '' ?>>
                                    <label class="form-check-label w-100" for="roleSeller">
                                        <i class="fa fa-house-circle-plus text-success me-2"></i>
                                        <strong>Sell / Rent Out</strong><br>
                                        <small class="text-muted">Post and manage your listings</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control"
                                   placeholder="Rohit Bhalla"
                                   value="<?= e($_POST['name'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control"
                                   placeholder="you@example.com"
                                   value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control"
                                   placeholder="+91 98765 43210"
                                   value="<?= e($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control"
                                       placeholder="Min 6 characters" required>
                            </div>
                            <div class="col">
                                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm" class="form-control"
                                       placeholder="Repeat password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="fa fa-check me-2"></i>Create My Account
                        </button>
                    </form>

                    <hr>
                    <p class="text-center text-muted mb-0">
                        Already have an account?
                        <a href="<?= SITE_URL ?>/login.php" class="text-success">Login here</a>
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
