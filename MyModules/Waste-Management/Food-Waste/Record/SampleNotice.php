<?php
/**
 * The made-up records notice, at the top of the module's lists and reports. Shown only while the
 * database holds the sample records (database/sample/fw_data_contoh.sql adds fw_setting SAMPLE_DATA);
 * a server loaded without them shows nothing.
 */
require_once dirname(__DIR__) . '/Reference/ReferenceData.php';
$fwSampleNote = FwReferenceData::sampleNote();
?>
<?php if ($fwSampleNote !== null): ?>
<div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span><?= e($fwSampleNote) ?></span>
</div>
<?php endif; ?>
