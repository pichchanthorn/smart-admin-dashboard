<?php
require_once __DIR__ . '/../auth/layout.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Student.php';
require_once __DIR__ . '/../classes/Product.php';

requireLogin();

$userModel = new User();
$studentModel = new Student();
$productModel = new Product();

$userCount = $userModel->countAll();
$studentCount = $studentModel->countAll();
$productCount = $productModel->countAll();

$sessionRole = $_SESSION['user']['role'] ?? ($_SESSION['role'] ?? '');
$isAdmin = ($sessionRole === 'admin');
$dashboardTitle = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';

$recentUsers = $isAdmin ? $userModel->getAll('', 1, 5) : [];
$recentStudents = $studentModel->getAll('', 1, 5);
$recentProducts = $productModel->getAll('', 1, 5);

$recentActivity = [];
foreach ($recentUsers as $row) {
    $recentActivity[] = [
        'type' => 'User',
        'name' => $row['name'],
        'created_at' => $row['created_at'],
    ];
}
foreach ($recentStudents as $row) {
    $recentActivity[] = [
        'type' => 'Student',
        'name' => $row['name'],
        'created_at' => $row['created_at'],
    ];
}
foreach ($recentProducts as $row) {
    $recentActivity[] = [
        'type' => 'Product',
        'name' => $row['name'],
        'created_at' => $row['created_at'],
    ];
}

usort($recentActivity, function (array $a, array $b): int {
    $aTime = strtotime((string) $a['created_at']);
    $bTime = strtotime((string) $b['created_at']);
    return $bTime <=> $aTime;
});

$recentActivity = array_slice($recentActivity, 0, 6);

layoutHeader($dashboardTitle, 'dashboard');
?>

<section class="dashboard-hero p-4 p-md-5 mb-4">
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
        <div>
            <h1 class="h2 fw-bold mb-1"><?php echo e($dashboardTitle); ?></h1>
            <p class="hero-subtext mb-0">Welcome back, <?php echo e($_SESSION['name'] ?? ''); ?>. Here is your latest system overview.</p>
            <span class="text-muted small">Today: <?php echo date('F j, Y'); ?></span>
        </div>
        <span class="badge rounded-pill px-3 py-2 fs-6 <?php echo $isAdmin ? 'text-bg-primary' : 'text-bg-secondary'; ?>">
            <?php echo $isAdmin ? 'Admin' : 'User'; ?> dashboard
        </span>
    </div>
</section>

<section class="mb-4">
    <?php if ($isAdmin): ?>
        <div class="row g-3 g-lg-4">
            <div class="col-md-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Users</p>
                                <div class="stat-value mb-1"><?php echo $userCount; ?></div>
                                <p class="text-muted small mb-0">Total registered users</p>
                            </div>
                            <span class="stat-icon stat-icon--blue">
                                <i class="bi bi-people-fill"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../users/index.php" class="btn btn-sm btn-outline-primary">Manage Users</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Students</p>
                                <div class="stat-value mb-1"><?php echo $studentCount; ?></div>
                                <p class="text-muted small mb-0">Total students</p>
                            </div>
                            <span class="stat-icon stat-icon--green">
                                <i class="bi bi-mortarboard-fill"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../students/index.php" class="btn btn-sm btn-outline-success">Manage Students</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Products</p>
                                <div class="stat-value mb-1"><?php echo $productCount; ?></div>
                                <p class="text-muted small mb-0">Total products</p>
                            </div>
                            <span class="stat-icon stat-icon--amber">
                                <i class="bi bi-box-seam-fill"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../products/index.php" class="btn btn-sm btn-outline-warning">Manage Products</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Current Role</p>
                                <div class="stat-value mb-1">Admin</div>
                                <p class="text-muted small mb-0">Full management access</p>
                            </div>
                            <span class="stat-icon stat-icon--blue">
                                <i class="bi bi-shield-lock-fill"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../profile/index.php" class="btn btn-sm btn-outline-primary">Edit Profile</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 g-lg-4">
            <div class="col-md-6 col-xl-4">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Students</p>
                                <div class="stat-value mb-1"><?php echo $studentCount; ?></div>
                                <p class="text-muted small mb-0">Total students</p>
                            </div>
                            <span class="stat-icon stat-icon--green">
                                <i class="bi bi-mortarboard-fill"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../students/index.php" class="btn btn-sm btn-outline-success">View Students</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Products</p>
                                <div class="stat-value mb-1"><?php echo $productCount; ?></div>
                                <p class="text-muted small mb-0">Available products</p>
                            </div>
                            <span class="stat-icon stat-icon--amber">
                                <i class="bi bi-box-seam-fill"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../products/index.php" class="btn btn-sm btn-outline-warning">View Products</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card stat-card h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <p class="stat-label mb-2">Profile</p>
                                <div class="stat-value mb-1"><?php echo e($_SESSION['name'] ?? ''); ?></div>
                                <p class="text-muted small mb-0"><?php echo e($_SESSION['email'] ?? ''); ?></p>
                            </div>
                            <span class="stat-icon stat-icon--blue">
                                <i class="bi bi-person-circle"></i>
                            </span>
                        </div>
                        <div class="mt-auto pt-3">
                            <a href="../profile/index.php" class="btn btn-sm btn-outline-primary">Edit Profile</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<section class="mb-4">
    <div class="row g-3 g-lg-4">
        <div class="col-12 col-lg-4">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="mb-0">Quick Actions</h5>
                        <i class="bi bi-lightning-charge-fill text-primary"></i>
                    </div>
                    <div class="d-grid gap-2">
                        <?php if ($isAdmin): ?>
                            <a class="btn btn-outline-primary" href="../users/index.php"><i class="bi bi-people me-2"></i>Manage Users</a>
                        <?php endif; ?>
                        <a class="btn btn-outline-success" href="../students/index.php"><i class="bi bi-mortarboard me-2"></i>Manage Students</a>
                        <a class="btn btn-outline-warning" href="../products/index.php"><i class="bi bi-box-seam me-2"></i>Manage Products</a>
                        <a class="btn btn-outline-secondary" href="../profile/index.php"><i class="bi bi-person-gear me-2"></i>Edit Profile</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="mb-0">Recent Activity</h5>
                        <i class="bi bi-activity text-primary"></i>
                    </div>
                    <ul class="list-group list-group-flush activity-list">
                        <?php if (!$recentActivity): ?>
                            <li class="list-group-item bg-transparent text-muted">No recent activity found.</li>
                        <?php endif; ?>
                        <?php foreach ($recentActivity as $item): ?>
                            <li class="list-group-item bg-transparent">
                                <div class="d-flex align-items-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="activity-dot"></span>
                                        <div>
                                            <div class="fw-semibold text-truncate" style="max-width: 240px;"><?php echo e($item['name']); ?></div>
                                            <div class="small text-muted">Type: <?php echo e($item['type']); ?></div>
                                        </div>
                                    </div>
                                    <span class="small text-muted text-nowrap"><?php echo e($item['created_at']); ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($isAdmin): ?>
<section>
    <div class="card note-card">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="d-flex align-items-center gap-2 mb-0">
                    <i class="bi bi-shield-check text-primary"></i>
                    <span>System Status</span>
                </h5>
                <span class="badge bg-success-subtle text-success">All Systems Normal</span>
            </div>
            <ul class="list-group list-group-flush status-list">
                <li class="list-group-item px-0 py-2 bg-transparent d-flex justify-content-between align-items-center">
                    <span>Login and session protection</span>
                    <span class="status-pill status-pill--success">Active</span>
                </li>
                <li class="list-group-item px-0 py-2 bg-transparent d-flex justify-content-between align-items-center">
                    <span>Role-based access</span>
                    <span class="status-pill status-pill--success">Active</span>
                </li>
                <li class="list-group-item px-0 py-2 bg-transparent d-flex justify-content-between align-items-center">
                    <span>PDO prepared statements</span>
                    <span class="status-pill status-pill--success">Active</span>
                </li>
                <li class="list-group-item px-0 py-2 bg-transparent d-flex justify-content-between align-items-center">
                    <span>Current user role</span>
                    <span class="status-pill status-pill--primary">Admin</span>
                </li>
                <li class="list-group-item px-0 py-2 bg-transparent d-flex justify-content-between align-items-center">
                    <span>Admin permissions</span>
                    <span class="status-pill status-pill--success">Full access</span>
                </li>
            </ul>
        </div>
    </div>
</section>
<?php endif; ?>
<?php layoutFooter(); ?>
