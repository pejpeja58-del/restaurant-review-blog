<?php
// Linku i drejtpërdrejtë i adminit: admin_login.php#ÇELËSI
// Kush e ka linkun e plotë, hyn si admin pa email dhe pa fjalëkalim.
require __DIR__ . '/includes/app.php';

if (!is_hosted()) {
    redirect('login.php');
}

$error = '';

if (is_post()) {
    verify_csrf();

    // Kufiri vlen vetëm për ADMIN_KEY, që mund ta ketë zgjedhur njeriu. Linku i krijuar te paneli
    // nuk gjendet me prova, prandaj një sulm nuk e lë dot adminin jashtë.
    $limited = too_many_attempts('admin-key', MAX_KEY_ATTEMPTS);
    $hash = admin_secret_hash($_POST['admin_key'] ?? null, !$limited);
    $adminId = $hash !== null ? (int) db_value("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1") : 0;
    if ($adminId > 0) {
        log_in($adminId);
        confirm_admin($hash);
        log_admin_event('login');
        // "#main" e zëvendëson çelësin në adresë, që të mos mbetet i dukshëm.
        redirect('admin/index.php#main');
    }
    if (!$limited) {
        record_attempt('admin-key');
        log_admin_event('failed');
    }
    $error = 'Linku nuk është i saktë ose është ndryshuar.';
} elseif (is_admin()) {
    redirect('admin/index.php#main');
}

header('X-Robots-Tag: noindex, nofollow');
page_header('Hyrja e adminit');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Hyrja e adminit</h1>
        <p class="muted">Hape linkun tënd të adminit dhe hyrja bëhet vetë. Nëse ishe i kyçur, hyrja ka skaduar.</p>
        <?php show_errors($error !== '' ? [$error] : []); ?>
        <form method="post" action="admin_login.php#main" id="admin-form"<?= $error === '' ? ' data-auto="1"' : '' ?>>
            <?= csrf_field() ?>
            <label class="field">
                <span>Çelësi i adminit</span>
                <input type="text" id="admin-key" name="admin_key" maxlength="300" autocomplete="off" autocapitalize="off" spellcheck="false" required>
                <small class="hint">Pjesa e linkut pas shenjës #.</small>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Hyr</button>
            </div>
        </form>
    </div>
</main>
<script src="<?= e(asset('admin/link.js')) ?>"></script>
<?php page_footer(); ?>
