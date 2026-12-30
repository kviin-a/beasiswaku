<?php if (in_array($page, ['login', 'register'], true)): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - Sistem Beasiswa</title>
    <link rel="stylesheet" href="../public/css/portal.css">
</head>
<body>
    <main class="auth-page">
        <?php require __DIR__ . '/pages/' . $page . '.php'; ?>
        <?php unset($_SESSION['old']); ?>
    </main>
</body>
</html>
<?php else: ?>
<?php
$isAdmin = $user['role'] === 'admin';
$homePage = $isAdmin ? 'admin-dashboard' : 'student-dashboard';
$navigation = $isAdmin
    ? [
        'admin-dashboard' => 'Dasbor',
        'admin-programs' => 'Program Beasiswa',
        'admin-students' => 'Data Mahasiswa',
        'admin-applications' => 'Pengajuan Beasiswa',
        'admin-selection' => 'Seleksi Beasiswa',
        'admin-disbursement' => 'Penyaluran Dana',
    ]
    : [
        'student-dashboard' => 'Dasbor',
        'profile' => 'Profil Saya',
        'programs' => 'Program Beasiswa',
        'applications' => 'Riwayat Pengajuan',
    ];
$displayName = $user['nama'] ?: $user['username'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - Sistem Beasiswa</title>
    <link rel="stylesheet" href="../public/css/portal.css">
</head>
<body>
    <div class="app-shell">
        <div id="sidebar-backdrop" class="sidebar-backdrop" hidden></div>
        <aside id="app-sidebar" class="sidebar">
            <div class="sidebar-top">
                <div class="brand">
                    <a class="brand-link" href="<?= e(url($homePage)) ?>">
                        <span class="brand-mark" aria-hidden="true">B</span>
                        <span class="brand-copy">
                            <span class="brand-title">Sistem Beasiswa</span>
                            <span class="brand-subtitle"><?= $isAdmin ? 'Panel Administrasi' : 'Portal Mahasiswa' ?></span>
                        </span>
                    </a>
                    <button id="sidebar-close" class="icon-button sidebar-close" type="button" aria-label="Tutup menu">×</button>
                </div>
                <nav class="nav-list" aria-label="Menu utama">
                    <?php foreach ($navigation as $target => $label): ?>
                        <?php $active = $page === $target
                            || ($target === 'admin-programs' && $page === 'admin-program-edit')
                            || ($target === 'admin-students' && $page === 'admin-student-edit')
                            || ($target === 'applications' && $page === 'apply'); ?>
                        <a class="nav-link <?= $active ? 'nav-link-active' : '' ?>"
                           href="<?= e(url($target)) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <form class="sidebar-footer" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="nav-link logout-button" type="submit">Keluar</button>
            </form>
        </aside>

        <div class="main-column">
            <header class="topbar">
                <div class="topbar-title">
                    <button id="sidebar-toggle" class="icon-button sidebar-toggle" type="button"
                            aria-label="Buka menu" aria-expanded="false">☰</button>
                    <h1 class="page-title"><?= e($title) ?></h1>
                    <span class="term-badge">TA 2026/2027 Ganjil</span>
                </div>
                <div class="user-copy">
                    <span class="user-name"><?= e($displayName) ?></span>
                    <span class="user-role"><?= $isAdmin ? 'Admin Kemahasiswaan' : 'Mahasiswa' ?></span>
                </div>
            </header>
            <main class="main-content">
                <?php if ($message): ?>
                    <div class="<?= $message['type'] === 'success' ? 'success-message' : 'error-message' ?>"
                         role="<?= $message['type'] === 'success' ? 'status' : 'alert' ?>">
                        <?= e($message['message']) ?>
                    </div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="error-message" role="alert"><?= e($errors[0]) ?></div>
                <?php endif; ?>
                <?php require __DIR__ . '/pages/' . $page . '.php'; ?>
                <?php unset($_SESSION['old']); ?>
            </main>
        </div>
    </div>
    <script src="../public/js/portal.js" defer></script>
</body>
</html>
<?php endif; ?>
