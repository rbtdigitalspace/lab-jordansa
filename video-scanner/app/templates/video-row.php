<?php
declare(strict_types=1);

/** @var VideoResult $video  @var int $n */
$tipos = [
    VideoResult::DIRECT => 'Archivo',
    VideoResult::STREAM => 'Streaming',
    VideoResult::PAGE   => 'Reproductor',
];
?>
<tr data-id="<?= e($video->id) ?>" data-url="<?= e($video->url) ?>">
    <td class="col-sel"><input type="checkbox" class="sel" checked aria-label="Incluir en el script de Colab"></td>
    <td class="col-n"><?= $n ?></td>
    <td class="col-thumb">
        <?php if ($video->thumbnail !== ''): ?>
            <img src="<?= e($video->thumbnail) ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
        <?php else: ?>
            <div class="no-thumbnail">—</div>
        <?php endif; ?>
    </td>
    <td class="col-title">
        <strong><?= e($video->title) ?></strong>
        <span class="url" title="<?= e($video->url) ?>"><?= e($video->url) ?></span>
    </td>
    <td><?= e(in_array($video->type, ['youtube', 'vimeo', 'dailymotion'], true) ? ucfirst($video->type) : $tipos[$video->kind]) ?></td>
    <td class="col-state">
        <span class="state state-checking">Verificando…</span>
        <small class="state-detail"></small>
    </td>
    <td class="col-size">—</td>
    <td class="col-actions">
        <a class="button button-small" href="<?= e($video->url) ?>" target="_blank" rel="noopener noreferrer">Abrir</a>
        <?php if ($video->kind === VideoResult::DIRECT): ?>
            <a class="button button-small button-secondary btn-download" aria-disabled="true"
               href="<?= e(base_url('download.php')) ?>?id=<?= e($video->id) ?>">Descargar</a>
        <?php endif; ?>
    </td>
</tr>
