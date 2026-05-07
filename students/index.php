<?php
require_once __DIR__ . '/../auth/layout.php';
require_once __DIR__ . '/../classes/Student.php';

requireLogin();

$studentModel = new Student();
$canManage = isAdmin();
$error = '';
$errors = [
    'student_code' => '',
    'name' => '',
    'email' => '',
];

$formData = [
    'id' => 0,
    'student_code' => '',
    'name' => '',
    'email' => '',
    'phone' => '',
];

$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        $error = 'Only admin can change data.';
    } elseif (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request token. Please refresh and try again.';
    } else {
        $formData['id'] = (int) ($_POST['id'] ?? 0);
        $formData['student_code'] = trim($_POST['student_code'] ?? '');
        $formData['name'] = trim($_POST['name'] ?? '');
        $formData['email'] = trim($_POST['email'] ?? '');
        $formData['phone'] = trim($_POST['phone'] ?? '');

        if ($formData['student_code'] === '') {
            $errors['student_code'] = 'Student code is required.';
        }

        if ($formData['name'] === '') {
            $errors['name'] = 'Name is required.';
        }

        if ($formData['email'] === '') {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        $hasErrors = implode('', $errors) !== '';

        if (!$hasErrors) {
            try {
                if ($formData['id'] > 0) {
                    $studentModel->update($formData['id'], [
                        'student_code' => $formData['student_code'],
                        'name' => $formData['name'],
                        'email' => $formData['email'],
                        'phone' => $formData['phone'],
                    ]);

                    flash_set('success', 'Student updated successfully.');
                } else {
                    $studentModel->create([
                        'student_code' => $formData['student_code'],
                        'name' => $formData['name'],
                        'email' => $formData['email'],
                        'phone' => $formData['phone'],
                    ]);

                    flash_set('success', 'Student created successfully.');
                }

                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                $error = 'Failed to save student. Code or email may already exist.';
            }
        }
    }
}

if (isset($_GET['delete'])) {
    if (!$canManage) {
        $error = 'Only admin can delete data.';
    } elseif (!csrf_validate($_GET['token'] ?? null)) {
        flash_set('danger', 'Invalid request token. Delete action cancelled.');
        header('Location: index.php');
        exit;
    } else {
        $deleteId = (int) $_GET['delete'];
        if ($deleteId > 0) {
            $studentModel->delete($deleteId);
            flash_set('success', 'Student deleted successfully.');
            header('Location: index.php');
            exit;
        }
    }
}

$editData = null;
if ($canManage && isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $editData = $studentModel->getById((int) $_GET['id']);

    if ($editData) {
        $formData['id'] = (int) $editData['id'];
        $formData['student_code'] = $editData['student_code'];
        $formData['name'] = $editData['name'];
        $formData['email'] = $editData['email'];
        $formData['phone'] = $editData['phone'] ?? '';
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 5;
$totalRows = $studentModel->countFiltered($search);
$totalPages = max(1, (int) ceil($totalRows / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$rows = $studentModel->getAll($search, $page, $limit);

layoutHeader('Students Management', 'students');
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

    <?php if ($canManage): ?>
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><?php echo $editData ? 'Edit Student' : 'Add Student'; ?></h5>
            </div>
            <div class="card-body p-4">

                <form method="post">
                    <input type="hidden" name="id" value="<?php echo (int) $formData['id']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                    <div class="mb-3">
                        <label class="form-label">Student Code</label>
                        <input type="text" name="student_code" class="form-control <?php echo $errors['student_code'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['student_code']); ?>" required>
                        <?php if ($errors['student_code']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['student_code']); ?></div>
                        <?php endif; ?>
                    </div>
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
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo e($formData['phone']); ?>">
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?php echo $canManage ? 'col-12 col-lg-8' : 'col-12'; ?>">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if (!$canManage): ?>
                    <div class="alert alert-info">You have read-only access. Ask admin for edit permission.</div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Students List</h5>
                    <form class="d-flex" method="get">
                        <input type="text" name="q" class="form-control me-2" placeholder="Search name/email..." value="<?php echo e($search); ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
                    </form>
                </div>

                <div class="table-responsive students-table-responsive">
                    <table class="table table-striped align-middle students-table">
                        <thead>
                            <tr>
                                <th class="text-center w-auto">No.</th>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Created</th>
                                <?php if ($canManage): ?>
                                    <th class="text-center w-auto text-nowrap">Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $colspan = $canManage ? 7 : 6; ?>
                            <?php if (!$rows): ?>
                                <tr><td colspan="<?php echo $colspan; ?>" class="text-center text-muted">No data found.</td></tr>
                            <?php endif; ?>
                            <?php $i = 1; ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td class="text-center"><?php echo $i; ?></td>
                                    <td><?php echo e($row['student_code']); ?></td>
                                    <td class="students-name"><?php echo e($row['name']); ?></td>
                                    <td class="students-email"><?php echo e($row['email']); ?></td>
                                    <td><?php echo e($row['phone'] ?? '-'); ?></td>
                                    <td><?php echo e($row['created_at']); ?></td>
                                    <?php if ($canManage): ?>
                                        <td class="text-center students-actions">
                                            <div class="d-flex justify-content-center gap-2 flex-nowrap">
                                                <a href="index.php?action=edit&id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                                <a href="index.php?delete=<?php echo (int) $row['id']; ?>&token=<?php echo urlencode(csrf_token()); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this student?')">Delete</a>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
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
