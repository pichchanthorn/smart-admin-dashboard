<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../classes/User.php';

$userModel = new User();

$token = trim($_GET['token'] ?? '');
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$error = '';
$info = '';

$userRecord = null;
if ($tokenHash !== '') {
    $userRecord = $userModel->getByResetTokenHash($tokenHash);
    $expiresAt = $userRecord['password_reset_expires_at'] ?? null;

    if (!$userRecord || !$expiresAt || strtotime((string) $expiresAt) < time()) {
        $userRecord = null;
        $error = 'This reset link is invalid or has expired.';
    }
} else {
    $error = 'Reset token is missing.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = trim($_POST['token'] ?? '');
    $tokenHash = $token !== '' ? hash('sha256', $token) : '';
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($tokenHash === '') {
        $error = 'Reset token is missing.';
    } else {
        $userRecord = $userModel->getByResetTokenHash($tokenHash);
        $expiresAt = $userRecord['password_reset_expires_at'] ?? null;

        if (!$userRecord || !$expiresAt || strtotime((string) $expiresAt) < time()) {
            $userRecord = null;
            $error = 'This reset link is invalid or has expired.';
        } elseif ($newPassword === '') {
            $error = 'New password is required.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($confirmPassword === '') {
            $error = 'Please confirm your new password.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Password confirmation does not match.';
        } else {
            $updated = $userModel->updatePassword((int) $userRecord['id'], password_hash($newPassword, PASSWORD_DEFAULT));
            if ($updated) {
                $userModel->clearPasswordResetToken((int) $userRecord['id']);
                flash_set('success', 'Password reset successfully. Please login again.');
                header('Location: login.php');
                exit;
            }

            $error = 'Unable to reset the password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Smart Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="card shadow-sm" style="max-width: 420px; width: 100%;">
            <div class="card-body p-4">
                <h3 class="mb-3">Reset Password</h3>
                <p class="text-muted mb-4">Set a new password for your account.</p>

                <?php if ($info !== ''): ?>
                    <div class="alert alert-success py-2"><?php echo e($info); ?></div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($userRecord): ?>
                    <form method="post">
                        <input type="hidden" name="token" value="<?php echo e($token); ?>">
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Reset Password</button>
                    </form>
                <?php endif; ?>

                <div class="mt-3 text-center">
                    <a href="login.php" class="small text-muted">Back to login</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
