<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pembayaran<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $label = $methods[$payment['payment_method']] ?? $payment['payment_method']; ?>
<div class="container py-4" style="max-width:640px">
    <div class="alert alert-warning small"><i class="bi bi-flask me-1"></i><strong>Payment Gateway Sandbox.</strong> Ini simulasi gateway untuk pengujian; tombol di bawah mengirim callback bertanda tangan ke sistem, sama seperti gateway sungguhan.</div>
    <div class="panel">
        <div class="d-flex justify-content-between align-items-start">
            <div><div class="text-muted small">Referensi</div><div class="fw-bold"><?= esc($payment['payment_reference']) ?></div></div>
            <div class="text-end"><div class="text-muted small">Total tagihan</div><div class="fs-4 fw-bold text-primary"><?= rupiah($payment['amount']) ?></div></div>
        </div>
        <hr>
        <h6 class="fw-bold"><?= esc($label) ?></h6>
        <?php if ($payment['payment_method'] === 'qris'): ?>
            <div class="text-center my-3"><img src="<?= qr_data_uri($payment['payment_code'], 220) ?>" alt="QRIS" width="220" height="220"><div class="small text-muted mt-1">Pindai dengan aplikasi pembayaran Anda</div></div>
        <?php elseif ($payment['payment_method'] === 'va'): ?>
            <div class="bg-light rounded-3 p-3 text-center my-3"><div class="small text-muted">Nomor Virtual Account</div><div class="fs-3 fw-bold" style="letter-spacing:2px"><?= esc($payment['payment_code']) ?></div></div>
        <?php elseif ($payment['payment_method'] === 'ewallet'): ?>
            <div class="bg-light rounded-3 p-3 text-center my-3"><div class="small text-muted">Nomor e-wallet tujuan</div><div class="fs-4 fw-bold"><?= esc($payment['payment_code']) ?></div></div>
        <?php else: ?>
            <div class="bg-light rounded-3 p-3 text-center my-3"><div class="small text-muted">Transfer ke rekening</div><div class="fs-5 fw-bold"><?= esc($payment['payment_code']) ?></div></div>
        <?php endif ?>
        <p class="small text-muted">Bayar sebelum <strong><?= tgl_id($payment['expired_at'], true) ?></strong>.</p>

        <form method="post" action="<?= site_url('customer/payments/' . $payment['payment_reference'] . '/simulate') ?>" class="d-grid gap-2">
            <?= csrf_field() ?>
            <button name="result" value="paid" class="btn btn-success py-2"><i class="bi bi-check-circle me-1"></i>Simulasikan Pembayaran Berhasil</button>
            <div class="row g-2">
                <div class="col"><button name="result" value="failed" class="btn btn-outline-danger w-100">Simulasi Gagal</button></div>
                <div class="col"><button name="result" value="expired" class="btn btn-outline-secondary w-100">Simulasi Kedaluwarsa</button></div>
            </div>
        </form>
        <a href="<?= site_url('customer/bookings/' . $payment['booking_code']) ?>" class="btn btn-link w-100 mt-2">Kembali ke pesanan</a>
    </div>
</div>
<?= $this->endSection() ?>
