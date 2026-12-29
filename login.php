<?php
require __DIR__ . '/includes/app.php';

$next = safe_next(post_text('next') ?: query_text('next'));

if (current_user()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$email = '';

if (is_post()) {
    verify_csrf();

    $email = mb_strtolower(post_text('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $blocked = too_many_attempts('login:' . $email);
    $user = $blocked ? null : db_one('SELECT id, name, password, role FROM users WHERE email = ?', [$email]);

    $valid = $user && password_verify($password, $user['password']);

    // Në hosting admini kyçet vetëm nga linku i tij (admin_login.php).
    if ($valid && !(is_hosted() && $user['role'] === 'admin')) {
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            db_run('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        clear_attempts('login:' . $email);
        log_in($user);
        flash('Mirë se erdhe, ' . $user['name'] . '!');
        redirect($next !== '' ? $next : ($user['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
    }

    // Pritje e shkurtër që provat e njëpasnjëshme të fjalëkalimit të jenë më të ngadalta.
    sleep(1);
    if ($blocked) {
        $errors[] = 'Shumë prova të gabuara. Provo përsëri pas 15 minutash.';
    } else {
        record_attempt('login:' . $email);
        $errors[] = 'Email-i ose fjalëkalimi është i gabuar.';
    }
}

page_header('Hyr', 'login');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Hyr në llogari</h1>
        <?php show_errors($errors); ?>
        <form method="post" action="login.php">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="email" required>
            </label>
            <label class="field">
                <span>Fjalëkalimi</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Hyr</button>
            </div>
            <p class="hint">Vlejnë <a href="kushtet.php">Kushtet e përdorimit</a>,
               <a href="privatesia.php">Politika e privatësisë</a> dhe <a href="cookies.php">Cookies</a>.</p>
        </form>
        <p class="form-foot">Nuk ke llogari? <a href="register.php<?= $next !== '' ? '?next=' . e(rawurlencode($next)) : '' ?>">Regjistrohu falas</a></p>
    </div>
</main>
<?php page_footer(); ?>
