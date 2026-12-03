<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <h3 class="section-title mb-3">Halo, <?= esc(session()->get('name')) ?> 👋</h3>
    <div class="row g-3 mb-4">
        <?php foreach ([['Total Pesanan', $stats['bookings'], 'bi-receipt', '#2563EB'], ['Menunggu Bayar', $stats['pending'], 'bi-hourglass-split', '#F59E0B'], ['E-Ticket Saya', $stats['tickets'], 'bi-ticket-perforated', '#16a34a']] as [$l, $v, $i, $c]): ?>
            <div class="col-md-4"><div class="stat-tile d-flex gap-3 align-items-center"><div class="ico" style="background:<?= $c ?>"><i class="bi <?= $i ?>"></i></div><div><div class="val"><?= $v ?></div><div class="lbl"><?= $l ?></div></div></div></div>
        <?php endforeach ?>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="d-flex justify-content-between mb-3"><h5 class="section-title mb-0">Tiket Mendatang</h5><a href="<?= site_url('customer/tickets') ?>" class="small">Semua tiket</a></div>
                <?php foreach ($upcoming as $t): ?>
                    <div class="d-flex justify-content-between border-bottom py-2"><div><div class="fw-semibold"><?= esc($t['event_name']) ?></div><div class="small text-muted"><?= tgl_id($t['event_date']) ?> &middot; <?= esc($t['ticket_name']) ?></div></div><?= status_badge($t['status']) ?></div>
                <?php endforeach ?>
                <?php if (! $upcoming): ?><p class="text-muted mb-0">Belum ada tiket mendatang. <a href="<?= site_url('events') ?>">Cari event</a></p><?php endif ?>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="d-flex justify-content-between mb-3"><h5 class="section-title mb-0">Pesanan Terbaru</h5><a href="<?= site_url('customer/bookings') ?>" class="small">Semua pesanan</a></div>
                <?php foreach ($recent as $b): ?>
                    <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="d-flex justify-content-between border-bottom py-2 text-decoration-none text-reset">
                        <div><div class="fw-semibold"><?= esc($b['event_name']) ?></div><div class="small text-muted"><?= esc($b['booking_code']) ?> &middot; <?= rupiah($b['total_amount']) ?></div></div><?= status_badge($b['status']) ?>
                    </a>
                <?php endforeach ?>
                <?php if (! $recent): ?><p class="text-muted mb-0">Belum ada pesanan.</p><?php endif ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
