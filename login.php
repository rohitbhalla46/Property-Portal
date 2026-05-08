<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';


if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
     
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

          
            if ($user['role'] === 'admin') {
                redirect(SITE_URL . '/admin/index.php', 'Welcome back, Admin!');
            } elseif ($user['role'] === 'seller') {
                redirect(SITE_URL . '/seller-dashboard.php', 'Welcome back, ' . $user['name'] . '!');
            } else {
                redirect(SITE_URL . '/index.php', 'Welcome back, ' . $user['name'] . '!');
            }
        } else {
            $error = 'Wrong email or password. Please try again.';
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">

            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <!-- Title -->
                    <h3 class="text-center mb-1 fw-bold">
                        <i class="fa fa-house-chimney text-success me-2"></i>Login
                    </h3>
                    <p class="text-center text-muted mb-4">Welcome back to <?= SITE_NAME ?></p>

                  
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                  
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control"
                                   placeholder="you@example.com"
                                   value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control"
                                   placeholder="Your password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fa fa-right-to-bracket me-2"></i>Login
                        </button>
                    </form>

                    <hr>
                    <p class="text-center text-muted mb-0">
                        Don't have an account?
                        <a href="<?= SITE_URL ?>/register.php" class="text-success">Register here</a>
                    </p>

                 
                    <div class="alert alert-info mt-3 small mb-0">
                        <strong>Demo accounts:</strong><br>
                        Admin: admin@ghardhundo.com / admin123
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
