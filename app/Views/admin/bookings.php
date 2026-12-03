<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Bookings<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form class="d-flex gap-2 mb-3" method="get">
    <input name="q" value="<?= esc($_GET['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="Kode / pemesan / acara">
    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Semua status</option>
        <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'] as $s): ?><option <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
    <button class="btn btn-sm btn-primary">Cari</button>
</form>
<div class="panel p-0 table-responsive"><table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th>Tanggal</th><th class="text-end">Total</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($bookings as $b): ?>
        <tr><td><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>" class="fw-semibold"><?= esc($b['booking_code']) ?></a></td><td><?= esc($b['buyer_name']) ?><div class="small text-muted"><?= esc($b['buyer_email']) ?></div></td>
            <td><?= esc($b['event_name']) ?></td><td><?= tgl_id($b['booking_date'], true) ?></td><td class="text-end"><?= rupiah($b['total_amount']) ?></td><td><?= status_badge($b['status']) ?></td></tr>
    <?php endforeach ?>
    <?php if (! $bookings): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif ?></tbody>
</table></div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
