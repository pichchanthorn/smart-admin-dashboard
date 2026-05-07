<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../classes/User.php';

$error = '';
$info = '';
$email = '';
$devResetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $error = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + (60 * 60));

        $userModel = new User();
        $userModel->setPasswordResetToken($email, $tokenHash, $expiresAt);

        $info = 'If an account exists for that email, a reset link has been sent.';

        // LOCAL DEVELOPMENT ONLY
        // DO NOT ENABLE IN PRODUCTION
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        if ($host === 'localhost' || $host === '127.0.0.1') {
            $devResetLink = 'http://' . $host . '/smart_dashboard/auth/reset_password.php?token=' . $token;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Smart Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="card shadow-sm" style="max-width: 420px; width: 100%;">
            <div class="card-body p-4">
                <h3 class="mb-3">Forgot Password</h3>
                <p class="text-muted mb-4">Enter your email to receive a reset link.</p>

                <?php if ($info !== ''): ?>
                    <div class="alert alert-success py-2"><?php echo e($info); ?></div>
                <?php endif; ?>

                <?php if ($devResetLink !== ''): ?>
                    <div class="border rounded-3 p-3 mb-3" style="background-color: #f3f4f6;">
                        <div class="fw-semibold small text-uppercase text-muted mb-1">Development Reset Link</div>
                        <a href="<?php echo e($devResetLink); ?>" class="small" target="_blank" rel="noopener"><?php echo e($devResetLink); ?></a>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo e($email); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
                </form>

                <div class="mt-3 text-center">
                    <a href="login.php" class="small text-muted">Back to login</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
