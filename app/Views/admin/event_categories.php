<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Kategori Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <form method="post" action="<?= site_url('admin/event-categories') ?>" class="panel">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <h6 class="fw-bold"><?= $edit ? 'Edit' : 'Tambah' ?> Kategori</h6>
            <div class="mb-3"><label class="form-label">Nama</label><input name="category_name" class="form-control" value="<?= old('category_name', $edit['category_name'] ?? '') ?>" required></div>
            <div class="mb-3"><label class="form-label">Deskripsi</label><input name="description" class="form-control" value="<?= old('description', $edit['description'] ?? '') ?>"></div>
            <button class="btn btn-primary">Simpan</button>
            <?php if ($edit): ?><a class="btn btn-link" href="<?= site_url('admin/event-categories') ?>">Batal</a><?php endif ?>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="panel p-0 table-responsive"><table class="table mb-0">
            <thead class="table-light"><tr><th>Kategori</th><th>Deskripsi</th><th class="text-end">Aksi</th></tr></thead>
            <tbody><?php foreach ($categories as $c): ?>
                <tr><td class="fw-semibold"><?= esc($c['category_name']) ?></td><td><?= esc($c['description']) ?></td>
                    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $c['id'] ?>">Edit</a>
                        <form class="d-inline" method="post" action="<?= site_url('admin/event-categories/' . $c['id'] . '/delete') ?>" onsubmit="return confirm('Hapus kategori?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            <?php endforeach ?></tbody>
        </table></div>
    </div>
</div>
<?= $this->endSection() ?>
