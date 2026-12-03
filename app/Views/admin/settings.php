<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Pengaturan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form method="post" action="<?= site_url('admin/settings') ?>" class="panel" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Nama aplikasi</label><input name="app_name" class="form-control" value="<?= old('app_name', $s['app_name']) ?>" required></div>
    <div class="mb-3"><label class="form-label">Email kontak</label><input type="email" name="contact_email" class="form-control" value="<?= old('contact_email', $s['contact_email']) ?>" required></div>
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Biaya admin per transaksi (Rp)</label><input type="number" min="0" name="admin_fee" class="form-control" value="<?= old('admin_fee', (int) $s['admin_fee']) ?>" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">Batas waktu pembayaran (menit)</label><input type="number" min="1" max="1440" name="payment_expiry_minutes" class="form-control" value="<?= old('payment_expiry_minutes', (int) $s['payment_expiry_minutes']) ?>" required></div>
    </div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="require_approval" id="ra" value="1" <?= $s['require_approval'] ? 'checked' : '' ?>><label class="form-check-label" for="ra">Acara organizer harus disetujui admin sebelum dipublikasikan</label></div>
    <button class="btn btn-primary">Simpan</button>
</form>
<?= $this->endSection() ?>
