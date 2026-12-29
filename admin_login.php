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

    $admin = admin_key_matches($_POST['admin_key'] ?? null)
        ? db_one("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")
        : null;
    if ($admin) {
        log_in($admin);
        confirm_admin_key();
        // "#main" e zëvendëson çelësin në adresë, që të mos mbetet i dukshëm.
        redirect('admin/index.php#main');
    }
    sleep(1);
    $error = 'Linku nuk është i saktë ose është ndryshuar.';
} elseif (is_admin() && admin_key_confirmed()) {
    redirect('admin/index.php#main');
}

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
page_header('Hyrja e adminit');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Hyrja e adminit</h1>
        <?php show_errors($error !== '' ? [$error] : []); ?>
        <form method="post" action="admin_login.php#main" id="admin-form"<?= $error === '' ? ' data-auto="1"' : '' ?>>
            <?= csrf_field() ?>
            <label class="field">
                <span>Çelësi i adminit</span>
                <input type="text" id="admin-key" name="admin_key" autocomplete="off" autocapitalize="off" spellcheck="false" required>
                <small class="hint">Kur e hap linkun tënd të plotë, hyrja bëhet vetë.</small>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Hyr</button>
            </div>
        </form>
    </div>
</main>
<script src="admin/link.js"></script>
<?php page_footer(); ?>
