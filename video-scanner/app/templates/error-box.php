<?php
declare(strict_types=1);
/** @var string $errorTitle  @var string $errorText */
?>
<div class="alert alert-error">
    <h3><?= e($errorTitle) ?></h3>
    <?php if (($errorText ?? '') !== ''): ?>
        <p><?= e($errorText) ?></p>
    <?php endif; ?>
</div>
