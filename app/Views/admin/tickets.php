<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Tiket: <?= esc($event['event_name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $dt = fn ($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : ''; ?>
<a href="<?= site_url('admin/events') ?>" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke acara</a>
<div class="row g-3 mt-1">
    <div class="col-lg-4">
        <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/tickets') ?>" class="panel">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <h6 class="fw-bold"><?= $edit ? 'Edit' : 'Tambah' ?> Kategori Tiket</h6>
            <div class="mb-2"><label class="form-label">Nama (Early Bird / Regular / VIP)</label><input name="ticket_name" class="form-control" value="<?= old('ticket_name', $edit['ticket_name'] ?? '') ?>" required></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Harga (Rp)</label><input type="number" min="0" step="1000" name="price" class="form-control" value="<?= old('price', isset($edit['price']) ? (int) $edit['price'] : '') ?>" required></div>
                <div class="col-6"><label class="form-label">Kuota</label><input type="number" min="1" name="quota" class="form-control" value="<?= old('quota', $edit['quota'] ?? '') ?>" required></div>
            </div>
            <div class="mb-2"><label class="form-label">Maks. beli per pesanan</label><input type="number" min="1" max="50" name="max_per_order" class="form-control" value="<?= old('max_per_order', $edit['max_per_order'] ?? 5) ?>" required></div>
            <div class="mb-2"><label class="form-label">Mulai penjualan</label><input type="datetime-local" name="sale_start" class="form-control" value="<?= old('sale_start', $dt($edit['sale_start'] ?? null)) ?>"></div>
            <div class="mb-2"><label class="form-label">Akhir penjualan</label><input type="datetime-local" name="sale_end" class="form-control" value="<?= old('sale_end', $dt($edit['sale_end'] ?? null)) ?>"></div>
            <div class="mb-3"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach (['active', 'inactive'] as $s): ?><option <?= old('status', $edit['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></div>
            <button class="btn btn-primary">Simpan</button>
            <?php if ($edit): ?><a class="btn btn-link" href="<?= site_url('admin/events/' . $event['id'] . '/tickets') ?>">Batal</a><?php endif ?>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="panel p-0 table-responsive">
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Tiket</th><th class="text-end">Harga</th><th class="text-center">Kuota</th><th class="text-center">Terjual</th><th class="text-center">Reserved</th><th class="text-center">Sisa</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($t['ticket_name']) ?><div class="small text-muted fw-normal"><?= $t['sale_start'] ? tgl_id($t['sale_start'], true) : '-' ?> &rarr; <?= $t['sale_end'] ? tgl_id($t['sale_end'], true) : '-' ?></div></td>
                        <td class="text-end"><?= rupiah($t['price']) ?></td><td class="text-center"><?= $t['quota'] ?></td><td class="text-center"><?= $t['sold_qty'] ?></td><td class="text-center"><?= $t['reserved_qty'] ?></td>
                        <td class="text-center fw-bold"><?= \App\Models\TicketCategoryModel::available($t) ?></td><td><?= status_badge($t['status']) ?></td>
                        <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $t['id'] ?>">Edit</a>
                            <form class="d-inline" method="post" action="<?= site_url('admin/events/' . $event['id'] . '/tickets/' . $t['id'] . '/delete') ?>" onsubmit="return confirm('Hapus kategori tiket?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
                    </tr>
                <?php endforeach ?>
                <?php if (! $tickets): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada kategori tiket.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
        <div class="small text-muted mt-2">Sisa = Kuota &minus; Reserved &minus; Terjual</div>
    </div>
</div>
<?= $this->endSection() ?>
