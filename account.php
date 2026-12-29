<?php
// Llogaria ime: ndërrimi i fjalëkalimit dhe fshirja e llogarisë.
require __DIR__ . '/includes/app.php';

$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin/index.php');
}

$errors = ['password' => [], 'delete' => []];
$subject = 'account:' . $user['id'];

if (is_post()) {
    verify_csrf();

    $action = post_text('action') === 'delete' ? 'delete' : 'password';
    $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';

    // Fjalëkalimi i tanishëm kërkohet gjithmonë, që një telefon i lënë hapur të mos mjaftojë.
    if (too_many_attempts($subject)) {
        $errors[$action][] = 'Shumë prova të gabuara. Provo përsëri pas 15 minutash.';
    } elseif (!password_matches($current, (string) db_value('SELECT password FROM users WHERE id = ?', [$user['id']]))) {
        record_attempt($subject);
        $errors[$action][] = 'Fjalëkalimi i tanishëm nuk është i saktë.';
    } elseif ($action === 'delete') {
        clear_attempts($subject);
        // Vlerësimet fshihen bashkë me llogarinë (ON DELETE CASCADE).
        db_run("DELETE FROM users WHERE id = ? AND role = 'user'", [$user['id']]);
        log_out();
        start_app_session();
        flash('Llogaria dhe vlerësimet e tua u fshinë përgjithmonë.');
        redirect('index.php');
    } else {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        $problem = $password === $current
            ? 'Fjalëkalimi i ri duhet të jetë tjetër nga i tanishmi.'
            : password_problem($password, $confirm, $user['email'], $user['name']);
        if ($problem !== null) {
            $errors['password'][] = $problem;
        } else {
            clear_attempts($subject);
            db_run('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            log_in((int) $user['id']);
            flash('Fjalëkalimi u ndryshua. Pajisjet tjera u nxorën nga llogaria.');
            redirect('account.php');
        }
    }
}

page_header('Llogaria ime', 'account');
?>
<main id="main" class="wrap auth page">
    <header class="page-intro">
        <h1>Llogaria ime</h1>
        <p><?= e($user['name']) ?> · <?= e($user['email']) ?><br>
           Regjistruar më <?= e(format_date($user['created_at'])) ?></p>
    </header>

    <section class="panel" aria-labelledby="password-title">
        <h2 class="panel-title" id="password-title">Ndërro fjalëkalimin</h2>
        <?php show_errors($errors['password']); ?>
        <form method="post" action="account.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label class="field">
                <span>Fjalëkalimi i tanishëm</span>
                <input type="password" name="current_password" autocomplete="current-password" required>
            </label>
            <label class="field">
                <span>Fjalëkalimi i ri</span>
                <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                <small class="hint">Së paku 8 shenja. Më i sigurti: tri ose katër fjalë pa lidhje mes tyre.</small>
            </label>
            <label class="field">
                <span>Përsërite fjalëkalimin e ri</span>
                <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Ndërro fjalëkalimin</button>
            </div>
        </form>
    </section>

    <section class="panel section" id="fshirja" aria-labelledby="delete-title">
        <h2 class="panel-title" id="delete-title">Fshi llogarinë</h2>
        <p>Fshihen përgjithmonë të dhënat dhe vlerësimet e tua. Nuk mund të kthehen.</p>
        <?php show_errors($errors['delete']); ?>
        <form method="post" action="account.php#fshirja">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <label class="field">
                <span>Fjalëkalimi i tanishëm</span>
                <input type="password" name="current_password" autocomplete="current-password" required>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-danger">Fshi llogarinë time</button>
            </div>
        </form>
    </section>
</main>
<?php page_footer(); ?>
