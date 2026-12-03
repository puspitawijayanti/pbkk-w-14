<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Events<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2" method="get">
        <input name="q" value="<?= esc($_GET['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="Cari acara">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (['draft', 'pending', 'published', 'archived'] as $s): ?><option <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?>
        </select>
        <button class="btn btn-sm btn-primary">Cari</button>
    </form>
    <a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Acara</a>
</div>
<div class="panel p-0 table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Acara</th><th>Tanggal</th><?php if (has_role('admin')): ?><th>Organizer</th><?php endif ?><th>Tiket Tersedia</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($events as $e): ?>
            <tr>
                <td><div class="fw-semibold"><?= esc($e['event_name']) ?></div><div class="small text-muted"><?= esc($e['category_name']) ?> &middot; <?= esc($e['venue']) ?></div></td>
                <td><?= tgl_id($e['event_date']) ?></td>
                <?php if (has_role('admin')): ?><td><?= esc($e['organizer_name']) ?></td><?php endif ?>
                <td><?= (int) $e['available'] ?></td>
                <td><?= status_badge($e['status']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('events/' . $e['slug']) ?>" target="_blank" title="Lihat"><i class="bi bi-eye"></i></a>
                    <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/events/' . $e['id'] . '/tickets') ?>">Tiket</a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>">Edit</a>
                    <form class="d-inline" method="post" action="<?= site_url('admin/events/' . $e['id'] . '/delete') ?>" onsubmit="return confirm('Hapus / arsipkan acara ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        <?php endforeach ?>
        <?php if (! $events): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada acara.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
