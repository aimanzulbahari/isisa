<?php
declare(strict_types=1);
// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 3) . '/core/config/bootstrap.php';
// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';
// Page logic (see ResetPasswordController.php): only for visitors who are not logged in, with a valid link.
// On a valid POST, or a link that cannot be used, this redirects and never returns.
require_once __DIR__ . '/ResetPasswordController.php';
$reset = handleResetPassword(); // ['token' => ..., 'type' => alert type, 'message' => text]
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Set kata laluan Sistem ISISA - Majlis Bandaraya Shah Alam">
    <!-- Token reset ada dalam URL: jangan hantar URL ini kepada laman lain -->
    <meta name="referrer" content="same-origin">
    <title>Set Kata Laluan | ISISA</title>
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

                        <div class="mb-4">
                            <h2 class="login-heading">Set Kata Laluan</h2>
                            <p class="login-subheading mb-0">Sila Masukkan Kata Laluan Baharu.</p>
                        </div>
                        <form method="post" action="<?= e(routeUrl('reset-password')) ?>" class="needs-validation" novalidate>
                            <!-- CSRF token: required, or the server rejects the form with error 419 -->
                            <?= csrfField() ?>
                            <input type="hidden" name="token" value="<?= e($reset['token']) ?>">

                            <div class="mb-3">
                                <label for="kataLaluan" class="form-label">Kata Laluan</label>
                                <div class="input-icon-wrapper">
                                    <i class="bi bi-lock input-icon-left" aria-hidden="true"></i>
                                    <input type="password" class="form-control form-control-custom has-right-btn"
                                        id="kataLaluan" name="password" placeholder="Masukkan kata laluan baharu"
                                        minlength="8" maxlength="72" autocomplete="new-password" required>
                                    <button type="button" class="btn-toggle-password"
                                        aria-label="Tunjukkan kata laluan" aria-pressed="false">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="form-text text-muted small mt-1">Sekurang-kurangnya 8 aksara: huruf besar, huruf kecil, nombor dan simbol</div>
                                <div class="invalid-feedback">
                                    Sila masukkan kata laluan sekurang-kurangnya 8 aksara.
                                </div>
                            </div>

                            <div class="mb-2">
                                <label for="kataLaluanUlang" class="form-label">Ulang Kata Laluan</label>
                                <div class="input-icon-wrapper">
                                    <i class="bi bi-lock input-icon-left" aria-hidden="true"></i>
                                    <input type="password" class="form-control form-control-custom has-right-btn"
                                        id="kataLaluanUlang" name="password_confirmation" placeholder="Ulang kata laluan baharu"
                                        minlength="8" maxlength="72" autocomplete="new-password" required>
                                    <button type="button" class="btn-toggle-password"
                                        aria-label="Tunjukkan kata laluan" aria-pressed="false">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">
                                    Sila ulang kata laluan.
                                </div>
                            </div>

                            <!-- Link Lupa Kata Laluan -->
                            <div class="d-flex justify-content-end mb-4">
                                <a href="<?= e(routeUrl('forgot-password')) ?>" class="link-subtle">Lupa kata
                                    laluan?</a>
                            </div>

                            <!-- Butang Set Kata Laluan -->
                            <button type="submit" class="btn btn-isisa-primary w-100">
                                Set Kata Laluan
                            </button>
                        </form>

                        <!-- Mesej daripada pelayan, dipaparkan sebagai popup (auth-js/modules/notice-popup.js) -->
                        <?php if ($reset['message'] !== ''): ?>
                            <div id="serverNotice"
                                 class="alert alert-<?= e($reset['type']) ?> mt-3 mb-0"
                                 role="alert"
                                 data-type="<?= e($reset['type']) ?>"
                                 data-title="Perhatian"
                                 data-message="<?= e($reset['message']) ?>">
                                <?= e($reset['message']) ?>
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