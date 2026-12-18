<?php
declare(strict_types=1);

/**
 * LayoutStart: bahagian atas setiap halaman Kitar Semula (head, sidebar, header, breadcrumb, banner peranan).
 * Sama seperti halaman ISISA lain; dipisahkan supaya 15 halaman modul ini tidak mengulang kod yang sama.
 *
 * Sebelum require: $ksTitle (tajuk tab), $ksBannerPost (URL untuk tukar peranan cuba),
 * pilihan $ksCss = ['leaflet'] (pustaka CSS tambahan).
 */

require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($ksTitle) ?> | Kitar Semula</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard', $ksCss ?? []) ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <?php require __DIR__ . '/TryBanner.php'; ?>
