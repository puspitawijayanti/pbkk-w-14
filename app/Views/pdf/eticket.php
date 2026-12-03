<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
    @page { margin: 24px; }
    body { font-family: Helvetica, Arial, sans-serif; color: #0f172a; font-size: 12px; }
    .page { page-break-after: always; border: 2px solid #123B72; border-radius: 12px; overflow: hidden; }
    .page:last-child { page-break-after: auto; }
    .head { background: #123B72; color: #fff; padding: 14px 18px; }
    .head h1 { margin: 0; font-size: 20px; letter-spacing: 1px; }
    .head small { color: #cbd5e1; }
    .body { padding: 18px; }
    .event { font-size: 18px; font-weight: bold; color: #123B72; margin: 0 0 8px; }
    table.info { width: 100%; border-collapse: collapse; }
    table.info td { padding: 5px 0; vertical-align: top; }
    table.info td.l { color: #64748b; width: 38%; }
    .qr { text-align: center; padding: 14px 0 6px; border-top: 2px dashed #94a3b8; margin-top: 12px; }
    .qr img { width: 170px; height: 170px; }
    .status { display: inline-block; padding: 3px 12px; border-radius: 10px; background: #dcfce7; color: #166534; font-weight: bold; }
    .status.used { background: #e2e8f0; color: #334155; }
    .foot { text-align: center; color: #64748b; font-size: 10px; padding-bottom: 12px; }
</style></head>
<body>
<?php foreach ($tickets as $t): ?>
    <div class="page">
        <div class="head"><h1>TIKETIN</h1><small>E-Ticket &bull; <?= esc($t['ticket_name']) ?></small></div>
        <div class="body">
            <p class="event"><?= esc($t['event_name']) ?></p>
            <table class="info">
                <tr><td class="l">Nomor tiket</td><td><strong><?= esc($t['ticket_code']) ?></strong></td></tr>
                <tr><td class="l">Nomor booking</td><td><?= esc($t['booking_code']) ?></td></tr>
                <tr><td class="l">Nama peserta</td><td><?= esc($t['attendee_name']) ?></td></tr>
                <tr><td class="l">Tanggal &amp; waktu</td><td><?= tgl_id($t['event_date']) ?>, <?= substr($t['start_time'], 0, 5) ?> WIB</td></tr>
                <tr><td class="l">Lokasi</td><td><?= esc($t['venue']) ?><br><?= esc($t['address']) ?></td></tr>
                <tr><td class="l">Kategori tiket</td><td><?= esc($t['ticket_name']) ?></td></tr>
                <tr><td class="l">Status</td><td><span class="status <?= $t['status'] === 'Used' ? 'used' : '' ?>"><?= $t['status'] === 'Used' ? 'SUDAH DIGUNAKAN' : strtoupper($t['status']) ?></span></td></tr>
            </table>
            <div class="qr"><img src="<?= qr_data_uri($t['qr_token'], 340) ?>"><br>Tunjukkan QR Code ini kepada petugas</div>
        </div>
        <div class="foot">Satu tiket berlaku untuk satu peserta dan satu kali check-in.</div>
    </div>
<?php endforeach ?>
</body></html>
