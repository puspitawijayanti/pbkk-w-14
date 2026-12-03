<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc($event['event_name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$poster = poster_url($event['poster']);
$style  = $poster ? "background-image:linear-gradient(180deg,rgba(0,0,0,.1),rgba(0,0,0,.6)),url('{$poster}');background-size:cover;background-position:center" : 'background:' . poster_gradient((int) $event['id']);
$past   = $event['event_date'] < date('Y-m-d');
?>
<div class="container py-4">
    <?php if ($event['status'] !== 'published'): ?><div class="alert alert-warning">Pratinjau: acara ini berstatus <strong><?= esc($event['status']) ?></strong> dan belum tampil untuk publik.</div><?php endif ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="rounded-4 p-4 p-md-5 text-white mb-3 d-flex flex-column justify-content-end" style="min-height:280px;<?= $style ?>">
                <span class="badge text-bg-warning align-self-start mb-2"><?= esc($event['category_name']) ?></span>
                <h2 class="fw-bold mb-0"><?= esc($event['event_name']) ?></h2>
            </div>
            <div class="panel mb-3">
                <div class="row g-3">
                    <div class="col-md-4"><div class="small text-muted">Tanggal</div><div class="fw-semibold"><i class="bi bi-calendar-event text-primary me-1"></i><?= tgl_id($event['event_date']) ?></div></div>
                    <div class="col-md-4"><div class="small text-muted">Waktu</div><div class="fw-semibold"><i class="bi bi-clock text-primary me-1"></i><?= substr($event['start_time'], 0, 5) ?><?= $event['end_time'] ? ' - ' . substr($event['end_time'], 0, 5) : '' ?> WIB</div></div>
                    <div class="col-md-4"><div class="small text-muted">Lokasi</div><div class="fw-semibold"><i class="bi bi-geo-alt text-primary me-1"></i><?= esc($event['venue']) ?></div><div class="small text-muted"><?= esc($event['address']) ?></div></div>
                </div>
            </div>
            <div class="panel">
                <h5 class="section-title">Deskripsi</h5>
                <div style="white-space:pre-line"><?= esc($event['description'] ?: 'Belum ada deskripsi.') ?></div>
            </div>
        </div>

        <div class="col-lg-4">
            <form class="panel position-sticky" style="top:90px" method="get" action="<?= site_url('customer/checkout/' . $event['slug']) ?>" id="pick">
                <h5 class="section-title mb-3">Pilih Tiket</h5>
                <?php foreach ($tickets as $t):
                    $avail = \App\Models\TicketCategoryModel::available($t);
                    $sale  = \App\Models\TicketCategoryModel::onSale($t);
                    $max   = min((int) $t['max_per_order'], $avail);
                    $note  = $avail <= 0 ? 'Habis' : (($t['sale_start'] && $t['sale_start'] > date('Y-m-d H:i:s')) ? 'Belum dibuka' : (($t['sale_end'] && $t['sale_end'] < date('Y-m-d H:i:s')) ? 'Penjualan ditutup' : null));
                ?>
                    <div class="border rounded-3 p-3 mb-2 <?= $sale && ! $past ? '' : 'bg-light' ?>">
                        <div class="d-flex justify-content-between">
                            <div><div class="fw-semibold"><?= esc($t['ticket_name']) ?></div><div class="small text-muted">Sisa <?= $avail ?> &middot; maks <?= (int) $t['max_per_order'] ?>/pesanan</div></div>
                            <div class="text-end text-primary fw-bold"><?= rupiah($t['price']) ?></div>
                        </div>
                        <?php if ($sale && ! $past): ?>
                            <select name="qty[<?= $t['id'] ?>]" class="form-select form-select-sm mt-2 qty" data-price="<?= (float) $t['price'] ?>">
                                <?php for ($i = 0; $i <= $max; $i++): ?><option value="<?= $i ?>"><?= $i ?> tiket</option><?php endfor ?>
                            </select>
                        <?php else: ?>
                            <span class="badge text-bg-secondary mt-2"><?= $past ? 'Acara selesai' : esc($note ?? 'Tidak tersedia') ?></span>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
                <?php if (! $tickets): ?><p class="text-muted">Belum ada tiket yang dijual.</p><?php endif ?>

                <div class="d-flex justify-content-between my-3"><span class="text-muted">Subtotal</span><strong id="sub">Rp0</strong></div>
                <?php if (current_user()): ?>
                    <button class="btn btn-accent w-100 py-2" id="go" disabled>Lanjut ke Checkout</button>
                <?php else: ?>
                    <a class="btn btn-primary w-100 py-2" href="<?= site_url('login') ?>" onclick="">Masuk untuk Memesan</a>
                <?php endif ?>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
    const q = document.querySelectorAll('.qty'), sub = document.getElementById('sub'), go = document.getElementById('go');
    function calc() {
        let s = 0, n = 0;
        q.forEach(e => { s += e.value * e.dataset.price; n += +e.value; });
        sub.textContent = 'Rp' + s.toLocaleString('id-ID');
        if (go) go.disabled = n === 0;
    }
    q.forEach(e => e.addEventListener('change', calc));
    calc();
})();
</script>
<?= $this->endSection() ?>
