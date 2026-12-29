<?php
// Instalimi i parë: krijon tabelat, të dhënat demo dhe adminin tënd.
// Pasi të ekzistojë një admin, kjo faqe bllokohet vetë.
require __DIR__ . '/includes/app.php';

function has_admin(): bool
{
    try {
        return (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0;
    } catch (PDOException $error) {
        if ($error->getCode() === '42S02') {
            return false;
        }
        throw $error;
    }
}

function install(string $email, string $password): void
{
    $sql = (string) file_get_contents(APP_ROOT . '/database.sql');
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);

    // Fjalëkalimet demo janë publike në README, prandaj nuk hyjnë kurrë në faqen online:
    // i pari (admini) merr fjalëkalimin e ri, të tjerët një fjalëkalim të rastësishëm.
    $hashes = [password_hash($password, PASSWORD_DEFAULT)];
    $closed = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $sql = (string) preg_replace_callback(
        '/\$2y\$10\$[.\/A-Za-z0-9]{53}/',
        function () use (&$hashes, $closed): string {
            return array_shift($hashes) ?? $closed;
        },
        $sql
    );

    $inserts = [];
    foreach (preg_split('/;\s*(?:\R|$)/', $sql) ?: [] as $statement) {
        $statement = trim($statement);
        // Databaza ekziston tashmë; emrin e saj e cakton hosting-u.
        if ($statement === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        if (stripos($statement, 'INSERT') === 0) {
            $inserts[] = $statement;
        } else {
            db()->exec($statement);
        }
    }

    // Të dhënat hyjnë të gjitha ose asnjë, që instalimi të mund të përsëritet pas një gabimi.
    db()->beginTransaction();
    try {
        foreach ($inserts as $statement) {
            db()->exec($statement);
        }
        db_run("UPDATE users SET name = 'Admin', email = ? WHERE role = 'admin'", [$email]);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

$installed = has_admin();
$needsKey = is_hosted();
$keyMissing = $needsKey && !admin_key_is_set();
$errors = [];
$email = '';

if (!$installed && !$keyMissing && is_post()) {
    verify_csrf();

    if ($needsKey && too_many_attempts('admin-key', MAX_KEY_ATTEMPTS)) {
        $errors[] = 'Shumë prova të gabuara. Provo përsëri pas 15 minutash.';
    } elseif ($needsKey && !admin_key_matches($_POST['admin_key'] ?? null)) {
        record_attempt('admin-key');
        $errors[] = 'Çelësi i adminit nuk është i saktë.';
    }

    $email = mb_strtolower(post_text('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Shkruaj një adresë email të vlefshme.';
    } elseif (str_ends_with($email, '@demo.test')) {
        $errors[] = 'Përdor email-in tënd, jo një adresë demo.';
    }
    $problem = password_problem($password, $confirm, $email);
    if ($problem !== null) {
        $errors[] = $problem;
    }

    if (!$errors) {
        install($email, $password);
        flash(is_hosted()
            ? 'Instalimi përfundoi. Shkruaj ADMIN_KEY për hyrjen e parë, pastaj krijo linkun tënd te Siguria.'
            : 'Instalimi përfundoi. Hyr me email-in dhe fjalëkalimin që zgjodhe.');
        redirect(is_hosted() ? 'admin_login.php' : 'login.php');
    }
}

if ($installed) {
    http_response_code(403);
}

page_header('Instalimi');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <?php if ($installed): ?>
            <h1>Tashmë i instaluar</h1>
            <p>Kjo faqe është e bllokuar, sepse admini ekziston.</p>
            <a class="btn btn-primary" href="login.php">Hyr</a>
        <?php elseif ($keyMissing): ?>
            <h1>Mungon çelësi</h1>
            <p>Te Wasmer shto një secret me emrin <strong>ADMIN_KEY</strong> (së paku 16 shenja), bëj deploy përsëri dhe rifresko faqen.</p>
        <?php else: ?>
            <h1>Instalimi</h1>
            <p class="muted">Krijohen tabelat, restorantet demo dhe llogaria jote e adminit.</p>
            <?php show_errors($errors); ?>
            <form method="post" action="install.php">
                <?= csrf_field() ?>
                <?php if ($needsKey): ?>
                    <label class="field">
                        <span>Çelësi i adminit</span>
                        <input type="text" name="admin_key" autocomplete="off" autocapitalize="off" spellcheck="false" required>
                        <small class="hint">Vlera e ADMIN_KEY që vendose te Wasmer.</small>
                    </label>
                <?php endif; ?>
                <label class="field">
                    <span>Email-i i adminit</span>
                    <input type="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="email" required>
                </label>
                <label class="field">
                    <span>Fjalëkalimi</span>
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                    <small class="hint">Së paku 8 shenja.</small>
                </label>
                <label class="field">
                    <span>Përsërite fjalëkalimin</span>
                    <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Instalo</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php page_footer(); ?>
