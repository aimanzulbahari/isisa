<?php
/** Side card of the New and Sunting forms: when a test is made, and the limits the page checks. Needs: $view['limits']. */
?>
<aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="qualityGuideTitle">
    <h3 class="h6 fw-semibold mb-1" id="qualityGuideTitle">Had Piawaian MS 1517</h3>
    <p class="text-muted small mb-3">Piawaian baja organik Malaysia. Sistem menyemak dua had ini:</p>
    <dl class="row g-3 mb-3">
        <?php foreach (['moisture_pct', 'organic_pct'] as $fwGuideKey): ?>
            <div class="col-6 col-lg-12">
                <dt class="small text-muted fw-normal"><?= e(FwQualityData::RESULTS[$fwGuideKey][0]) ?></dt>
                <dd class="mb-0 fw-medium"><?= e($view['limits'][$fwGuideKey]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <p class="small text-muted mb-0">Ujian lain (pH, C/N, N, P, K) disimpan seperti dalam laporan makmal, tanpa had, sehingga hadnya ditetapkan. Ujian kualiti dibuat apabila ada arahan atau peruntukan, biasanya sekali setahun.</p>
</aside>
<?php unset($fwGuideKey); ?>
