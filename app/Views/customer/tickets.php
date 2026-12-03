<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tiket Saya<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <h3 class="section-title mb-3">Tiket Saya</h3>
    <?php if (! $tickets): ?><div class="panel text-center text-muted py-5"><i class="bi bi-ticket-perforated fs-1 d-block"></i>Belum ada e-ticket. <a href="<?= site_url('events') ?>">Cari event</a></div><?php endif ?>
    <div class="row g-3">
        <?php foreach ($tickets as $t): ?>
            <div class="col-lg-6">
                <div class="eticket">
                    <div class="main">
                        <span class="badge text-bg-primary mb-1"><?= esc($t['ticket_name']) ?></span> <?= status_badge($t['status']) ?>
                        <h5 class="fw-bold mt-2 mb-1"><?= esc($t['event_name']) ?></h5>
                        <div class="small text-muted"><i class="bi bi-calendar-event"></i> <?= tgl_id($t['event_date']) ?>, <?= substr($t['start_time'], 0, 5) ?> WIB</div>
                        <div class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> <?= esc($t['venue']) ?></div>
                        <div class="small">Peserta: <strong><?= esc($t['attendee_name']) ?></strong></div>
                        <div class="small">No. Tiket: <strong><?= esc($t['ticket_code']) ?></strong></div>
                        <div class="small mb-2">Booking: <?= esc($t['booking_code']) ?></div>
                        <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
                    </div>
                    <div class="stub">
                        <div>
                            <img src="<?= qr_data_uri($t['qr_token'], 300) ?>" alt="QR <?= esc($t['ticket_code']) ?>">
                            <div class="small text-muted mt-1"><?= $t['status'] === 'Used' ? 'Sudah digunakan' : 'Tunjukkan ke petugas' ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
