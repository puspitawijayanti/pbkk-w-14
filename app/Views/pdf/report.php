<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #0f172a; }
    h1 { font-size: 16px; color: #123B72; margin: 0; }
    .sub { color: #64748b; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #123B72; color: #fff; text-align: left; padding: 5px; }
    td { border-bottom: 1px solid #e2e8f0; padding: 4px 5px; }
    tr:nth-child(even) td { background: #f8fafc; }
</style></head>
<body>
    <h1>TIKETIN &mdash; <?= esc($title) ?></h1>
    <div class="sub">Periode: <?= esc($periode) ?> &middot; Dicetak: <?= date('d/m/Y H:i') ?> &middot; Total baris: <?= count($rows) ?></div>
    <table>
        <thead><tr><?php foreach ($headers as $h): ?><th><?= esc($h) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><?php foreach ($r as $c): ?><td><?= is_float($c) ? rupiah($c) : esc((string) $c) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
        <?php if (! $rows): ?><tr><td colspan="<?= count($headers) ?>">Tidak ada data.</td></tr><?php endif ?>
        </tbody>
    </table>
</body></html>
