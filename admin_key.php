<?php
// Hapi i dytë i hyrjes për adminin: çelësi sekret ADMIN_KEY.
require __DIR__ . '/includes/app.php';

$user = require_login();
if ($user['role'] !== 'admin') {
    abort(403, 'Kjo faqe është vetëm për administratorët.');
}
if (admin_key_confirmed()) {
    redirect('admin/index.php');
}

$errors = [];
$subject = 'key:' . $user['id'];

if (is_post()) {
    verify_csrf();

    if (too_many_attempts($subject)) {
        $errors[] = 'Shumë prova të gabuara. Provo përsëri pas 15 minutash.';
    } elseif (admin_key_matches($_POST['admin_key'] ?? null)) {
        clear_attempts($subject);
        confirm_admin_key();
        redirect('admin/index.php');
    } else {
        record_attempt($subject);
        sleep(1);
        $errors[] = 'Çelësi nuk është i saktë.';
    }
}

page_header('Çelësi i adminit');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Çelësi i adminit</h1>
        <p class="muted">Paneli hapet vetëm me çelësin sekret të vendosur te serveri.</p>
        <?php show_errors($errors); ?>
        <form method="post" action="admin_key.php">
            <?= csrf_field() ?>
            <label class="field">
                <span>Çelësi</span>
                <input type="text" name="admin_key" autocomplete="off" autocapitalize="off" spellcheck="false" required>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Vazhdo</button>
            </div>
        </form>
    </div>
</main>
<?php page_footer(); ?>
