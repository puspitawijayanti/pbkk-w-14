<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Payments<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form class="d-flex gap-2 mb-3" method="get">
    <select name="status" class="form-select form-select-sm" style="max-width:200px" onchange="this.form.submit()"><option value="">Semua status</option>
        <?php foreach (['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'] as $s): ?><option <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
</form>
<div class="panel p-0 table-responsive"><table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>Referensi</th><th>Booking</th><th>Acara</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Dibayar</th><th></th></tr></thead>
    <tbody><?php foreach ($payments as $p): ?>
        <tr><td class="fw-semibold"><?= esc($p['payment_reference']) ?></td><td><a href="<?= site_url('admin/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a></td><td><?= esc($p['event_name']) ?></td>
            <td><?= esc(\App\Services\PaymentService::METHODS[$p['payment_method']] ?? $p['payment_method']) ?></td><td class="text-end"><?= rupiah($p['amount']) ?></td><td><?= status_badge($p['payment_status']) ?></td><td><?= tgl_id($p['paid_at'], true) ?></td>
            <td class="text-end"><?php if ($p['payment_status'] === 'Pending'): ?><form method="post" action="<?= site_url('admin/payments/' . $p['id'] . '/confirm') ?>" onsubmit="return confirm('Konfirmasi manual?')"><?= csrf_field() ?><button class="btn btn-sm btn-success">Konfirmasi</button></form><?php endif ?></td></tr>
    <?php endforeach ?>
    <?php if (! $payments): ?><tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif ?></tbody>
</table></div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
