<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$isSuperAdmin = ($_SESSION['role'] ?? '') === 'super_admin';
$flash = get_flash();
$rtl = is_rtl();
$bootstrapCss = $rtl
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';

$navItems = $isSuperAdmin
    ? [
        ['href' => 'admin/companies.php', 'icon' => 'bi-building', 'label' => 'SaaS Companies', 'match' => ['companies.php']],
      ]
    : [
        ['href' => 'index.php', 'icon' => 'bi-grid-1x2-fill', 'label' => t('dashboard'), 'match' => ['index.php']],
        ['href' => 'trips.php', 'icon' => 'bi-truck', 'label' => t('trips'), 'match' => ['trips.php', 'trip_detail.php', 'kanda_parchi.php']],
        ['href' => 'parties.php', 'icon' => 'bi-shop', 'label' => t('parties'), 'match' => ['parties.php', 'party_ledger.php']],
        ['href' => 'payments.php', 'icon' => 'bi-cash-coin', 'label' => t('payments'), 'match' => ['payments.php']],
        ['href' => 'expenses.php', 'icon' => 'bi-wallet2', 'label' => t('expenses'), 'match' => ['expenses.php']],
        ['href' => 'reports.php', 'icon' => 'bi-file-earmark-bar-graph', 'label' => t('reports'), 'match' => ['reports.php']],
        ['href' => 'settings.php', 'icon' => 'bi-gear', 'label' => t('settings'), 'match' => ['settings.php']],
      ];
?>
<!DOCTYPE html>
<html lang="<?= $rtl ? 'ur' : 'en' ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= e(t('app_name')) ?></title>
    <link href="<?= $bootstrapCss ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?php if ($rtl): ?>
        <link href="https://fonts.googleapis.com/css2?family=Gulzar&display=swap" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <meta name="theme-color" content="#14243A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body class="<?= $rtl ? 'rtl-urdu' : '' ?>">

<div class="app-wrapper">
    <!-- Desktop Fixed Sidebar -->
    <aside class="app-sidebar d-none d-lg-flex">
        <a href="<?= base_url($isSuperAdmin ? 'admin/companies.php' : 'index.php') ?>" class="sidebar-brand">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-success bg-opacity-25 text-success" style="width:36px;height:36px;">
                <i class="bi bi-recycle fs-5"></i>
            </span>
            <div class="lh-sm">
                <div><?= e(t('app_name')) ?></div>
                <div style="font-size:11px;color:#94a3b8;font-weight:400;">
                    <?= $isSuperAdmin ? 'SaaS Admin' : e($_SESSION['company_name'] ?? '') ?>
                </div>
            </div>
        </a>

        <nav class="sidebar-nav">
            <div class="sidebar-section-label"><?= $isSuperAdmin ? 'Administration' : 'ERP Modules' ?></div>
            <?php foreach ($navItems as $item):
                $isActive = in_array($currentPage, $item['match'], true);
            ?>
                <a href="<?= base_url($item['href']) ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?>">
                    <i class="bi <?= $item['icon'] ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <a href="<?= base_url('logout.php') ?>" class="sidebar-link text-danger mb-0">
                <i class="bi bi-box-arrow-right"></i>
                <span><?= e(t('logout')) ?></span>
            </a>
        </div>
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="mobileSidebar" style="background-color: var(--navy-primary) !important; width: 260px;">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <h6 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
                <i class="bi bi-recycle text-success"></i> <?= e(t('app_name')) ?>
            </h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-2">
            <?php foreach ($navItems as $item):
                $isActive = in_array($currentPage, $item['match'], true);
            ?>
                <a href="<?= base_url($item['href']) ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?>">
                    <i class="bi <?= $item['icon'] ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
            <hr class="border-secondary border-opacity-25">
            <a href="<?= base_url('logout.php') ?>" class="sidebar-link text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span><?= e(t('logout')) ?></span>
            </a>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="app-main">
        <!-- Compact Topbar -->
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light btn-sm border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="lh-sm">
                    <div class="fw-bold text-navy"><?= $isSuperAdmin ? 'SaaS Super Admin' : e($_SESSION['company_name'] ?? t('app_name')) ?></div>
                    <?php if (!$isSuperAdmin): ?>
                        <div class="text-muted d-none d-sm-block" style="font-size:11px;">
                            <span class="badge bg-soft-blue text-uppercase"><?= e($_SESSION['company_plan'] ?? 'trial') ?></span>
                            • <?= date('D, d M Y') ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span id="connStatusBadge" class="badge bg-soft-green d-none d-sm-inline-flex align-items-center gap-1 py-1 px-2">
                    <i class="bi bi-circle-fill" style="font-size:7px;"></i>
                    <span><?= e(t('online')) ?></span>
                </span>

                <a href="<?= lang_switch_url($rtl ? 'en' : 'ur') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-translate"></i> <?= $rtl ? 'English' : 'اردو' ?>
                </a>

                <div class="dropdown">
                    <button class="btn btn-light btn-sm border dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-md-inline"><?= e($_SESSION['user_name'] ?? 'User') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-1 small text-muted"><?= e($_SESSION['user_phone'] ?? '') ?></li>
                        <?php if (!$isSuperAdmin): ?>
                            <li><a class="dropdown-item small" href="<?= base_url('settings.php') ?>"><i class="bi bi-gear me-1"></i> <?= e(t('settings')) ?></a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item small text-danger" href="<?= base_url('logout.php') ?>"><i class="bi bi-box-arrow-right me-1"></i> <?= e(t('logout')) ?></a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <div id="offlineStatusBar" class="d-none"></div>
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($flash['msg']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
