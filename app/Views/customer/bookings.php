<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pesanan Saya<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="section-title mb-0">Riwayat Pemesanan</h3>
        <div class="d-flex gap-2 flex-wrap">
            <a class="cat-chip <?= ! $status ? 'active' : '' ?>" href="?">Semua</a>
            <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled'] as $s): ?><a class="cat-chip <?= $status === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= $s ?></a><?php endforeach ?>
        </div>
    </div>
    <div class="panel p-0 table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Kode</th><th>Acara</th><th>Tanggal Pesan</th><th class="text-end">Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($b['booking_code']) ?></td>
                    <td><?= esc($b['event_name']) ?><div class="small text-muted"><?= tgl_id($b['event_date']) ?></div></td>
                    <td><?= tgl_id($b['booking_date'], true) ?></td>
                    <td class="text-end"><?= rupiah($b['total_amount']) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Detail</a></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $bookings): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada pesanan.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links() ?></div>
</div>
<?= $this->endSection() ?>
