<?php
declare(strict_types=1);

/**
 * LayoutEnd: bahagian bawah setiap halaman Kitar Semula (footer, skrip, mesej flash).
 * Sebelum require: $ksFlash (daripada pullFlash()), pilihan $ksJs = ['leaflet'].
 */
?>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <?= jsLibrary('dashboard', $ksJs ?? []) ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <?= ksFlashScript($ksFlash ?? []) ?>

</body>

</html>
