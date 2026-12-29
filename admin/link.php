<?php
// Siguria: linku i hyrjes së adminit dhe regjistri i hyrjeve.
require __DIR__ . '/../includes/app.php';

require_admin();

$newLink = '';

if (is_post()) {
    verify_csrf();
    if (is_hosted()) {
        $newLink = 'https://' . $_SERVER['HTTP_HOST'] . '/admin_login.php#' . create_admin_link();
    }
}

$link = null;
$events = [];
$failed = 0;
if (is_hosted()) {
    $link = current_admin_link();
    $events = with_table(
        fn () => db_all("SELECT event, device, created_at FROM admin_log WHERE event <> 'failed' ORDER BY id DESC LIMIT 15"),
        'create_admin_tables'
    );
    $failed = (int) db_value(
        "SELECT COALESCE(SUM(hits), 0) FROM admin_log WHERE event = 'failed' AND created_at > ?",
        [time() - 7 * 86400]
    );
}
$eventNames = ['login' => 'Hyrje', 'new_link' => 'U krijua link i ri'];

admin_header('Siguria', 'link');
?>
<div class="medium security">
    <h1>Siguria</h1>

    <?php if (!is_hosted()): ?>
        <p class="panel">Në kompjuterin lokal hyhet nga faqja e zakonshme e hyrjes, me email dhe fjalëkalim.</p>
    <?php else: ?>
        <section class="panel" aria-labelledby="link-title">
            <h2 id="link-title">Linku i hyrjes</h2>
            <?php if ($newLink !== ''): ?>
                <p class="flash flash-success" role="status">Linku yt i ri është gati. <strong>Ruaje tash</strong>, p.sh. te Passwords: më vonë nuk shfaqet më.</p>
                <label class="field">
                    <span>Linku yt</span>
                    <input type="password" id="admin-link" value="<?= e($newLink) ?>" autocomplete="off" readonly>
                </label>
                <div class="form-actions">
                    <button type="button" class="btn btn-primary" id="copy-link">Kopjo linkun</button>
                    <button type="button" class="btn btn-secondary" id="show-link">Shfaqe</button>
                </div>
                <p class="hint">Linku i vjetër nuk punon më dhe pajisjet tjera u nxorën jashtë.</p>
            <?php else: ?>
                <p>Linku të fut direkt në panel, pa email dhe pa fjalëkalim. <strong>Kushdo që e ka, është admin</strong>, prandaj mos ia jep askujt.</p>
                <?php if ($link !== null): ?>
                    <p>U krijua më <?= e(format_time((int) $link['created_at'])) ?>. Ruhet vetëm i koduar, prandaj nuk mund të shfaqet përsëri.</p>
                <?php else: ?>
                    <p class="notice">Linku yt i tashëm e përdor ADMIN_KEY, që rri i lexueshëm te serveri. Krijo një link të ri: ai ruhet vetëm i koduar.</p>
                <?php endif; ?>
                <form method="post" action="link.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">Krijo link të ri</button>
                </form>
                <p class="hint">Linku i vjetër pushon menjëherë dhe pajisjet tjera nxirren jashtë.</p>
            <?php endif; ?>
            <p class="hint">Nëse e humb linkun: te Wasmer ndërroje vlerën e ADMIN_KEY, pastaj hap <code>admin_login.php#VLERA_E_RE</code>.</p>
        </section>

        <section class="panel" aria-labelledby="log-title">
            <h2 id="log-title">Hyrjet e fundit të adminit</h2>
            <?php if (!$events): ?>
                <p class="empty">Ende nuk ka hyrje të regjistruara.</p>
            <?php else: ?>
                <table class="list">
                    <thead>
                        <tr><th>Koha</th><th>Pajisja</th><th>Ngjarja</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td data-label="Koha"><?= e(format_time((int) $event['created_at'])) ?></td>
                                <td data-label="Pajisja"><?= e($event['device']) ?></td>
                                <td data-label="Ngjarja"><?= e($eventNames[$event['event']] ?? $event['event']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <p>Prova me link të gabuar në 7 ditët e fundit: <strong><?= $failed ?></strong></p>
            <p class="hint">Nëse sheh një hyrje që nuk e ke bërë ti, krijo link të ri menjëherë.</p>
        </section>
    <?php endif; ?>
</div>
<script src="<?= e(asset('admin/link.js')) ?>"></script>
<?php admin_footer(); ?>
