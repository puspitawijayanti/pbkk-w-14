<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Dashboard Petugas<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <?php foreach ($events as $e): $pct = $e['issued'] ? round($e['checked'] / $e['issued'] * 100) : 0; ?>
        <div class="col-md-6 col-xl-4">
            <div class="panel h-100">
                <h6 class="fw-bold mb-1"><?= esc($e['event_name']) ?></h6>
                <div class="small text-muted mb-3"><?= tgl_id($e['event_date']) ?> &middot; <?= esc($e['venue']) ?></div>
                <div class="d-flex justify-content-between small"><span>Check-in</span><span><?= $e['checked'] ?> / <?= $e['issued'] ?></span></div>
                <div class="progress mb-3" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div>
                <a href="<?= site_url('admin/checkin?event=' . $e['id']) ?>" class="btn btn-primary w-100"><i class="bi bi-qr-code-scan me-1"></i>Mulai Scan</a>
            </div>
        </div>
    <?php endforeach ?>
    <?php if (! $events): ?><div class="col-12"><div class="panel text-muted text-center">Anda belum ditugaskan pada acara apa pun.</div></div><?php endif ?>
</div>
<?= $this->endSection() ?>
