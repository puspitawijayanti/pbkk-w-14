<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Dashboard <?= has_role('admin') ? 'Admin' : 'Organizer' ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <?php
    $tiles = [
        ['Total Acara', $stats['events'], 'bi-calendar-event', '#2563EB'],
        ['Tiket Terjual', $stats['sold'] . ' / ' . $stats['quota'], 'bi-ticket-perforated', '#16a34a'],
        ['Tiket Tersedia', $stats['available'], 'bi-box-seam', '#0ea5e9'],
        ['Transaksi', $stats['trx'], 'bi-receipt', '#F59E0B'],
        ['Pendapatan', rupiah($stats['revenue']), 'bi-cash-stack', '#123B72'],
        ['Check-in', $stats['checked'] . ' / ' . $stats['issued'], 'bi-qr-code-scan', '#7c3aed'],
    ];
    foreach ($tiles as [$l, $v, $i, $c]): ?>
        <div class="col-6 col-xl-2"><div class="stat-tile"><div class="ico mb-2" style="background:<?= $c ?>"><i class="bi <?= $i ?>"></i></div><div class="val"><?= $v ?></div><div class="lbl"><?= $l ?></div></div></div>
    <?php endforeach ?>
</div>

<div class="row g-3">
    <div class="col-lg-8"><div class="panel"><h6 class="fw-bold">Penjualan 14 Hari Terakhir</h6><canvas id="chart" height="110"></canvas></div></div>
    <div class="col-lg-4">
        <div class="panel h-100">
            <h6 class="fw-bold">Acara Populer</h6>
            <?php foreach ($popular as $p): $pct = $p['quota'] ? round($p['sold'] / $p['quota'] * 100) : 0; ?>
                <div class="mb-3"><div class="d-flex justify-content-between small"><span class="fw-semibold"><?= esc($p['event_name']) ?></span><span><?= (int) $p['sold'] ?>/<?= (int) $p['quota'] ?></span></div>
                    <div class="progress" style="height:6px"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div></div>
            <?php endforeach ?>
            <?php if (! $popular): ?><p class="text-muted small mb-0">Belum ada data.</p><?php endif ?>
        </div>
    </div>
    <div class="col-12">
        <div class="panel">
            <div class="d-flex justify-content-between"><h6 class="fw-bold">Transaksi Terbaru</h6><a class="small" href="<?= site_url('admin/bookings') ?>">Lihat semua</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($latest as $b): ?>
                    <tr><td><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td><td><?= esc($b['buyer_name']) ?></td><td><?= esc($b['event_name']) ?></td><td class="text-end"><?= rupiah($b['total_amount']) ?></td><td><?= status_badge($b['status']) ?></td></tr>
                <?php endforeach ?></tbody>
            </table></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const s = <?= json_encode($series) ?>;
new Chart(document.getElementById('chart'), {
    data: {
        labels: Object.keys(s).map(d => d.slice(5)),
        datasets: [
            { type: 'bar', label: 'Pendapatan (Rp)', data: Object.values(s).map(v => v.revenue), backgroundColor: '#2563EB', yAxisID: 'y' },
            { type: 'line', label: 'Tiket', data: Object.values(s).map(v => v.tickets), borderColor: '#F59E0B', tension: .3, yAxisID: 'y1' }
        ]
    },
    options: { scales: { y: { beginAtZero: true }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } } } }
});
</script>
<?= $this->endSection() ?>
