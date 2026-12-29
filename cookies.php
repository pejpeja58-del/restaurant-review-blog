<?php
require __DIR__ . '/includes/app.php';

$site = config('site_name', 'Sofra');
legal_header('Politika e cookies', 'Cookie është një skedar i vogël që faqja e ruan në shfletuesin tënd. ' . $site . ' përdor vetëm një, dhe ai është i domosdoshëm.');
?>
<h2>Cookie që përdorim</h2>
<div class="table-scroll">
<table>
    <thead><tr><th>Emri</th><th>Pse duhet</th><th>Sa zgjat</th></tr></thead>
    <tbody>
        <tr><td><code><?= e(session_name()) ?></code></td><td>Të mban të kyçur, i mbron formularët dhe i shfaq njoftimet</td><td>Deri sa ta mbyllësh shfletuesin</td></tr>
    </tbody>
</table>
</div>
<p>Cookie përmban vetëm një kod të rastësishëm, jo emrin, email-in ose fjalëkalimin tënd.</p>

<h2>Çka nuk përdorim</h2>
<p>Nuk ka cookies për reklama, statistika ose përcjellje, as nga ne, as nga palë të treta. Prandaj faqja nuk të kërkon pëlqim me dritare. Nëse kjo ndryshon, do të të pyesim së pari.</p>

<h2>Si t'i fshish ose t'i bllokosh</h2>
<p>Bëhet te cilësimet e shfletuesit, zakonisht te pjesa <strong>Privacy</strong>. Nëse e bllokon këtë cookie, mund t'i lexosh restorantet dhe blogun, por nuk mund të kyçesh, të regjistrohesh ose të lësh vlerësim.</p>

<h2>Kontakti</h2>
<p>Për pyetje: <?= legal_contact() ?>. Shiko edhe <a href="privatesia.php">Politikën e privatësisë</a> dhe <a href="kushtet.php">Kushtet e përdorimit</a>.</p>
<?php legal_footer(); ?>
