<?php

declare(strict_types=1);

/**
 * Bahagian bawah setiap halaman modul. Pilihan sebelum require:
 *   $pageScripts (string) skrip tambahan halaman (sudah lengkap dengan tag <script>)
 */
$flashMessages = pullFlash();
?>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script src="<?= e(asset('assets/js/contractor-operations-js/contractor-operations.js', true)) ?>"></script>
    <script>
        window.addEventListener('load', function() {
            <?php foreach ($flashMessages as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>
    <?= $pageScripts ?? '' ?>

</body>

</html>
