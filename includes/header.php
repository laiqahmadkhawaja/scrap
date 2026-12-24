<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$isSuperAdmin = ($_SESSION['role'] ?? '') === 'super_admin';
$flash = get_flash();
$rtl = is_rtl();
$bootstrapCss = $rtl
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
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
    <meta name="theme-color" content="#1e293b">
    <meta name="apple-mobile-web-app-capable" content="yes">
</head>
<body class="<?= $rtl ? 'rtl-urdu' : '' ?>">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container-fluid px-3">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= base_url($isSuperAdmin ? 'admin/companies.php' : 'index.php') ?>">
            <i class="bi bi-recycle text-success"></i>
            <span><?= e(t('app_name')) ?></span>
        </a>

        <div class="d-flex align-items-center gap-2 d-lg-none">
            <a href="<?= lang_switch_url($rtl ? 'en' : 'ur') ?>" class="btn btn-outline-warning btn-sm px-2 py-1" style="font-size:12px;">
                <?= $rtl ? 'EN' : 'اردو' ?>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="mainNav">
            <?php if (!$isSuperAdmin): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'index.php' ? 'active fw-semibold' : '' ?>" href="<?= base_url('index.php') ?>">
                            <i class="bi bi-speedometer2 me-1"></i> <?= e(t('dashboard')) ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($currentPage, ['trips.php', 'trip_detail.php']) ? 'active fw-semibold' : '' ?>" href="<?= base_url('trips.php') ?>">
                            <i class="bi bi-truck me-1"></i> <?= e(t('trips')) ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($currentPage, ['parties.php', 'party_ledger.php']) ? 'active fw-semibold' : '' ?>" href="<?= base_url('parties.php') ?>">
                            <i class="bi bi-shop me-1"></i> <?= e(t('parties')) ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'payments.php' ? 'active fw-semibold' : '' ?>" href="<?= base_url('payments.php') ?>">
                            <i class="bi bi-cash-coin me-1"></i> <?= e(t('payments')) ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'reports.php' ? 'active fw-semibold' : '' ?>" href="<?= base_url('reports.php') ?>">
                            <i class="bi bi-file-earmark-bar-graph me-1"></i> <?= e(t('reports')) ?>
                        </a>
                    </li>
                </ul>
            <?php else: ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active fw-semibold" href="<?= base_url('admin/companies.php') ?>">
                            <i class="bi bi-building me-1"></i> SaaS Companies
                        </a>
                    </li>
                </ul>
            <?php endif; ?>

            <div class="d-flex align-items-center gap-3 text-white">
                <a href="<?= lang_switch_url($rtl ? 'en' : 'ur') ?>" class="btn btn-outline-warning btn-sm d-none d-lg-inline-block">
                    <i class="bi bi-translate"></i> <?= $rtl ? 'English' : 'اردو' ?>
                </a>
                <div class="small text-end lh-sm">
                    <div class="fw-semibold"><?= e($_SESSION['user_name'] ?? '') ?></div>
                    <div class="text-secondary" style="font-size: 11px;">
                        <?= $isSuperAdmin ? 'Super Admin' : e($_SESSION['company_name'] ?? '') ?>
                    </div>
                </div>
                <a href="<?= base_url('logout.php') ?>" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> <?= e(t('logout')) ?>
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-3 py-3" style="max-width: 1280px;">
    <div id="offlineStatusBar" class="d-none"></div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['msg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
