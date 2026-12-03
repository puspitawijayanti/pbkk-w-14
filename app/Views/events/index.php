<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Daftar Event<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <h3 class="section-title mb-3">Jelajahi Event</h3>
    <form method="get" class="panel mb-4">
        <div class="row g-2">
            <div class="col-md-4"><input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control" placeholder="Cari nama event / lokasi"></div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $filters['category'] === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="date" value="<?= esc($filters['date']) ?>" class="form-control" title="Mulai tanggal"></div>
            <div class="col-md-2">
                <select name="sort" class="form-select">
                    <option value="">Tanggal terdekat</option>
                    <option value="price" <?= $filters['sort'] === 'price' ? 'selected' : '' ?>>Harga terendah</option>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                </select>
            </div>
            <div class="col-md-1 d-grid"><button class="btn btn-primary"><i class="bi bi-search"></i></button></div>
        </div>
    </form>

    <div class="row g-3">
        <?php foreach ($events as $e): ?><div class="col-sm-6 col-lg-4"><?= view('events/_card', ['e' => $e]) ?></div><?php endforeach ?>
        <?php if (! $events): ?><div class="col-12"><div class="panel text-center text-muted py-5"><i class="bi bi-calendar-x fs-1 d-block mb-2"></i>Tidak ada event yang cocok dengan pencarian Anda.</div></div><?php endif ?>
    </div>
    <div class="mt-4"><?= $pager->links() ?></div>
</div>
<?= $this->endSection() ?>
