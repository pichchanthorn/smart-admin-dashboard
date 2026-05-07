<?php
require_once __DIR__ . '/../auth/layout.php';
require_once __DIR__ . '/../classes/User.php';

requireLogin();

$userModel = new User();
$currentUser = currentUser();
$currentUserId = (int) ($currentUser['id'] ?? 0);

if ($currentUserId <= 0) {
    header('Location: ../auth/login.php');
    exit;
}

$error = '';
$passwordError = '';
$info = '';
$profileErrors = [
    'name' => '',
    'email' => '',
    'avatar' => '',
];

$passwordErrors = [
    'current_password' => '',
    'new_password' => '',
    'confirm_password' => '',
];

$formData = [
    'name' => '',
    'email' => '',
];

$passwordData = [
    'current_password' => '',
    'new_password' => '',
    'confirm_password' => '',
];

$flash = flash_get();
$userData = $userModel->getById($currentUserId);
$supportsAvatar = $userModel->supportsAvatar();
$supportsUpdatedAt = $userModel->supportsUpdatedAt();
$avatarPath = '';
$avatarUrl = '';
$lastUpdatedText = 'Not available';

if ($supportsAvatar) {
    $avatarPath = trim((string) ($userData['avatar'] ?? ''));
} else {
    $info = 'Avatar storage is not enabled. Run: ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL;';
}

if ($avatarPath !== '') {
    $startsWithSlash = substr($avatarPath, 0, 1) === '/';
    $startsWithDotDot = substr($avatarPath, 0, 3) === '../';
    if ($startsWithSlash || $startsWithDotDot) {
        $avatarUrl = $avatarPath;
    } else {
        $avatarUrl = '../' . $avatarPath;
    }
}

if ($supportsUpdatedAt && !empty($userData['updated_at'])) {
    $timestamp = strtotime((string) $userData['updated_at']);
    if ($timestamp !== false) {
        $lastUpdatedText = date('M d, Y h:i A', $timestamp);
    }
}

if (!$userData) {
    $error = 'Unable to load your profile.';
} else {
    $formData['name'] = $userData['name'];
    $formData['email'] = $userData['email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userData) {
    $action = $_POST['action'] ?? 'profile';

    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        if ($action === 'password') {
            $passwordError = 'Invalid request token. Please refresh and try again.';
        } else {
            $error = 'Invalid request token. Please refresh and try again.';
        }
    } elseif ($action === 'profile') {
        $formData['name'] = trim($_POST['name'] ?? '');
        $formData['email'] = trim($_POST['email'] ?? '');

        $newAvatarPath = null;

        if ($formData['name'] === '') {
            $profileErrors['name'] = 'Name is required.';
        }

        if ($formData['email'] === '') {
            $profileErrors['email'] = 'Email is required.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $profileErrors['email'] = 'Please enter a valid email address.';
        }

        if (!empty($_FILES['avatar']['name'])) {
            if (!$supportsAvatar) {
                $info = 'Avatar storage is not enabled. Run: ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL;';
            } else {
                if (!isset($_FILES['avatar']['error']) || is_array($_FILES['avatar']['error'])) {
                    $profileErrors['avatar'] = 'Invalid avatar upload request.';
                } elseif ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                    $profileErrors['avatar'] = 'Avatar upload failed. Please try again.';
                } else {
                    $tmpPath = $_FILES['avatar']['tmp_name'];
                    $fileSize = (int) ($_FILES['avatar']['size'] ?? 0);
                    $allowedMime = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];

                    if ($fileSize > 5 * 1024 * 1024) {
                        $profileErrors['avatar'] = 'Avatar must be 5MB or smaller.';
                    } else {
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($tmpPath);

                        if (!isset($allowedMime[$mime])) {
                            $profileErrors['avatar'] = 'Only JPG, JPEG, PNG, or WEBP files are allowed.';
                        } else {
                            $uploadDir = __DIR__ . '/../assets/uploads/avatars';
                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0755, true);
                            }

                            $extension = $allowedMime[$mime];
                            $fileName = 'user_' . $currentUserId . '_' . time() . '.' . $extension;
                            $targetPath = $uploadDir . '/' . $fileName;

                            if (!move_uploaded_file($tmpPath, $targetPath)) {
                                $profileErrors['avatar'] = 'Unable to save uploaded avatar.';
                            } else {
                                $newAvatarPath = 'assets/uploads/avatars/' . $fileName;
                            }
                        }
                    }
                }
            }
        }

        $hasProfileErrors = implode('', $profileErrors) !== '';

        if (!$hasProfileErrors) {
            try {
                $saved = $userModel->updateProfile(
                    $currentUserId,
                    $formData['name'],
                    $formData['email'],
                    '',
                    $newAvatarPath
                );

                if ($saved) {
                    $_SESSION['name'] = $formData['name'];
                    $_SESSION['email'] = $formData['email'];

                    flash_set('success', 'Profile updated successfully.');
                    header('Location: index.php');
                    exit;
                }

                $error = 'Unable to update your profile.';
            } catch (PDOException $exception) {
                $error = 'Failed to update profile. Email may already exist.';
            }
        }
    } elseif ($action === 'password') {
        $passwordData['current_password'] = trim($_POST['current_password'] ?? '');
        $passwordData['new_password'] = trim($_POST['new_password'] ?? '');
        $passwordData['confirm_password'] = trim($_POST['confirm_password'] ?? '');

        if ($passwordData['current_password'] === '') {
            $passwordErrors['current_password'] = 'Current password is required.';
        }

        if ($passwordData['new_password'] === '') {
            $passwordErrors['new_password'] = 'New password is required.';
        } elseif (strlen($passwordData['new_password']) < 6) {
            $passwordErrors['new_password'] = 'New password must be at least 6 characters.';
        }

        if ($passwordData['confirm_password'] === '') {
            $passwordErrors['confirm_password'] = 'Please confirm your new password.';
        } elseif ($passwordData['new_password'] !== $passwordData['confirm_password']) {
            $passwordErrors['confirm_password'] = 'Password confirmation does not match.';
        }

        $hasPasswordErrors = implode('', $passwordErrors) !== '';

        if (!$hasPasswordErrors) {
            $currentHash = $userModel->getPasswordHashById($currentUserId);

            if ($currentHash === null || !password_verify($passwordData['current_password'], $currentHash)) {
                $passwordError = 'Current password is incorrect.';
            } else {
                $saved = $userModel->updatePassword(
                    $currentUserId,
                    password_hash($passwordData['new_password'], PASSWORD_DEFAULT)
                );

                if ($saved) {
                    session_unset();
                    session_destroy();
                    session_start();
                    flash_set('success', 'Password changed successfully. Please login again.');
                    header('Location: ../auth/login.php');
                    exit;
                }

                $passwordError = 'Unable to update your password.';
            }
        }
    }
}

layoutHeader('My Profile', 'profile');
?>
<style>
    .profile-shell {
        background: linear-gradient(145deg, #ffffff 0%, #f7f9fc 100%);
        border-radius: 1rem;
        border: 1px solid #eef1f4;
    }

    .profile-avatar {
        width: 92px;
        height: 92px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #e9ecef;
    }

    .avatar-fallback {
        width: 92px;
        height: 92px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: #e9f2ff;
        color: #0d6efd;
        font-size: 2rem;
        border: 3px solid #d8e8ff;
    }

    .input-icon-wrap {
        position: relative;
    }

    .input-icon-wrap .form-control {
        padding-left: 2.5rem;
        border-radius: 0.75rem;
    }

    .input-icon {
        position: absolute;
        left: 0.85rem;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
    }

    .password-toggle {
        position: absolute;
        right: 0.65rem;
        top: 50%;
        transform: translateY(-50%);
        border: 0;
        background: transparent;
        color: #6c757d;
    }

    .strength-pill {
        font-size: 0.75rem;
        padding: 0.2rem 0.5rem;
        border-radius: 999px;
        background-color: #e9ecef;
        color: #495057;
    }
</style>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="../dashboard/index.php">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">Profile</li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card profile-shell border-0 shadow-sm h-100">
            <div class="card-body p-4 text-center">
                <?php
                $nameParts = preg_split('/\s+/', trim((string) $formData['name']));
                $initials = '';
                if (!empty($nameParts)) {
                    $initials .= strtoupper(substr($nameParts[0], 0, 1));
                    if (isset($nameParts[1])) {
                        $initials .= strtoupper(substr($nameParts[1], 0, 1));
                    }
                }
                if ($initials === '') {
                    $initials = 'U';
                }
                ?>

                <?php if ($supportsAvatar && $avatarUrl !== ''): ?>
                    <img src="<?php echo e($avatarUrl); ?>" alt="Profile Avatar" class="profile-avatar mb-3">
                <?php else: ?>
                    <span class="avatar-fallback mb-3"><?php echo e($initials); ?></span>
                <?php endif; ?>

                <h5 class="mb-1"><?php echo e($formData['name']); ?></h5>
                <p class="text-muted small mb-2"><?php echo e($formData['email']); ?></p>

                <?php $role = strtolower((string) ($userData['role'] ?? 'user')); ?>
                <span class="badge <?php echo $role === 'admin' ? 'text-bg-primary' : 'text-bg-secondary'; ?> rounded-pill px-3 py-2 mb-3">
                    <?php echo $role === 'admin' ? 'Admin' : 'User'; ?>
                </span>

                <p class="text-muted small mb-0">Last updated: <?php echo e($lastUpdatedText); ?></p>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <?php if ($flash): ?>
            <?php $alertClass = $flash['type'] === 'danger' ? 'alert-danger' : 'alert-success'; ?>
            <div class="alert <?php echo $alertClass; ?> py-2"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>

        <div class="card profile-shell border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent py-3 px-4 border-0">
                <h5 class="mb-0">Profile Info</h5>
            </div>
            <div class="card-body p-4 pt-0">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($info !== ''): ?>
                    <div class="alert alert-info py-2"><?php echo e($info); ?></div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" novalidate id="profileForm">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="profile">

                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-person input-icon"></i>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control <?php echo $profileErrors['name'] ? 'is-invalid' : ''; ?>"
                                value="<?php echo e($formData['name']); ?>"
                                required
                            >
                        </div>
                        <?php if ($profileErrors['name']): ?>
                            <div class="invalid-feedback"><?php echo e($profileErrors['name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-envelope input-icon"></i>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control <?php echo $profileErrors['email'] ? 'is-invalid' : ''; ?>"
                                value="<?php echo e($formData['email']); ?>"
                                required
                            >
                        </div>
                        <?php if ($profileErrors['email']): ?>
                            <div class="invalid-feedback"><?php echo e($profileErrors['email']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="avatar" class="form-label">Change Avatar (optional)</label>
                        <input type="file" id="avatar" name="avatar" class="form-control rounded-3 <?php echo $profileErrors['avatar'] ? 'is-invalid' : ''; ?>" accept="image/jpeg,image/png,image/webp">
                        <?php if ($profileErrors['avatar']): ?>
                            <div class="invalid-feedback"><?php echo e($profileErrors['avatar']); ?></div>
                        <?php endif; ?>
                        <div class="form-text">Accepted: JPG, PNG, WEBP (max 5MB).</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm px-3" id="saveProfileBtn">
                            <span class="save-label">Save Changes</span>
                            <span class="save-loading d-none">Saving...</span>
                        </button>
                        <a href="../dashboard/index.php" class="btn btn-outline-secondary btn-sm">Back</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card profile-shell border-0 shadow-sm">
            <div class="card-header bg-transparent py-3 px-4 border-0">
                <h5 class="mb-0">Change Password</h5>
            </div>
            <div class="card-body p-4 pt-0">
                <?php if ($passwordError !== ''): ?>
                    <div class="alert alert-danger py-2"><?php echo e($passwordError); ?></div>
                <?php endif; ?>

                <form method="post" novalidate id="passwordForm">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="action" value="password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-shield-lock input-icon"></i>
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="form-control <?php echo $passwordErrors['current_password'] ? 'is-invalid' : ''; ?>"
                                value="<?php echo e($passwordData['current_password']); ?>"
                            >
                            <button type="button" class="password-toggle" id="toggleCurrentPassword" aria-label="Toggle current password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if ($passwordErrors['current_password']): ?>
                            <div class="invalid-feedback"><?php echo e($passwordErrors['current_password']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-lock input-icon"></i>
                            <input
                                type="password"
                                id="new_password"
                                name="new_password"
                                class="form-control <?php echo $passwordErrors['new_password'] ? 'is-invalid' : ''; ?>"
                                value="<?php echo e($passwordData['new_password']); ?>"
                            >
                            <button type="button" class="password-toggle" id="toggleNewPassword" aria-label="Toggle new password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if ($passwordErrors['new_password']): ?>
                            <div class="invalid-feedback"><?php echo e($passwordErrors['new_password']); ?></div>
                        <?php endif; ?>
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <span class="small text-muted">Strength:</span>
                            <span class="strength-pill" id="passwordStrength">Weak</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-shield-check input-icon"></i>
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control <?php echo $passwordErrors['confirm_password'] ? 'is-invalid' : ''; ?>"
                                value="<?php echo e($passwordData['confirm_password']); ?>"
                            >
                            <button type="button" class="password-toggle" id="toggleConfirmPassword" aria-label="Toggle confirm password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if ($passwordErrors['confirm_password']): ?>
                            <div class="invalid-feedback"><?php echo e($passwordErrors['confirm_password']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm px-3" id="savePasswordBtn">
                            <span class="save-label">Update Password</span>
                            <span class="save-loading d-none">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var profileForm = document.getElementById('profileForm');
        var passwordForm = document.getElementById('passwordForm');
        var saveProfileBtn = document.getElementById('saveProfileBtn');
        var savePasswordBtn = document.getElementById('savePasswordBtn');
        var profileLabel = saveProfileBtn ? saveProfileBtn.querySelector('.save-label') : null;
        var profileLoading = saveProfileBtn ? saveProfileBtn.querySelector('.save-loading') : null;
        var passwordLabel = savePasswordBtn ? savePasswordBtn.querySelector('.save-label') : null;
        var passwordLoading = savePasswordBtn ? savePasswordBtn.querySelector('.save-loading') : null;
        var newPasswordInput = document.getElementById('new_password');
        var strengthBadge = document.getElementById('passwordStrength');

        function toggleVisibility(input, buttonId) {
            var button = document.getElementById(buttonId);
            if (!button || !input) {
                return;
            }

            button.addEventListener('click', function () {
                var icon = button.querySelector('i');
                var isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                if (icon) {
                    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });
        }

        function scorePassword(value) {
            var score = 0;
            if (value.length >= 6) score++;
            if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;
            return score;
        }

        function updateStrength() {
            if (!newPasswordInput || !strengthBadge) {
                return;
            }

            var value = newPasswordInput.value;
            var score = scorePassword(value);
            var label = 'Weak';
            var bg = '#f1f3f5';
            var color = '#495057';

            if (value.length === 0) {
                label = 'Weak';
            } else if (score >= 4) {
                label = 'Strong';
                bg = '#d1e7dd';
                color = '#0f5132';
            } else if (score >= 2) {
                label = 'Medium';
                bg = '#fff3cd';
                color = '#664d03';
            } else {
                label = 'Weak';
                bg = '#f8d7da';
                color = '#842029';
            }

            strengthBadge.textContent = label;
            strengthBadge.style.backgroundColor = bg;
            strengthBadge.style.color = color;
        }

        if (profileForm && saveProfileBtn) {
            profileForm.addEventListener('submit', function () {
                saveProfileBtn.disabled = true;
                if (profileLabel) {
                    profileLabel.classList.add('d-none');
                }
                if (profileLoading) {
                    profileLoading.classList.remove('d-none');
                }
            });
        }

        if (passwordForm && savePasswordBtn) {
            passwordForm.addEventListener('submit', function () {
                savePasswordBtn.disabled = true;
                if (passwordLabel) {
                    passwordLabel.classList.add('d-none');
                }
                if (passwordLoading) {
                    passwordLoading.classList.remove('d-none');
                }
            });
        }

        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', updateStrength);
            updateStrength();
        }

        toggleVisibility(document.getElementById('current_password'), 'toggleCurrentPassword');
        toggleVisibility(newPasswordInput, 'toggleNewPassword');
        toggleVisibility(document.getElementById('confirm_password'), 'toggleConfirmPassword');
    })();
</script>
<?php layoutFooter(); ?>
