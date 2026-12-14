<?php
declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 3) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ForgotPasswordController.php): only for visitors who are not logged in.
// On a valid POST this redirects and never returns.
require_once __DIR__ . '/ForgotPasswordController.php';
$forgot = handleForgotPassword(); // ['type' => alert type, 'message' => text, 'old_email' => email to refill]
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lupa kata laluan Sistem ISISA - Majlis Bandaraya Shah Alam">
    <title>Lupa Kata Laluan | ISISA</title>
    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <!-- Font: Plus Jakarta Sans (local file, see public/library/font-library.php) -->
    <?= fontLibrary('auth') ?>
    <!-- Libraries: Bootstrap & Bootstrap Icons (see public/library/css-library.php) -->
    <?= cssLibrary('auth') ?>
    <!-- Page styles: must come AFTER the libraries so they can override them -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/auth-css/main.css', true)) ?>">
</head>

<body>

    <main class="container-fluid p-0">
        <div class="row g-0 login-wrapper">
            <!-- ====================================================================
            COLUMN KIRI (col-lg-5): BORANG LOG MASUK
            ==================================================================== -->
            <section class="col-12 col-lg-5 form-column" aria-label="Borang Log Masuk Sistem ISISA">
                <!-- 1. Logo MBSA & Tajuk Sistem (atas kiri) -->
                <header class="form-header animate-entry">
                    <div class="d-flex align-items-center gap-3">
                        <!-- NOTA LOGO MBSA: Gantikan URL di bawah dengan laluan fail lokal anda (cth: assets/img/logo-mbsa.svg) -->
                        <img src="https://upload.wikimedia.org/wikipedia/commons/e/e9/Shah_Alam_Emblem.svg"
                            alt="Jata Rasmi Majlis Bandaraya Shah Alam (MBSA)" class="brand-logo">
                        <div>
                            <h1 class="system-title">ISISA | MBSA</h1>
                            <p class="system-subtitle mb-0">Jabatan Kesihatan dan Kelestarian Sisa</p>
                        </div>
                    </div>
                </header>

                <div class="form-main">
                    <div class="form-container animate-entry">

                        <!-- Tajuk Log Masuk -->
                        <div class="mb-4">
                            <h2 class="login-heading">Lupa Kata Laluan</h2>
                            <p class="login-subheading mb-0">Masukkan Emel Yang Telah Didaftarkan</p>
                        </div>
                        <form method="post" action="<?= e(routeUrl('forgot-password')) ?>" class="needs-validation" novalidate>
                            <!-- CSRF token: required, or the server rejects the form with error 419 -->
                            <?= csrfField() ?>
                            <div class="mb-3">
                                <label for="resetEmail" class="form-label">Sila Masukkan Emel</label>
                                <div class="input-icon-wrapper">
                                    <i class="bi bi-envelope input-icon-left" aria-hidden="true"></i>
                                    <input type="email" class="form-control form-control-custom" id="resetEmail"
                                        name="email" value="<?= e($forgot['old_email']) ?>" placeholder="nama@emel.com"
                                        maxlength="150" autocomplete="email"
                                        aria-describedby="emailHelp emailFeedback" required>
                                </div>
                                <div id="emailHelp" class="form-text text-muted small mt-1">Alamat emel yang sah</div>
                                <div id="emailFeedback" class="invalid-feedback">
                                    Sila masukkan alamat emel yang sah.
                                </div>
                            </div>

                            <!-- Butang Hantar Pautan -->
                            <button type="submit" class="btn btn-isisa-primary w-100">
                                Hantar Pautan
                            </button>
                        </form>

                        <!-- Mesej daripada pelayan, dipaparkan sebagai popup (auth-js/modules/notice-popup.js) -->
                        <?php if ($forgot['message'] !== ''): ?>
                            <div id="serverNotice"
                                 class="alert alert-<?= e($forgot['type']) ?> mt-3 mb-0"
                                 role="alert"
                                 data-type="<?= e($forgot['type']) ?>"
                                 data-title="<?= $forgot['type'] === 'success' ? 'Semak Emel Anda' : 'Perhatian' ?>"
                                 data-message="<?= e($forgot['message']) ?>">
                                <?= e($forgot['message']) ?>
                            </div>
                        <?php endif; ?>

                        <p class="text-center mt-4 mb-0" style="font-size: 0.875rem; color: var(--isisa-text-muted);">
                            Kembali Ke
                            <a href="<?= e(routeUrl('login')) ?>" class="link-subtle fw-semibold ms-1">Log Masuk</a>
                        </p>

                        <!-- 9. Footer Hak Cipta -->
                        <footer class="mt-4 pt-3 text-center">
                            <p class="footer-copyright mb-0">&copy; 2026 Majlis Bandaraya Shah Alam. Hak cipta
                                terpelihara.</p>
                        </footer>
                    </div>
                </div>
            </section>

            <!-- ====================================================================
            COLUMN KANAN (col-lg-7, DESKTOP SAHAJA): BRANDING & ANNOUNCEMENT CARD
            ==================================================================== -->
            <?php require SRC_PATH . '/components/auth-right-panel.php'; ?>

        </div>
    </main>
    <!-- Libraries: Bootstrap bundle (see public/library/js-library.php) -->
    <?= jsLibrary('auth') ?>
    <!-- Page scripts: type="module" because main.js imports its modules -->
    <script type="module" src="<?= e(asset('assets/js/auth-js/main.js', true)) ?>"></script>

</body>

</html>