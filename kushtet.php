<?php
require __DIR__ . '/includes/app.php';

$site = config('site_name', 'Sofra');
legal_header('Kushtet e përdorimit', 'Këto kushte vlejnë kur e viziton ' . $site . ', kur hap llogari ose kur lë vlerësim. Nëse nuk pajtohesh me to, mos e përdor faqen.');
?>
<h2>1. Çka është kjo faqe</h2>
<p><?= e($site) ?> është projekt studentor, jo shërbim tregtar. Restorantet, artikujt dhe vlerësimet fillestare janë <strong>fiktive</strong>. Mos u mbështet në to për rezervime, porosi ose blerje.</p>

<h2>2. Llogaria</h2>
<ul>
    <li>Jep një email që e përdor vetë dhe zgjidh fjalëkalim që nuk e ke diku tjetër.</li>
    <li>Ti përgjigjesh për fjalëkalimin dhe për çdo gjë që bëhet nga llogaria jote.</li>
    <li>Llogarinë mund ta fshish kur të duash te <strong>Llogaria ime</strong>.</li>
    <li>Nëse je i mitur, përdore faqen me lejen e prindit ose kujdestarit.</li>
</ul>

<h2>3. Vlerësimet</h2>
<ul>
    <li>Për çdo restorant mund të lësh një vlerësim. Mund ta ndryshosh ose ta fshish kur të duash.</li>
    <li>Vlerësimet shfaqen publikisht, bashkë me emrin tënd, vetëm pasi t'i miratojë administratori.</li>
    <li>Ndalohen fyerjet, gjuha e urrejtjes, kërcënimet, reklamat, të dhënat personale të të tjerëve dhe tekstet e kopjuara pa leje.</li>
    <li>Teksti mbetet yti. Duke e dërguar, na lejon ta shfaqim në këtë faqe derisa ta fshish.</li>
</ul>

<h2>4. Çka nuk lejohet</h2>
<p>Mos provo të hysh në llogari të huaja ose në panelin e adminit, mos e mbingarko faqen dhe mos fut kod të dëmshëm.</p>

<h2>5. Moderimi</h2>
<p>Administratori mund të refuzojë vlerësime dhe të mbyllë llogari që i shkelin këto kushte.</p>

<h2>6. Përgjegjësia</h2>
<p>Faqja ofrohet ashtu siç është. Mund të ketë gabime, ndërprerje ose humbje të të dhënave, dhe mund të mbyllet në çdo kohë. Asgjë këtu nuk i kufizon të drejtat që ligji nuk lejon të kufizohen.</p>

<h2>7. Ndryshimet dhe ligji</h2>
<p>Kushtet mund të ndryshojnë; data lart tregon versionin e fundit. Zbatohet ligji i Republikës së Kosovës.</p>

<h2>8. Kontakti</h2>
<p>Për pyetje: <?= legal_contact() ?>.</p>

<p>Shiko edhe <a href="privatesia.php">Politikën e privatësisë</a> dhe <a href="cookies.php">Politikën e cookies</a>.</p>
<?php legal_footer(); ?>
