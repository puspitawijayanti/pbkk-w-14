<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Laporan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="panel mb-3">
    <div class="row g-2">
        <div class="col-md-4"><label class="form-label small">Acara</label>
            <select id="f-event" class="form-select form-select-sm"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>"><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label small">Dari tanggal</label><input type="date" id="f-from" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label small">Sampai tanggal</label><input type="date" id="f-to" class="form-control form-control-sm"></div>
    </div>
</div>
<div class="panel p-0 table-responsive"><table class="table mb-0">
    <thead class="table-light"><tr><th>Laporan</th><th class="text-end">Unduh</th></tr></thead>
    <tbody><?php foreach ($types as $k => $label): ?>
        <tr><td class="fw-semibold"><?= esc($label) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary rpt" data-t="<?= $k ?>" data-f="view" target="_blank" href="#"><i class="bi bi-eye"></i> Lihat</a>
                <a class="btn btn-sm btn-outline-danger rpt" data-t="<?= $k ?>" data-f="pdf" href="#"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a class="btn btn-sm btn-outline-success rpt" data-t="<?= $k ?>" data-f="xlsx" href="#"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            </td></tr>
    <?php endforeach ?></tbody>
</table></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const base = '<?= site_url('admin/reports/export') ?>';
function url(el) {
    const p = new URLSearchParams();
    ['event', 'from', 'to'].forEach(k => { const v = document.getElementById('f-' + k).value; if (v) p.set(k, v); });
    return base + '/' + el.dataset.t + '/' + el.dataset.f + '?' + p;
}
document.querySelectorAll('.rpt').forEach(a => a.addEventListener('click', () => { a.href = url(a); }));
</script>
<?= $this->endSection() ?>
