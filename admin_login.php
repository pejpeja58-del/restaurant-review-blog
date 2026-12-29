<?php
// Hyrja e adminit në hosting. Hapet me linkun e fshehtë: admin_login.php#ÇELËSI
require __DIR__ . '/includes/app.php';

if (!is_hosted()) {
    redirect('login.php');
}
if (is_admin()) {
    redirect(admin_key_confirmed() ? 'admin/index.php' : 'admin_key.php');
}

$errors = [];
$email = '';

if (is_post()) {
    verify_csrf();

    $email = mb_strtolower(post_text('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $subject = 'admin:' . $email;

    // Provat numërohen vetëm kur çelësi është i saktë, që një i huaj të mos e bllokojë dot adminin.
    if (!admin_key_matches($_POST['admin_key'] ?? null)) {
        sleep(1);
        $errors[] = 'Hyrja dështoi. Hape faqen me linkun tënd të adminit dhe kontrollo të dhënat.';
    } elseif (too_many_attempts($subject)) {
        $errors[] = 'Shumë prova të gabuara. Provo përsëri pas 15 minutash.';
    } else {
        $user = db_one("SELECT id, name, password FROM users WHERE email = ? AND role = 'admin'", [$email]);
        if ($user && password_verify($password, $user['password'])) {
            clear_attempts($subject);
            log_in($user);
            confirm_admin_key();
            // "#main" e zëvendëson çelësin në adresë, që të mos mbetet i dukshëm.
            redirect('admin/index.php#main');
        }
        record_attempt($subject);
        sleep(1);
        $errors[] = 'Hyrja dështoi. Hape faqen me linkun tënd të adminit dhe kontrollo të dhënat.';
    }
}

header('X-Robots-Tag: noindex, nofollow');
page_header('Hyrja e adminit');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Hyrja e adminit</h1>
        <?php show_errors($errors); ?>
        <form method="post">
            <?= csrf_field() ?>
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="username" required>
            </label>
            <label class="field">
                <span>Fjalëkalimi</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <div id="admin-key-row">
                <label class="field">
                    <span>Çelësi i adminit</span>
                    <input type="text" id="admin-key" name="admin_key" autocomplete="off" autocapitalize="off" spellcheck="false">
                    <small class="hint">Plotësohet vetë kur e hap faqen me linkun tënd.</small>
                </label>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Hyr</button>
            </div>
        </form>
    </div>
</main>
<script src="admin/link.js"></script>
<?php page_footer(); ?>
