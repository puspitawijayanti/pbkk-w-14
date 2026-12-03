<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?><?= $user ? 'Edit' : 'Tambah' ?> Pengguna<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form method="post" action="<?= $user ? site_url('admin/users/' . $user['id']) : site_url('admin/users') ?>" class="panel" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Nama</label><input name="name" class="form-control" value="<?= old('name', $user['name'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= old('email', $user['email'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">No. HP</label><input name="phone" class="form-control" value="<?= old('phone', $user['phone'] ?? '') ?>"></div>
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Role</label>
            <select name="role_id" class="form-select"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (int) old('role_id', $user['role_id'] ?? 4) === (int) $r['id'] ? 'selected' : '' ?>><?= $r['role_name'] ?></option><?php endforeach ?></select></div>
        <div class="col-md-6 mb-3"><label class="form-label">Status</label>
            <select name="status" class="form-select"><?php foreach (['active', 'inactive'] as $s): ?><option <?= old('status', $user['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></div>
    </div>
    <div class="mb-3"><label class="form-label">Password <?= $user ? '<span class="text-muted">(kosongkan bila tidak diubah)</span>' : '' ?></label><input type="password" name="password" class="form-control" minlength="8" <?= $user ? '' : 'required' ?>></div>
    <button class="btn btn-primary">Simpan</button> <a class="btn btn-link" href="<?= site_url('admin/users') ?>">Batal</a>
</form>
<?= $this->endSection() ?>
