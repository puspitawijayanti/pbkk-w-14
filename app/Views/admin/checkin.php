<?= $this->extend('layouts/admin') ?>
<?= $this->section('title') ?>Check-in &amp; Validasi QR<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php if (! $events): ?>
    <div class="panel text-center text-muted">Belum ada acara yang dapat Anda validasi.</div>
<?php else: ?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="panel mb-3">
            <label class="form-label fw-semibold">Acara</label>
            <select id="event" class="form-select mb-3" onchange="location='?event='+this.value">
                <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= (int) $selected === (int) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?> (<?= tgl_id($e['event_date']) ?>)</option><?php endforeach ?>
            </select>
            <div id="reader" class="mb-2"></div>
            <div class="d-flex gap-2 mb-2">
                <button class="btn btn-primary btn-sm" id="camBtn"><i class="bi bi-camera-video me-1"></i>Aktifkan Kamera</button>
                <small class="text-muted align-self-center">atau masukkan token manual:</small>
            </div>
            <form id="manual" class="input-group"><input id="token" class="form-control" placeholder="Token QR tiket" autocomplete="off"><button class="btn btn-outline-primary">Validasi</button></form>
        </div>
        <div class="panel">
            <h6 class="fw-bold">Rekap Kehadiran</h6>
            <div class="d-flex justify-content-between"><span>Sudah check-in</span><strong id="rc-checked"><?= $recap['checked'] ?></strong></div>
            <div class="d-flex justify-content-between"><span>Tiket terbit</span><strong id="rc-issued"><?= $recap['issued'] ?></strong></div>
            <div class="progress mt-2" style="height:8px"><div class="progress-bar bg-success" id="rc-bar" style="width:<?= $recap['issued'] ? round($recap['checked'] / $recap['issued'] * 100) : 0 ?>%"></div></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div id="result" class="panel mb-3 text-center text-muted"><i class="bi bi-qr-code-scan fs-1"></i><p class="mb-0">Hasil validasi akan tampil di sini.</p></div>
        <div class="panel p-0 table-responsive">
            <div class="p-3 pb-0"><h6 class="fw-bold">Riwayat Check-in Terakhir</h6></div>
            <table class="table table-sm mb-0" id="hist"><thead><tr><th>Waktu</th><th>Tiket</th><th>Peserta</th><th>Hasil</th><th>Petugas</th></tr></thead>
            <tbody><?php foreach ($history as $h): ?><tr><td><?= date('H:i:s', strtotime($h['checkin_time'])) ?></td><td><?= esc($h['ticket_code']) ?></td><td><?= esc($h['attendee_name']) ?></td><td><?= status_badge($h['status']) ?></td><td><?= esc($h['officer']) ?></td></tr><?php endforeach ?></tbody></table>
        </div>
    </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($events): ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
let csrfName = '<?= csrf_token() ?>', csrfHash = '<?= csrf_hash() ?>', busy = false, last = '', lastAt = 0;
const result = document.getElementById('result');

async function validateToken(token) {
    token = (token || '').trim();
    if (!token || busy || (token === last && Date.now() - lastAt < 4000)) return;
    busy = true; last = token; lastAt = Date.now();
    const body = new URLSearchParams({ token, event_id: document.getElementById('event').value, [csrfName]: csrfHash });
    try {
        const r = await fetch('<?= site_url('admin/checkin/validate') ?>', { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const j = await r.json();
        if (j.csrf) csrfHash = j.csrf;
        show(j);
    } catch (e) {
        result.className = 'panel mb-3 text-center scan-bad';
        result.innerHTML = '<i class="bi bi-wifi-off fs-1"></i><h5>Gagal menghubungi server</h5>';
    }
    busy = false;
}

function esc(s) { const d = document.createElement('div'); d.textContent = s ?? ''; return d.innerHTML; }

function show(j) {
    result.className = 'panel mb-3 text-center ' + (j.ok ? 'scan-ok' : 'scan-bad');
    let html = '<i class="bi ' + (j.ok ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger') + ' fs-1"></i><h4 class="fw-bold">' + esc(j.message) + '</h4>';
    if (j.ticket) html += '<div class="mt-2"><strong>' + esc(j.ticket.attendee) + '</strong><br>' + esc(j.ticket.category) + ' &middot; ' + esc(j.ticket.code) + '<br><span class="text-muted small">Booking ' + esc(j.ticket.booking) + '</span></div>';
    result.innerHTML = html;
    refreshRecap();
    setTimeout(() => location.reload(), 3500);
}

async function refreshRecap() {
    const r = await fetch('<?= site_url('admin/checkin/recap') ?>/' + document.getElementById('event').value);
    if (!r.ok) return;
    const j = await r.json();
    document.getElementById('rc-checked').textContent = j.checked;
    document.getElementById('rc-issued').textContent = j.issued;
    document.getElementById('rc-bar').style.width = (j.issued ? Math.round(j.checked / j.issued * 100) : 0) + '%';
}

document.getElementById('manual').addEventListener('submit', e => { e.preventDefault(); validateToken(document.getElementById('token').value); document.getElementById('token').value = ''; });

let scanner = null;
document.getElementById('camBtn').addEventListener('click', async function () {
    if (scanner) { await scanner.stop(); scanner = null; this.innerHTML = '<i class="bi bi-camera-video me-1"></i>Aktifkan Kamera'; return; }
    scanner = new Html5Qrcode('reader');
    try {
        await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, txt => validateToken(txt));
        this.innerHTML = '<i class="bi bi-stop-circle me-1"></i>Matikan Kamera';
    } catch (e) { scanner = null; alert('Kamera tidak dapat diakses. Gunakan input token manual.'); }
});
</script>
<?php endif ?>
<?= $this->endSection() ?>
