<?php
/** "Sunting Rekod" on a Lihat page, for people who may change the record. Needs: $view from fwRecordView(). */
?>
<?php if ($view['mayEdit']): ?>
    <a href="<?= e($view['editUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center mt-3" aria-describedby="editHelp">
        <i class="bi bi-pencil" aria-hidden="true"></i><span>Sunting Rekod</span>
    </a>
    <p id="editHelp" class="form-text mt-2 mb-0">Untuk membetulkan kesilapan. Nilai lama dan baharu disimpan dalam Perjalanan Rekod.</p>
<?php else: ?>
    <p class="form-text mt-3 mb-0">Hanya orang yang merekod atau pentadbir boleh mengubah rekod ini.</p>
<?php endif; ?>
