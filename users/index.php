<?php
require_once __DIR__ . '/../auth/layout.php';
require_once __DIR__ . '/../classes/User.php';

requireAdmin();

$userModel = new User();
$error = '';
$errors = [
    'name' => '',
    'email' => '',
    'role' => '',
    'password' => '',
];

$formData = [
    'id' => 0,
    'name' => '',
    'email' => '',
    'role' => 'user',
    'password' => '',
];

$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request token. Please refresh and try again.';
    } elseif ($action === 'reset_password') {
        $resetUserId = (int) ($_POST['reset_user_id'] ?? 0);
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        if ($resetUserId <= 0) {
            $error = 'Invalid user selection.';
        } elseif ($resetUserId === (int) ($_SESSION['id'] ?? 0)) {
            $error = 'You cannot reset your own password here. Please use your Profile page.';
        } elseif ($newPassword === '') {
            $error = 'New password is required.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($confirmPassword === '') {
            $error = 'Please confirm the new password.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Password confirmation does not match.';
        } else {
            $updated = $userModel->updatePassword($resetUserId, password_hash($newPassword, PASSWORD_DEFAULT));

            if ($updated) {
                flash_set('success', 'Password reset successfully. Please tell the user to login with the new password and change it from Profile.');
                header('Location: index.php');
                exit;
            }

            $error = 'Unable to reset the password.';
        }
    } else {
        $formData['id'] = (int) ($_POST['id'] ?? 0);
        $formData['name'] = trim($_POST['name'] ?? '');
        $formData['email'] = trim($_POST['email'] ?? '');
        $formData['role'] = trim($_POST['role'] ?? 'user');
        $formData['password'] = trim($_POST['password'] ?? '');

        if ($formData['name'] === '') {
            $errors['name'] = 'Name is required.';
        }

        if ($formData['email'] === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (!in_array($formData['role'], ['admin', 'user'], true)) {
            $errors['role'] = 'Invalid role selected.';
        }

        if ($formData['id'] === 0 && $formData['password'] === '') {
            $errors['password'] = 'Password is required for new user.';
        }

        $hasErrors = implode('', $errors) !== '';

        if (!$hasErrors) {
            try {
                if ($formData['id'] > 0) {
                    $userModel->update($formData['id'], [
                        'name' => $formData['name'],
                        'email' => $formData['email'],
                        'role' => $formData['role'],
                        'password' => $formData['password'],
                    ]);

                    flash_set('success', 'User updated successfully.');
                } else {
                    $userModel->create([
                        'name' => $formData['name'],
                        'email' => $formData['email'],
                        'role' => $formData['role'],
                        'password' => $formData['password'],
                    ]);

                    flash_set('success', 'User created successfully.');
                }

                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                $error = 'Failed to save user. Email may already exist.';
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    $token = $_GET['token'] ?? null;

    if (!csrf_validate($token)) {
        flash_set('danger', 'Invalid request token. Delete action cancelled.');
        header('Location: index.php');
        exit;
    }

    if ($deleteId === (int) ($_SESSION['id'] ?? 0)) {
        flash_set('danger', 'You cannot delete your own account.');
        header('Location: index.php');
        exit;
    }

    if ($deleteId > 0) {
        $userModel->delete($deleteId);
        flash_set('success', 'User deleted successfully.');
        header('Location: index.php');
        exit;
    }
}

$editData = null;
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $editData = $userModel->getById((int) $_GET['id']);

    if ($editData) {
        $formData['id'] = (int) $editData['id'];
        $formData['name'] = $editData['name'];
        $formData['email'] = $editData['email'];
        $formData['role'] = $editData['role'];
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 5;
$totalRows = $userModel->countFiltered($search);
$totalPages = max(1, (int) ceil($totalRows / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$rows = $userModel->getAll($search, $page, $limit);

layoutHeader('Users Management', 'users');
?>
<div class="row g-4">
    <div class="col-12">
        <?php if ($flash): ?>
            <?php $alertClass = $flash['type'] === 'danger' ? 'alert-danger' : 'alert-success'; ?>
            <div class="alert <?php echo $alertClass; ?> py-2 mb-0"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 mb-0"><?php echo e($error); ?></div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><?php echo $editData ? 'Edit User' : 'Add User'; ?></h5>
            </div>
            <div class="card-body p-4">

                <form method="post">
                    <input type="hidden" name="id" value="<?php echo (int) $formData['id']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control <?php echo $errors['name'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['name']); ?>" required>
                        <?php if ($errors['name']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['name']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control <?php echo $errors['email'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['email']); ?>" required>
                        <?php if ($errors['email']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['email']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select <?php echo $errors['role'] ? 'is-invalid' : ''; ?>" required>
                            <option value="user" <?php echo ($formData['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo ($formData['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <?php if ($errors['role']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['role']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo $formData['id'] > 0 ? 'Password (leave blank to keep current)' : 'Password'; ?></label>
                        <input type="password" name="password" class="form-control <?php echo $errors['password'] ? 'is-invalid' : ''; ?>" <?php echo $formData['id'] > 0 ? '' : 'required'; ?>>
                        <?php if ($errors['password']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['password']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Users List</h5>
                <form class="d-flex" method="get">
                    <input type="text" name="q" class="form-control me-2" placeholder="Search name/email..." value="<?php echo e($search); ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
                </form>
            </div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <small class="text-muted">Latest users first</small>
                </div>

                <div class="table-responsive users-table-responsive">
                    <table class="table table-striped align-middle users-table">
                        <thead>
                            <tr>
                                <th class="text-center w-auto text-nowrap">No.</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th class="text-nowrap">Role</th>
                                <th class="text-nowrap">Created</th>
                                <th class="text-center w-auto text-nowrap">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$rows): ?>
                                <tr><td colspan="6" class="text-center text-muted">No data found.</td></tr>
                            <?php endif; ?>
                            <?php $i = 1; ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td class="text-center text-nowrap"><?php echo $i; ?></td>
                                    <td class="users-name"><span class="d-inline-block text-truncate"><?php echo e($row['name']); ?></span></td>
                                    <td class="users-email"><span class="d-inline-block text-truncate"><?php echo e($row['email']); ?></span></td>
                                    <td class="text-nowrap"><span class="badge bg-secondary"><?php echo e($row['role']); ?></span></td>
                                    <td class="text-nowrap">
                                        <?php echo e(date('Y-m-d', strtotime((string) $row['created_at']))); ?>
                                    </td>
                                    <td class="text-center text-nowrap users-actions">
                                        <div class="d-flex justify-content-center gap-2 flex-nowrap">
                                            <a href="index.php?action=edit&id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <?php if ((int) $row['id'] !== (int) ($_SESSION['id'] ?? 0)): ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#resetPasswordModal<?php echo (int) $row['id']; ?>">
                                                    Reset Password
                                                </button>
                                            <?php endif; ?>
                                            <a href="index.php?delete=<?php echo (int) $row['id']; ?>&token=<?php echo urlencode(csrf_token()); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php if ((int) $row['id'] !== (int) ($_SESSION['id'] ?? 0)): ?>
                                    <div class="modal fade" id="resetPasswordModal<?php echo (int) $row['id']; ?>" tabindex="-1" aria-labelledby="resetPasswordLabel<?php echo (int) $row['id']; ?>" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="resetPasswordLabel<?php echo (int) $row['id']; ?>">Reset Password</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form method="post">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                        <input type="hidden" name="action" value="reset_password">
                                                        <input type="hidden" name="reset_user_id" value="<?php echo (int) $row['id']; ?>">

                                                        <div class="mb-3">
                                                            <label class="form-label">New Password</label>
                                                            <input type="password" name="new_password" class="form-control" required minlength="6">
                                                        </div>
                                                        <div class="mb-0">
                                                            <label class="form-label">Confirm Password</label>
                                                            <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Reset Password</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php $i++; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <nav>
                    <ul class="pagination mb-0">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
<?php layoutFooter(); ?>
