<?php
/** @var array $e */
$poster = poster_url($e['poster'] ?? null);
$style  = $poster ? "background-image:linear-gradient(180deg,rgba(0,0,0,.05),rgba(0,0,0,.55)),url('{$poster}')" : 'background:' . poster_gradient((int) $e['id']);
$avail  = (int) ($e['available'] ?? 0);
?>
<div class="event-card d-flex flex-column">
    <div class="poster" style="<?= $style ?>">
        <?php if (! empty($e['category_name'])): ?><span class="tag"><?= esc($e['category_name']) ?></span><?php endif ?>
        <?php if (! $poster): ?><span class="initials"><?= esc(mb_strtoupper(mb_substr($e['event_name'], 0, 2))) ?></span><?php endif ?>
    </div>
    <div class="p-3 d-flex flex-column flex-grow-1">
        <h6 class="fw-bold mb-1"><?= esc($e['event_name']) ?></h6>
        <div class="meta mb-1"><i class="bi bi-calendar-event me-1"></i><?= tgl_id($e['event_date']) ?>, <?= substr($e['start_time'], 0, 5) ?> WIB</div>
        <div class="meta mb-2"><i class="bi bi-geo-alt me-1"></i><?= esc($e['venue']) ?></div>
        <div class="mt-auto d-flex justify-content-between align-items-end">
            <div>
                <div class="meta">Mulai dari</div>
                <div class="price"><?= $e['min_price'] !== null ? rupiah($e['min_price']) : '-' ?></div>
            </div>
            <?php if ($avail > 0): ?>
                <a href="<?= site_url('events/' . $e['slug']) ?>" class="btn btn-primary btn-sm px-3">Beli Tiket</a>
            <?php else: ?>
                <a href="<?= site_url('events/' . $e['slug']) ?>" class="btn btn-outline-secondary btn-sm px-3">Stok Habis</a>
            <?php endif ?>
        </div>
    </div>
</div>
