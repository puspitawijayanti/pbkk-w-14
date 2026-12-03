<?php
$errors = session()->getFlashdata('errors');
$flash  = ['success' => 'success', 'error' => 'danger', 'info' => 'info'];
?>
<?php if (session()->getFlashdata('success') || session()->getFlashdata('error') || session()->getFlashdata('info') || $errors): ?>
<div class="container mt-3">
    <?php foreach ($flash as $k => $cls): if ($m = session()->getFlashdata($k)): ?>
        <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert"><?= esc($m) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; endforeach ?>
    <?php if ($dev = session()->getFlashdata('dev_link')): ?>
        <div class="alert alert-warning">Mode development (email nonaktif). Tautan reset: <a href="<?= esc($dev) ?>"><?= esc($dev) ?></a></div>
    <?php endif ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ((array) $errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>
</div>
<?php endif ?>
