<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Booking <?= esc($booking['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<a href="<?= site_url('admin/bookings') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <div class="panel mb-3">
            <div class="d-flex justify-content-between"><h6 class="fw-bold"><?= esc($booking['event_name']) ?></h6><?= status_badge($booking['status']) ?></div>
            <div class="small text-muted mb-2">Pemesan: <?= esc($booking['buyer_name']) ?> &middot; <?= esc($booking['buyer_email']) ?> &middot; <?= esc($booking['buyer_phone']) ?></div>
            <table class="table table-sm mb-0">
                <thead><tr><th>Tiket</th><th class="text-center">Qty</th><th class="text-end">Harga (snapshot)</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody><?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?></td><td class="text-center"><?= $it['quantity'] ?></td><td class="text-end"><?= rupiah($it['unit_price']) ?></td><td class="text-end"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?></tbody>
                <tfoot><tr><td colspan="3" class="text-end">Biaya admin</td><td class="text-end"><?= rupiah($booking['admin_fee']) ?></td></tr><tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= rupiah($booking['total_amount']) ?></td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="col-lg-5"><div class="panel"><h6 class="fw-bold">Pembayaran</h6>
        <?php foreach ($payments as $p): ?>
            <div class="d-flex justify-content-between border-bottom py-2 small"><div><strong><?= esc($p['payment_reference']) ?></strong><br><span class="text-muted"><?= esc($p['payment_method']) ?> &middot; <?= tgl_id($p['created_at'], true) ?></span></div>
                <div class="text-end"><?= status_badge($p['payment_status']) ?>
                    <?php if ($p['payment_status'] === 'Pending'): ?><form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/confirm') ?>" onsubmit="return confirm('Konfirmasi pembayaran secara manual?')"><?= csrf_field() ?><button class="btn btn-sm btn-success mt-1">Konfirmasi manual</button></form><?php endif ?></div></div>
        <?php endforeach ?>
        <?php if (! $payments): ?><p class="text-muted small mb-0">Belum ada pembayaran.</p><?php endif ?></div></div>
</div>
<?= $this->endSection() ?>
