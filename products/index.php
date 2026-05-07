<?php
require_once __DIR__ . '/../auth/layout.php';
require_once __DIR__ . '/../classes/Product.php';

requireLogin();

$productModel = new Product();
$canManage = isAdmin();
$error = '';
$errors = [
    'name' => '',
    'sku' => '',
    'price' => '',
    'stock' => '',
];

$formData = [
    'id' => 0,
    'name' => '',
    'sku' => '',
    'price' => '0',
    'stock' => '0',
];

$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        $error = 'Only admin can change data.';
    } elseif (!csrf_validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request token. Please refresh and try again.';
    } else {
        $formData['id'] = (int) ($_POST['id'] ?? 0);
        $formData['name'] = trim($_POST['name'] ?? '');
        $formData['sku'] = trim($_POST['sku'] ?? '');
        $formData['price'] = trim((string) ($_POST['price'] ?? '0'));
        $formData['stock'] = trim((string) ($_POST['stock'] ?? '0'));

        if ($formData['name'] === '') {
            $errors['name'] = 'Product name is required.';
        }

        if ($formData['sku'] === '') {
            $errors['sku'] = 'SKU is required.';
        }

        if (!is_numeric($formData['price']) || (float) $formData['price'] < 0) {
            $errors['price'] = 'Price must be a number greater than or equal to 0.';
        }

        if (!ctype_digit(ltrim($formData['stock'], '-')) || (int) $formData['stock'] < 0) {
            $errors['stock'] = 'Stock must be a whole number greater than or equal to 0.';
        }

        $hasErrors = implode('', $errors) !== '';

        if (!$hasErrors) {
            try {
                if ($formData['id'] > 0) {
                    $productModel->update($formData['id'], [
                        'name' => $formData['name'],
                        'sku' => $formData['sku'],
                        'price' => (float) $formData['price'],
                        'stock' => (int) $formData['stock'],
                    ]);

                    flash_set('success', 'Product updated successfully.');
                } else {
                    $productModel->create([
                        'name' => $formData['name'],
                        'sku' => $formData['sku'],
                        'price' => (float) $formData['price'],
                        'stock' => (int) $formData['stock'],
                    ]);

                    flash_set('success', 'Product created successfully.');
                }

                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                $error = 'Failed to save product. SKU may already exist.';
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
            $productModel->delete($deleteId);
            flash_set('success', 'Product deleted successfully.');
            header('Location: index.php');
            exit;
        }
    }
}

$editData = null;
if ($canManage && isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $editData = $productModel->getById((int) $_GET['id']);

    if ($editData) {
        $formData['id'] = (int) $editData['id'];
        $formData['name'] = $editData['name'];
        $formData['sku'] = $editData['sku'];
        $formData['price'] = (string) $editData['price'];
        $formData['stock'] = (string) $editData['stock'];
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 5;
$totalRows = $productModel->countFiltered($search);
$totalPages = max(1, (int) ceil($totalRows / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$rows = $productModel->getAll($search, $page, $limit);

layoutHeader('Products Management', 'products');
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
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><?php echo $editData ? 'Edit Product' : 'Add Product'; ?></h5>
            </div>
            <div class="card-body p-4">

                <form method="post">
                    <input type="hidden" name="id" value="<?php echo (int) $formData['id']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                    <div class="mb-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control <?php echo $errors['name'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['name']); ?>" required>
                        <?php if ($errors['name']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['name']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">SKU</label>
                        <input type="text" name="sku" class="form-control <?php echo $errors['sku'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['sku']); ?>" required>
                        <?php if ($errors['sku']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['sku']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control <?php echo $errors['price'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['price']); ?>">
                        <?php if ($errors['price']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['price']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stock</label>
                        <input type="number" min="0" name="stock" class="form-control <?php echo $errors['stock'] ? 'is-invalid' : ''; ?>" value="<?php echo e($formData['stock']); ?>">
                        <?php if ($errors['stock']): ?>
                            <div class="invalid-feedback"><?php echo e($errors['stock']); ?></div>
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
    <?php endif; ?>

    <div class="<?php echo $canManage ? 'col-md-8' : 'col-12'; ?>">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if (!$canManage): ?>
                    <div class="alert alert-info">You have read-only access. Ask admin for edit permission.</div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Products List</h5>
                    <form class="d-flex" method="get">
                        <input type="text" name="q" class="form-control me-2" placeholder="Search name/SKU..." value="<?php echo e($search); ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm">Search</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th class="text-center w-auto">No.</th>
                                <th>Name</th>
                                <th>SKU</th>
                                <th>Price</th>
                                <th>Stock</th>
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
                                    <td><?php echo e($row['name']); ?></td>
                                    <td><?php echo e($row['sku']); ?></td>
                                    <td>$<?php echo number_format((float) $row['price'], 2); ?></td>
                                    <td><?php echo (int) $row['stock']; ?></td>
                                    <td><?php echo e($row['created_at']); ?></td>
                                    <?php if ($canManage): ?>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-2 flex-nowrap">
                                                <a href="index.php?action=edit&id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                                <a href="index.php?delete=<?php echo (int) $row['id']; ?>&token=<?php echo urlencode(csrf_token()); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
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
