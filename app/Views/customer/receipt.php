<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Bukti Transaksi <?= esc($payment['payment_reference']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:#f1f5f9}.rc{max-width:560px;margin:2rem auto;background:#fff;border-radius:16px;padding:2rem}@media print{body{background:#fff}.rc{margin:0;box-shadow:none}.no-print{display:none}}</style></head>
<body><div class="rc shadow-sm">
    <h4 class="fw-bold text-primary mb-0">TIKETIN</h4><div class="text-muted small mb-3">Bukti Transaksi Pembayaran</div>
    <table class="table table-sm">
        <tr><td class="text-muted">Referensi</td><td><?= esc($payment['payment_reference']) ?></td></tr>
        <tr><td class="text-muted">Kode booking</td><td><?= esc($booking['booking_code']) ?></td></tr>
        <tr><td class="text-muted">Acara</td><td><?= esc($booking['event_name']) ?></td></tr>
        <tr><td class="text-muted">Pemesan</td><td><?= esc($booking['buyer_name']) ?> (<?= esc($booking['buyer_email']) ?>)</td></tr>
        <tr><td class="text-muted">Metode</td><td><?= esc(\App\Services\PaymentService::METHODS[$payment['payment_method']] ?? $payment['payment_method']) ?></td></tr>
        <tr><td class="text-muted">Dibayar pada</td><td><?= tgl_id($payment['paid_at'], true) ?></td></tr>
        <tr><td class="text-muted">Subtotal</td><td><?= rupiah($booking['subtotal']) ?></td></tr>
        <tr><td class="text-muted">Biaya admin</td><td><?= rupiah($booking['admin_fee']) ?></td></tr>
        <tr><td class="text-muted">Diskon</td><td><?= rupiah($booking['discount']) ?></td></tr>
        <tr class="fw-bold"><td>Total dibayar</td><td><?= rupiah($payment['amount']) ?></td></tr>
        <tr><td class="text-muted">Status</td><td><span class="badge text-bg-success">LUNAS</span></td></tr>
    </table>
    <button class="btn btn-primary no-print" onclick="print()">Cetak / Simpan PDF</button>
</div></body></html>
