<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Activity Logs<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="panel p-0 table-responsive"><table class="table table-sm table-hover mb-0">
    <thead class="table-light"><tr><th>Waktu</th><th>User</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead>
    <tbody><?php foreach ($logs as $l): ?><tr><td class="text-nowrap"><?= tgl_id($l['created_at'], true) ?></td><td><?= esc($l['name'] ?? '-') ?></td><td><code><?= esc($l['activity']) ?></code></td><td><?= esc($l['description']) ?></td><td><?= esc($l['ip_address']) ?></td></tr><?php endforeach ?></tbody>
</table></div>
<div class="mt-3"><?= $pager->links() ?></div>
<?= $this->endSection() ?>
