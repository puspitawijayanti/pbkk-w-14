<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?><?= $event ? 'Edit' : 'Tambah' ?> Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-8">
        <form method="post" enctype="multipart/form-data" action="<?= $event ? site_url('admin/events/' . $event['id']) : site_url('admin/events') ?>" class="panel">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8"><label class="form-label">Nama acara</label><input name="event_name" class="form-control" value="<?= old('event_name', $event['event_name'] ?? '') ?>" required></div>
                <div class="col-md-4"><label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int) old('category_id', $event['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?></select></div>
                <div class="col-md-4"><label class="form-label">Tanggal</label><input type="date" name="event_date" class="form-control" value="<?= old('event_date', $event['event_date'] ?? '') ?>" required></div>
                <div class="col-md-4"><label class="form-label">Mulai</label><input type="time" name="start_time" class="form-control" value="<?= old('start_time', isset($event['start_time']) ? substr($event['start_time'], 0, 5) : '') ?>" required></div>
                <div class="col-md-4"><label class="form-label">Selesai</label><input type="time" name="end_time" class="form-control" value="<?= old('end_time', isset($event['end_time']) ? substr($event['end_time'], 0, 5) : '') ?>"></div>
                <div class="col-md-6"><label class="form-label">Lokasi / venue</label><input name="venue" class="form-control" value="<?= old('venue', $event['venue'] ?? '') ?>" required></div>
                <div class="col-md-6"><label class="form-label">Alamat</label><input name="address" class="form-control" value="<?= old('address', $event['address'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="5" class="form-control"><?= old('description', $event['description'] ?? '') ?></textarea></div>
                <div class="col-md-6"><label class="form-label">Poster (JPG/PNG/WebP, maks 2 MB)</label><input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control">
                    <?php if (! empty($event['poster'])): ?><img src="<?= poster_url($event['poster']) ?>" class="mt-2 rounded" height="80" alt="poster"><?php endif ?></div>
                <?php if (! $event): ?>
                <div class="col-md-6"><label class="form-label">Status awal</label><select name="status" class="form-select"><option value="draft">Draft</option><option value="published">Publikasikan<?= has_role('organizer') && setting('require_approval') ? ' (menunggu persetujuan admin)' : '' ?></option></select></div>
                <?php endif ?>
            </div>
            <div class="mt-4"><button class="btn btn-primary">Simpan</button> <a class="btn btn-link" href="<?= site_url('admin/events') ?>">Batal</a></div>
        </form>
    </div>

    <?php if ($event): ?>
    <div class="col-lg-4">
        <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/status') ?>" class="panel mb-3">
            <?= csrf_field() ?><h6 class="fw-bold">Status Publikasi</h6>
            <p class="small mb-2">Saat ini: <?= status_badge($event['status']) ?></p>
            <select name="status" class="form-select mb-2">
                <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Arsipkan'] + (has_role('admin') ? ['pending' => 'Pending'] : []) as $k => $l): ?><option value="<?= $k ?>" <?= $event['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
            </select>
            <button class="btn btn-outline-primary w-100">Ubah Status</button>
            <?php if ($event['status'] === 'pending' && has_role('admin')): ?><div class="small text-warning mt-2">Menunggu persetujuan: pilih Published untuk menyetujui.</div><?php endif ?>
        </form>
        <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers') ?>" class="panel">
            <?= csrf_field() ?><h6 class="fw-bold">Petugas Tiket</h6>
            <?php foreach ($officers as $o): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="officers[]" value="<?= $o['id'] ?>" id="o<?= $o['id'] ?>" <?= in_array((int) $o['id'], array_map('intval', $assigned), true) ? 'checked' : '' ?>><label class="form-check-label" for="o<?= $o['id'] ?>"><?= esc($o['name']) ?> <span class="text-muted small"><?= esc($o['email']) ?></span></label></div>
            <?php endforeach ?>
            <?php if (! $officers): ?><p class="small text-muted">Belum ada akun petugas.</p><?php endif ?>
            <button class="btn btn-outline-primary w-100 mt-3">Simpan Petugas</button>
        </form>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
