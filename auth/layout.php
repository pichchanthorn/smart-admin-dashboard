<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../classes/User.php';

function layoutHeader(string $title, string $activeMenu): void
{
    $displayName = $_SESSION['name'] ?? '';
    $displayRole = $_SESSION['role'] ?? '';
    $isAdmin = isAdmin();
    $avatarUrl = '';
    $initials = 'U';

    if (trim($displayName) !== '') {
        $nameParts = preg_split('/\s+/', trim($displayName));
        $initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1));
        if (!empty($nameParts[1])) {
            $initials .= strtoupper(substr($nameParts[1], 0, 1));
        }
    }

    $userId = (int) ($_SESSION['id'] ?? 0);
    if ($userId > 0) {
        $userModel = new User();
        $userData = $userModel->getById($userId);
        $avatarPath = trim((string) ($userData['avatar'] ?? ''));

        if ($avatarPath !== '') {
            $startsWithSlash = substr($avatarPath, 0, 1) === '/';
            $startsWithDotDot = substr($avatarPath, 0, 3) === '../';
            $avatarUrl = ($startsWithSlash || $startsWithDotDot) ? $avatarPath : '../' . $avatarPath;
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo e($title); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="../assets/css/app.css" rel="stylesheet">
    </head>
    <body class="app-body">
        <nav class="navbar navbar-expand-lg navbar-dark app-navbar">
            <div class="container-fluid">
                <a class="navbar-brand" href="../dashboard/index.php">Smart <span>Dashboard</span></a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link app-nav-link <?php echo $activeMenu === 'dashboard' ? 'active' : ''; ?>" href="../dashboard/index.php">Dashboard</a>
                        </li>
                        <?php if ($isAdmin): ?>
                        <li class="nav-item">
                            <a class="nav-link app-nav-link <?php echo $activeMenu === 'users' ? 'active' : ''; ?>" href="../users/index.php">Users</a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link app-nav-link <?php echo $activeMenu === 'students' ? 'active' : ''; ?>" href="../students/index.php">Students</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link app-nav-link <?php echo $activeMenu === 'products' ? 'active' : ''; ?>" href="../products/index.php">Products</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link app-nav-link <?php echo $activeMenu === 'profile' ? 'active' : ''; ?>" href="../profile/index.php">Profile</a>
                        </li>
                    </ul>
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 text-white">
                        <div class="d-flex align-items-center gap-2 app-user">
                            <span class="app-avatar">
                                <?php if ($avatarUrl !== ''): ?>
                                    <img src="<?php echo e($avatarUrl); ?>" alt="User avatar">
                                <?php else: ?>
                                    <span class="app-avatar-fallback"><?php echo e($initials); ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="fw-semibold app-user-name"><?php echo e($displayName); ?></span>
                            <span class="role-badge <?php echo $displayRole === 'admin' ? 'role-admin' : 'role-user'; ?>"><?php echo e($displayRole); ?></span>
                        </div>
                        <a href="../auth/logout.php" class="btn btn-sm app-logout">Logout</a>
                    </div>
                </div>
            </div>
        </nav>
        <main class="container py-4 app-content">
    <?php
}

function layoutFooter(): void
{
    ?>
        </main>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
