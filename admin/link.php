<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$link = is_hosted()
    ? 'https://' . $_SERVER['HTTP_HOST'] . '/admin_login.php#' . rawurlencode(config('admin_key'))
    : '';

header('Cache-Control: no-store');
admin_header('Linku i hyrjes', 'link');
?>
<div class="panel medium">
    <h1>Linku i hyrjes së adminit</h1>
    <?php if ($link === ''): ?>
        <p>Në kompjuterin lokal hyhet nga faqja e zakonshme e hyrjes.</p>
    <?php else: ?>
        <p>Admini kyçet vetëm nga ky link, me email dhe fjalëkalim. Ruaje dhe mos ia jep askujt.</p>
        <label class="field">
            <span>Linku yt</span>
            <input type="password" id="admin-link" value="<?= e($link) ?>" autocomplete="off" readonly>
        </label>
        <div class="form-actions">
            <button type="button" class="btn btn-primary" id="copy-link">Kopjo linkun</button>
        </div>
        <p class="hint">Nëse linku bie në duar të huaja, ndryshoje ADMIN_KEY te Wasmer: linku i vjetër pushon së punuari.</p>
    <?php endif; ?>
</div>
<script src="link.js"></script>
<?php admin_footer(); ?>
