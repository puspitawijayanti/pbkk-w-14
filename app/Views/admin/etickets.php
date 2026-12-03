<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>E-Tickets<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form class="d-flex gap-2 mb-3" method="get">
    <input name="q" value="<?= esc($_GET['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="Kode tiket / peserta / booking">
    <select name="status" class="form-select form-select-sm" style="max-width:160px" onchange="this.form.submit()"><option value="">Semua</option>
        <?php foreach (['Valid', 'Used', 'Cancelled'] as $s): ?><option <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
    <button class="btn btn-sm btn-primary">Cari</button>
</form>
<div class="panel p-0 table-responsive"><table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>Kode Tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Booking</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($tickets as $t): ?>
        <tr><td class="fw-semibold"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['event_name']) ?></td><td><?= esc($t['ticket_name']) ?></td><td><?= esc($t['booking_code']) ?></td><td><?= status_badge($t['status']) ?></td>
            <td class="text-end"><?php if ($t['status'] === 'Valid'): ?><form method="post" action="<?= site_url('admin/e-tickets/' . $t['id'] . '/cancel') ?>" onsubmit="return confirm('Batalkan tiket ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Batalkan</button></form><?php endif ?></td></tr>
    <?php endforeach ?>
    <?php if (! $tickets): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif ?></tbody>
</table></div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
