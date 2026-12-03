<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Data Users<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
    <form class="d-flex gap-2" method="get">
        <input name="q" value="<?= esc($_GET['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="Cari nama/email">
        <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua role</option>
            <?php foreach ($roles as $r): ?><option value="<?= $r['role_name'] ?>" <?= ($_GET['role'] ?? '') === $r['role_name'] ? 'selected' : '' ?>><?= $r['role_name'] ?></option><?php endforeach ?>
        </select>
        <button class="btn btn-sm btn-primary">Cari</button>
    </form>
    <a href="<?= site_url('admin/users/new') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Pengguna</a>
</div>
<div class="panel p-0 table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td class="fw-semibold"><?= esc($u['name']) ?></td><td><?= esc($u['email']) ?></td>
                <td><span class="badge text-bg-primary"><?= esc($u['role_name']) ?></span></td><td><?= status_badge($u['status']) ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit</a>
                    <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                        <form class="d-inline" method="post" action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-warning"><?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                        <form class="d-inline" method="post" action="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
