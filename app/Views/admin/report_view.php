<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between mb-3"><div class="text-muted small">Periode: <?= esc($periode) ?> &middot; <?= count($rows) ?> baris</div>
    <a href="<?= site_url('admin/reports') ?>" class="btn btn-sm btn-outline-primary">Kembali</a></div>
<div class="panel p-0 table-responsive"><table class="table table-sm table-hover mb-0 dt">
    <thead class="table-light"><tr><?php foreach ($headers as $h): ?><th><?= esc($h) ?></th><?php endforeach ?></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><?php foreach ($r as $c): ?><td><?= is_float($c) ? rupiah($c) : esc((string) $c) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody>
</table></div>
<?= $this->endSection() ?>
