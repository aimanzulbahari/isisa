<?php

declare(strict_types=1);

/**
 * Bahagian atas setiap halaman modul Operasi & Kontraktor.
 * Sebelum require, halaman menetapkan:
 *   $pageTitle   (string)  tajuk tab pelayar
 *   $pageHeading (string)  tajuk halaman (pilihan)
 *   $pageIntro   (string)  penerangan ringkas di bawah tajuk (pilihan)
 *   $pageActions (string)  HTML butang di sebelah kanan tajuk (pilihan, sudah di-escape)
 */
$pageTitle   = $pageTitle ?? 'Operasi & Kontraktor';
$pageHeading = $pageHeading ?? null;
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> | Operasi & Kontraktor</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/contractor-operations-css/contractor-operations.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area opk">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <?php if ($pageHeading !== null): ?>
                    <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4 animate-in">
                        <div class="min-w-0">
                            <h1 class="h4 fw-bold mb-1"><?= e($pageHeading) ?></h1>
                            <?php if (!empty($pageIntro)): ?>
                                <p class="text-muted small mb-0"><?= e($pageIntro) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($pageActions)): ?>
                            <div class="d-flex flex-wrap gap-2 opk-no-print"><?= $pageActions ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
