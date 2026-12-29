<?php
require __DIR__ . '/includes/app.php';

$next = safe_next(post_text('next') ?: query_text('next'));

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$values = ['name' => '', 'email' => ''];

if (is_post()) {
    verify_csrf();

    // Fushë e fshehur që njerëzit nuk e shohin; e plotësojnë vetëm robotët.
    if (post_text('company_fax') !== '') {
        abort(400, 'Regjistrimi nuk u pranua. Lëre bosh fushën e fshehur dhe provo përsëri.');
    }

    $values = [
        'name'  => post_text('name'),
        'email' => mb_strtolower(post_text('email')),
    ];
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    $nameLength = mb_strlen($values['name']);
    if ($nameLength < 2 || $nameLength > 100) {
        $errors[] = 'Emri duhet të ketë 2 deri në 100 shenja.';
    }

    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 190) {
        $errors[] = 'Shkruaj një adresë email të vlefshme.';
    } elseif ((int) db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$values['email']]) > 0) {
        $errors[] = 'Ekziston tashmë një llogari me këtë email.';
    }

    $problem = password_problem($password, $confirm, $values['email'], $values['name']);
    if ($problem !== null) {
        $errors[] = $problem;
    }

    if (($_POST['terms'] ?? '') !== '1') {
        $errors[] = 'Për të krijuar llogari duhet t\'i pranosh Kushtet e përdorimit.';
    }

    // Kufi për krejt faqen, që një program të mos hapë me mijëra llogari.
    if (!$errors && too_many_attempts('register', MAX_REGISTRATIONS, 3600)) {
        $errors[] = 'Për momentin ka shumë regjistrime. Provo përsëri pas një ore.';
    }

    if (!$errors) {
        // Regjistrimi publik krijon gjithmonë rolin "user". Admini krijohet vetëm nga databaza.
        db_run(
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')",
            [$values['name'], $values['email'], password_hash($password, PASSWORD_DEFAULT)]
        );
        $id = (int) db()->lastInsertId();
        record_attempt('register');
        log_in($id);
        flash('Llogaria u krijua. Mirë se erdhe, ' . $values['name'] . '!');
        redirect($next !== '' ? $next : 'index.php');
    }
}

page_header('Regjistrohu', 'register');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Krijo llogari</h1>
        <p class="muted">Me llogari mund të vlerësosh restorantet dhe t'i ndryshosh vlerësimet e tua.</p>
        <?php show_errors($errors); ?>
        <form method="post" action="register.php">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <label class="field">
                <span>Emri dhe mbiemri</span>
                <input type="text" name="name" value="<?= e($values['name']) ?>" maxlength="100" autocomplete="name" required>
            </label>
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= e($values['email']) ?>" maxlength="190" autocomplete="email" required>
            </label>
            <label class="field">
                <span>Fjalëkalimi</span>
                <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                <small class="hint">Së paku 8 shenja. Më i sigurti: tri ose katër fjalë pa lidhje mes tyre.</small>
            </label>
            <label class="field">
                <span>Përsërite fjalëkalimin</span>
                <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
            </label>
            <div class="trap" aria-hidden="true">
                <label>Lëre bosh këtë fushë
                    <input type="text" name="company_fax" tabindex="-1" autocomplete="off">
                </label>
            </div>
            <label class="check">
                <input type="checkbox" name="terms" value="1"<?= ($_POST['terms'] ?? '') === '1' ? ' checked' : '' ?> required>
                <span>I pranoj <a href="kushtet.php" target="_blank">Kushtet e përdorimit</a></span>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Krijo llogarinë</button>
            </div>
            <p class="hint">Si i përdorim të dhënat: <a href="privatesia.php" target="_blank">Politika e privatësisë</a>
               dhe <a href="cookies.php" target="_blank">Cookies</a>.</p>
        </form>
        <p class="form-foot">Ke llogari? <a href="login.php<?= $next !== '' ? '?next=' . e(rawurlencode($next)) : '' ?>">Hyr këtu</a></p>
    </div>
</main>
<?php page_footer(); ?>
