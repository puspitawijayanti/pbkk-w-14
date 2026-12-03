<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Booking <?= esc($booking['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <a href="<?= site_url('customer/bookings') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Semua pesanan</a>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 my-3">
        <div><h3 class="section-title mb-0"><?= esc($booking['booking_code']) ?></h3><div class="text-muted"><?= esc($booking['event_name']) ?> &middot; <?= tgl_id($booking['event_date']) ?></div></div>
        <div class="fs-5"><?= status_badge($booking['status']) ?></div>
    </div>

    <?php if ($booking['status'] === 'Pending'): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div><i class="bi bi-hourglass-split me-1"></i>Selesaikan pembayaran dalam <strong id="cd" data-end="<?= strtotime($booking['expired_at']) * 1000 ?>">--:--</strong> (batas: <?= tgl_id($booking['expired_at'], true) ?>)</div>
        </div>
    <?php endif ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel mb-3">
                <h5 class="section-title">Rincian Tiket</h5>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Tiket</th><th class="text-center">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody><?php foreach ($items as $it): ?>
                        <tr><td><?= esc($it['ticket_name']) ?></td><td class="text-center"><?= $it['quantity'] ?></td><td class="text-end"><?= rupiah($it['unit_price']) ?></td><td class="text-end"><?= rupiah($it['subtotal']) ?></td></tr>
                    <?php endforeach ?></tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end"><?= rupiah($booking['subtotal']) ?></td></tr>
                        <tr><td colspan="3" class="text-end">Biaya admin</td><td class="text-end"><?= rupiah($booking['admin_fee']) ?></td></tr>
                        <tr><td colspan="3" class="text-end">Diskon</td><td class="text-end"><?= rupiah($booking['discount']) ?></td></tr>
                        <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end text-primary"><?= rupiah($booking['total_amount']) ?></td></tr>
                    </tfoot>
                </table>
            </div>
            <div class="panel">
                <h5 class="section-title">Riwayat Pembayaran</h5>
                <?php foreach ($payments as $p): ?>
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <div><strong><?= esc($p['payment_reference']) ?></strong><br><span class="text-muted"><?= esc(\App\Services\PaymentService::METHODS[$p['payment_method']] ?? $p['payment_method']) ?> &middot; <?= tgl_id($p['created_at'], true) ?></span></div>
                        <div class="text-end"><?= status_badge($p['payment_status']) ?>
                            <?php if ($p['payment_status'] === 'Pending' && $booking['status'] === 'Pending'): ?><br><a href="<?= site_url('customer/payments/' . $p['payment_reference']) ?>">Lanjut bayar</a><?php endif ?>
                            <?php if ($p['payment_status'] === 'Paid'): ?><br><a href="<?= site_url('customer/payments/' . $p['payment_reference'] . '/receipt') ?>" target="_blank">Bukti transaksi</a><?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
                <?php if (! $payments): ?><p class="text-muted mb-0 small">Belum ada pembayaran.</p><?php endif ?>
            </div>
        </div>

        <div class="col-lg-5">
            <?php if ($booking['status'] === 'Pending'): ?>
                <form method="post" action="<?= site_url('customer/payments') ?>" class="panel mb-3">
                    <?= csrf_field() ?><input type="hidden" name="booking_code" value="<?= esc($booking['booking_code']) ?>">
                    <h5 class="section-title">Pilih Metode Pembayaran</h5>
                    <?php foreach ([['va', 'bi-bank', 'Virtual Account'], ['qris', 'bi-qr-code', 'QRIS'], ['ewallet', 'bi-wallet2', 'E-Wallet'], ['transfer', 'bi-cash-coin', 'Transfer Bank']] as $i => [$k, $ic, $l]): ?>
                        <label class="d-flex align-items-center gap-3 border rounded-3 p-3 mb-2" style="cursor:pointer">
                            <input type="radio" class="form-check-input mt-0" name="method" value="<?= $k ?>" <?= $i === 0 ? 'checked' : '' ?>>
                            <i class="bi <?= $ic ?> fs-4 text-primary"></i><span class="fw-semibold"><?= $l ?></span>
                        </label>
                    <?php endforeach ?>
                    <button class="btn btn-accent w-100 py-2 mt-2">Bayar <?= rupiah($booking['total_amount']) ?></button>
                </form>
                <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" onsubmit="return confirm('Batalkan pesanan ini?')">
                    <?= csrf_field() ?><button class="btn btn-outline-danger w-100">Batalkan Pesanan</button>
                </form>
            <?php elseif ($booking['status'] === 'Paid'): ?>
                <div class="panel text-center">
                    <i class="bi bi-patch-check-fill text-success fs-1"></i>
                    <h5 class="fw-bold">Pembayaran Terverifikasi</h5>
                    <p class="text-muted small">E-ticket Anda sudah terbit.</p>
                    <a class="btn btn-primary w-100 mb-2" href="<?= site_url('customer/tickets') ?>"><i class="bi bi-qr-code me-1"></i>Lihat E-Ticket</a>
                    <a class="btn btn-outline-primary w-100 mb-2" href="<?= site_url('customer/tickets/' . $booking['booking_code'] . '/pdf') ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF</a>
                    <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/email') ?>"><?= csrf_field() ?><button class="btn btn-outline-secondary w-100"><i class="bi bi-envelope me-1"></i>Kirim ke Email</button></form>
                </div>
            <?php else: ?>
                <div class="panel text-center text-muted"><i class="bi bi-x-circle fs-1"></i><p class="mb-2">Pesanan ini <?= strtolower($booking['status']) ?>.</p><a href="<?= site_url('events/' . $booking['event_slug']) ?>" class="btn btn-primary">Pesan Lagi</a></div>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const cd = document.getElementById('cd');
if (cd) {
    const end = +cd.dataset.end;
    const t = setInterval(() => {
        const s = Math.floor((end - Date.now()) / 1000);
        if (s <= 0) { clearInterval(t); location.reload(); return; }
        cd.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    }, 500);
}
</script>
<?= $this->endSection() ?>
